<?php
/** Remplace AuditService. Ne dérive PAS de BaseModel (BaseModel l'instancie). */
final class AuditModel
{
    public function __construct(private PDO $pdo) {}

    public function record(array $actor, string $action, string $entity, ?int $entityId, array $details = []): void
    {
        $this->pdo->prepare(
            'INSERT INTO journal_actions (id_user, action, entite, entite_id, details)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([
            (int)($actor['id'] ?? 0) ?: null,
            $action,
            $entity,
            $entityId,
            json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }

    public function recent(array $actor, bool $admin, int $limit = 100): array
    {
        (new AuthorizationModel($this->pdo))->requireRole($actor, $admin ? 'admin' : 'gestionnaire');

        $sql = 'SELECT j.id, j.action, j.entite, j.entite_id, j.details, j.created_at,
                       u.prenom, u.nom
                FROM journal_actions j
                LEFT JOIN users u ON u.id = j.id_user';
        if (!$admin) {
            $sql .= " WHERE j.entite IN ('voiture', 'vente', 'location', 'paiement', 'tarif', 'offre', 'client')";
        }
        $sql .= ' ORDER BY j.id DESC LIMIT ?';
        $st = $this->pdo->prepare($sql);
        $st->bindValue(1, $limit, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    public function adminEntryDetails(array $actor, int $entryId): ?array
    {
        (new AuthorizationModel($this->pdo))->requireRole($actor, 'admin');
        return $this->entryDetails($entryId);
    }

    /** Le gestionnaire ne voit que les entités métier (mêmes que dans recent()). */
    public function managerEntryDetails(array $actor, int $entryId): ?array
    {
        (new AuthorizationModel($this->pdo))->requireRole($actor, 'gestionnaire');
        if ($entryId < 1) {
            return null;
        }

        $allowed = $this->pdo->prepare(
            "SELECT 1 FROM journal_actions
             WHERE id = ? AND entite IN ('voiture', 'vente', 'location', 'paiement', 'tarif', 'offre', 'client')"
        );
        $allowed->execute([$entryId]);
        if (!$allowed->fetchColumn()) {
            return null;
        }
        return $this->entryDetails($entryId);
    }

    /** Journal complet de l'administrateur : filtres (action, utilisateur, période) + pagination. */
    public function journal(array $actor, array $filters = []): array
    {
        (new AuthorizationModel($this->pdo))->requireRole($actor, 'admin');

        $action = is_scalar($filters['action'] ?? null) ? trim((string)$filters['action']) : '';
        $userId = filter_var($filters['user_id'] ?? '', FILTER_VALIDATE_INT);
        $userId = $userId === false ? 0 : (int)$userId;
        $start  = is_scalar($filters['date_debut'] ?? null) ? trim((string)$filters['date_debut']) : '';
        $end    = is_scalar($filters['date_fin'] ?? null) ? trim((string)$filters['date_fin']) : '';
        $page   = filter_var($filters['page'] ?? 1, FILTER_VALIDATE_INT);
        $page   = $page === false ? 1 : max(1, (int)$page);
        $pageSize = 20;

        $conditions = [];
        $parameters = [];
        if ($action !== '') {
            $conditions[] = 'j.action = ?';
            $parameters[] = $action;
        }
        if ($userId > 0) {
            $conditions[] = 'j.id_user = ?';
            $parameters[] = $userId;
        }
        if ($start !== '') {
            $conditions[] = 'date(j.created_at) >= ?';
            $parameters[] = $start;
        }
        if ($end !== '') {
            $conditions[] = 'date(j.created_at) <= ?';
            $parameters[] = $end;
        }
        $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';

        $count = $this->pdo->prepare('SELECT COUNT(*) FROM journal_actions j' . $where);
        $count->execute($parameters);
        $total = (int)$count->fetchColumn();
        $pages = max(1, (int)ceil($total / $pageSize));
        $page  = min($page, $pages);

        $query = $this->pdo->prepare(
            'SELECT j.id, j.action, j.entite, j.entite_id, j.details, j.created_at,
                    u.prenom, u.nom, u.email
             FROM journal_actions j
             LEFT JOIN users u ON u.id = j.id_user' . $where . '
             ORDER BY j.id DESC LIMIT ? OFFSET ?'
        );
        foreach ($parameters as $i => $value) {
            $query->bindValue($i + 1, $value);
        }
        $query->bindValue(count($parameters) + 1, $pageSize, PDO::PARAM_INT);
        $query->bindValue(count($parameters) + 2, ($page - 1) * $pageSize, PDO::PARAM_INT);
        $query->execute();

        $actions = $this->pdo->query(
            'SELECT DISTINCT action FROM journal_actions ORDER BY action'
        )->fetchAll(PDO::FETCH_COLUMN);
        $users = $this->pdo->query(
            'SELECT u.id, u.nom, u.prenom, u.email
             FROM users u
             WHERE EXISTS (SELECT 1 FROM journal_actions j WHERE j.id_user = u.id)
             ORDER BY u.nom, u.prenom'
        )->fetchAll(PDO::FETCH_ASSOC);

        return [
            'entries'    => $query->fetchAll(PDO::FETCH_ASSOC),
            'actions'    => $actions,
            'users'      => $users,
            'filters'    => ['action' => $action, 'user_id' => $userId, 'date_debut' => $start, 'date_fin' => $end],
            'pagination' => ['page' => $page, 'per_page' => $pageSize, 'total' => $total, 'pages' => $pages],
        ];
    }

    /** Détail d'une entrée (sans contrôle de rôle : fait par les méthodes publiques ci-dessus). */
    private function entryDetails(int $entryId): ?array
    {
        if ($entryId < 1) {
            return null;
        }

        $query = $this->pdo->prepare(
            'SELECT j.id, j.action, j.entite, j.entite_id, j.details, j.created_at,
                    u.prenom, u.nom
             FROM journal_actions j
             LEFT JOIN users u ON u.id = j.id_user
             WHERE j.id = ?'
        );
        $query->execute([$entryId]);
        $entry = $query->fetch(PDO::FETCH_ASSOC);
        if (!$entry) {
            return null;
        }

        $rawDetails = $entry['details'];
        $decodedDetails = $rawDetails === null || $rawDetails === '' ? [] : json_decode($rawDetails, true);
        $entry['actor'] = trim(($entry['prenom'] ?? '') . ' ' . ($entry['nom'] ?? '')) ?: 'Système';
        unset($entry['prenom'], $entry['nom'], $entry['details']);
        $details = is_array($decodedDetails)
            ? $decodedDetails
            : ($rawDetails === null || $rawDetails === '' ? [] : ['Détails' => $rawDetails]);

        $result = ['entry' => $entry, 'details' => $details, 'sale' => null, 'vehicle' => null];

        if ($entry['entite'] === 'vente' && $entry['entite_id'] !== null) {
            $q = $this->pdo->prepare(
                "SELECT s.id, s.date_vente, s.prix_vente, s.montant_remise, s.statut,
                        c.prenom AS client_prenom, c.nom AS client_nom,
                        u.prenom AS seller_prenom, u.nom AS seller_nom,
                        v.id AS vehicle_id, v.modele, v.matricule, v.detail AS vehicle_detail,
                        v.prix AS vehicle_price, m.nom AS marque,
                        (SELECT st.libelle
                         FROM status_vehicule sv
                         JOIN status st ON st.id_status = sv.id_status
                         WHERE sv.id_vehicule = v.id
                         ORDER BY sv.id DESC LIMIT 1) AS vehicle_status
                 FROM vente s
                 JOIN client c ON c.id = s.id_client
                 JOIN voiture v ON v.id = s.id_voiture
                 JOIN marque m ON m.id_marque = v.id_marque
                 LEFT JOIN users u ON u.id = s.id_user
                 WHERE s.id = ?"
            );
            $q->execute([(int)$entry['entite_id']]);
            $sale = $q->fetch(PDO::FETCH_ASSOC);
            if ($sale) {
                $result['sale'] = [
                    'id'       => $sale['id'],
                    'date'     => $sale['date_vente'],
                    'status'   => $sale['statut'],
                    'client'   => trim(($sale['client_prenom'] ?? '') . ' ' . ($sale['client_nom'] ?? '')),
                    'seller'   => trim(($sale['seller_prenom'] ?? '') . ' ' . ($sale['seller_nom'] ?? '')) ?: '—',
                    'price'    => (float)$sale['prix_vente'],
                    'discount' => (float)$sale['montant_remise'],
                ];
                $result['vehicle'] = [
                    'id'           => $sale['vehicle_id'],
                    'brand'        => $sale['marque'],
                    'model'        => $sale['modele'],
                    'registration' => $sale['matricule'],
                    'status'       => $sale['vehicle_status'] ?? 'Inconnu',
                    'price'        => (float)$sale['vehicle_price'],
                    'details'      => $sale['vehicle_detail'],
                ];
            }
        } elseif ($entry['entite'] === 'voiture' && $entry['entite_id'] !== null) {
            $q = $this->pdo->prepare(
                "SELECT v.id, v.modele, v.matricule, v.detail, v.prix, v.archived_at,
                        m.nom AS marque,
                        (SELECT st.libelle
                         FROM status_vehicule sv
                         JOIN status st ON st.id_status = sv.id_status
                         WHERE sv.id_vehicule = v.id
                         ORDER BY sv.id DESC LIMIT 1) AS statut
                 FROM voiture v
                 JOIN marque m ON m.id_marque = v.id_marque
                 WHERE v.id = ?"
            );
            $q->execute([(int)$entry['entite_id']]);
            $vehicle = $q->fetch(PDO::FETCH_ASSOC);
            if ($vehicle) {
                $result['vehicle'] = [
                    'id'           => $vehicle['id'],
                    'brand'        => $vehicle['marque'],
                    'model'        => $vehicle['modele'],
                    'registration' => $vehicle['matricule'],
                    'status'       => $vehicle['statut'] ?? 'Inconnu',
                    'price'        => (float)$vehicle['prix'],
                    'details'      => $vehicle['detail'],
                    'archived'     => $vehicle['archived_at'] !== null,
                ];
            }
        }
        return $result;
    }
}
