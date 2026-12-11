<?php
class AuditService
{
    public function __construct(private PDO $pdo) {}

    public function record(array $actor, string $action, string $entity, ?int $entityId, array $details = []): void
    {
        $st = $this->pdo->prepare(
            'INSERT INTO journal_actions (id_user, action, entite, entite_id, details)
             VALUES (?, ?, ?, ?, ?)'
        );
        $st->execute([
            (int)($actor['id'] ?? 0) ?: null,
            $action,
            $entity,
            $entityId,
            json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }

    public function recent(array $actor, bool $admin, int $limit = 100): array
    {
        (new AuthorizationService($this->pdo))->requireRole(
            $actor,
            $admin ? 'admin' : 'gestionnaire'
        );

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
        (new AuthorizationService($this->pdo))->requireRole($actor, 'admin');
        return $this->entryDetails($entryId);
    }

    public function managerEntryDetails(array $actor, int $entryId): ?array
    {
        (new AuthorizationService($this->pdo))->requireRole($actor, 'gestionnaire');
        if ($entryId < 1) {
            return null;
        }

        $allowedEntry = $this->pdo->prepare(
            "SELECT 1 FROM journal_actions
             WHERE id = ? AND entite IN ('voiture', 'vente', 'location', 'paiement', 'tarif', 'offre', 'client')"
        );
        $allowedEntry->execute([$entryId]);
        if (!$allowedEntry->fetchColumn()) {
            return null;
        }

        return $this->entryDetails($entryId);
    }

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
        $decodedDetails = $rawDetails === null || $rawDetails === ''
            ? []
            : json_decode($rawDetails, true);
        $entry['actor'] = trim(($entry['prenom'] ?? '') . ' ' . ($entry['nom'] ?? '')) ?: 'Système';
        unset($entry['prenom'], $entry['nom'], $entry['details']);
        $details = is_array($decodedDetails)
            ? $decodedDetails
            : ($rawDetails === null || $rawDetails === '' ? [] : ['Détails' => $rawDetails]);

        $result = ['entry' => $entry, 'details' => $details, 'sale' => null, 'vehicle' => null];
        if ($entry['entite'] === 'vente' && $entry['entite_id'] !== null) {
            $saleQuery = $this->pdo->prepare(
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
            $saleQuery->execute([(int)$entry['entite_id']]);
            $sale = $saleQuery->fetch(PDO::FETCH_ASSOC);
            if ($sale) {
                $result['sale'] = [
                    'id' => $sale['id'],
                    'date' => $sale['date_vente'],
                    'status' => $sale['statut'],
                    'client' => trim(($sale['client_prenom'] ?? '') . ' ' . ($sale['client_nom'] ?? '')),
                    'seller' => trim(($sale['seller_prenom'] ?? '') . ' ' . ($sale['seller_nom'] ?? '')) ?: '—',
                    'price' => (float)$sale['prix_vente'],
                    'discount' => (float)$sale['montant_remise'],
                ];
                $result['vehicle'] = [
                    'id' => $sale['vehicle_id'],
                    'brand' => $sale['marque'],
                    'model' => $sale['modele'],
                    'registration' => $sale['matricule'],
                    'status' => $sale['vehicle_status'] ?? 'Inconnu',
                    'price' => (float)$sale['vehicle_price'],
                    'details' => $sale['vehicle_detail'],
                ];
            }
        } elseif ($entry['entite'] === 'voiture' && $entry['entite_id'] !== null) {
            $vehicleQuery = $this->pdo->prepare(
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
            $vehicleQuery->execute([(int)$entry['entite_id']]);
            $vehicle = $vehicleQuery->fetch(PDO::FETCH_ASSOC);
            if ($vehicle) {
                $result['vehicle'] = [
                    'id' => $vehicle['id'],
                    'brand' => $vehicle['marque'],
                    'model' => $vehicle['modele'],
                    'registration' => $vehicle['matricule'],
                    'status' => $vehicle['statut'] ?? 'Inconnu',
                    'price' => (float)$vehicle['prix'],
                    'details' => $vehicle['detail'],
                    'archived' => $vehicle['archived_at'] !== null,
                ];
            }
        }

        return $result;
    }
}
