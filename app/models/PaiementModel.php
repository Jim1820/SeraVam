<?php
final class PaiementModel extends BaseModel
{
    private const METHODS = ['especes', 'virement', 'mobile_money', 'carte', 'autre'];

    public function all(array $actor): array
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        return $this->pdo->query(
            'SELECT p.id, p.montant, p.moyen, p.statut, p.date_paiement, p.reference,
                    p.note, p.id_vente, p.id_location, c.nom AS client_nom,
                    COALESCE(v.modele, a.modele) AS modele
             FROM paiement p
             LEFT JOIN vente x ON x.id = p.id_vente
             LEFT JOIN location l ON l.id = p.id_location
             LEFT JOIN client c ON c.id = COALESCE(x.id_client, l.id_client)
             LEFT JOIN voiture v ON v.id = x.id_voiture
             LEFT JOIN voiture a ON a.id = l.id_voiture
             ORDER BY p.id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function forSale(array $actor, int $saleId): array
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        (new VenteModel($this->pdo))->byId($saleId); // 404 métier si la vente n'existe pas
        $q = $this->pdo->prepare(
            'SELECT id, montant, moyen, statut, date_paiement, reference
             FROM paiement WHERE id_vente = ? ORDER BY id DESC'
        );
        $q->execute([$saleId]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function payableOperations(array $actor): array
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        return $this->pdo->query(
            "SELECT 'vente' AS type, v.id, c.nom || ' ' || COALESCE(c.prenom, '') AS client,
                    a.modele AS vehicule, (v.prix_vente - v.montant_remise) AS total,
                    COALESCE((SELECT SUM(p.montant) FROM paiement p
                              WHERE p.id_vente = v.id AND p.statut = 'paye'), 0) AS paye
             FROM vente v JOIN client c ON c.id = v.id_client JOIN voiture a ON a.id = v.id_voiture
             WHERE v.statut = 'confirmee'
             UNION ALL
             SELECT 'location', l.id, c.nom || ' ' || COALESCE(c.prenom, ''),
                    a.modele, l.montant_total,
                    COALESCE((SELECT SUM(p.montant) FROM paiement p
                              WHERE p.id_location = l.id AND p.statut = 'paye'), 0)
             FROM location l JOIN client c ON c.id = l.id_client JOIN voiture a ON a.id = l.id_voiture
             WHERE l.statut IN ('confirmee', 'en_cours', 'terminee')
             ORDER BY 1, 2 DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function record(array $actor, array $input): void
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        $saleId   = (int)($input['sale_id'] ?? 0);
        $rentalId = (int)($input['rental_id'] ?? 0);
        $amount   = filter_var($input['montant'] ?? null, FILTER_VALIDATE_FLOAT);
        $method   = (string)($input['moyen'] ?? '');
        if (($saleId > 0) === ($rentalId > 0) || $amount === false || $amount <= 0
            || !in_array($method, self::METHODS, true)) {
            throw new DomainException('Renseignez une opération, un montant et un moyen de paiement valides.');
        }

        $this->transaction(function () use ($actor, $input, $saleId, $rentalId, $amount, $method): void {
            if ($saleId > 0) {
                $operation = (new VenteModel($this->pdo))->byId($saleId);
                if (!in_array($operation['statut'], ['en_attente', 'confirmee'], true)) {
                    throw new DomainException('Cette vente ne peut pas recevoir de paiement.');
                }
                $total       = max(0, (float)$operation['prix_vente'] - (float)$operation['montant_remise']);
                $paid        = $this->paidForSale($saleId);
                $operationId = $saleId;
            } else {
                $operation = (new LocationModel($this->pdo))->byId($rentalId);
                if (!in_array($operation['statut'], ['confirmee', 'en_cours', 'terminee'], true)) {
                    throw new DomainException('Cette location ne peut pas recevoir de paiement.');
                }
                $total       = (float)$operation['montant_total'];
                $paid        = $this->paidForLocation($rentalId);
                $operationId = $rentalId;
            }

            if ((float)$amount > $total - $paid + 0.00001) {
                throw new DomainException('Le montant dépasse le solde restant à payer.');
            }

            $this->pdo->prepare(
                "INSERT INTO paiement (id_vente, id_location, montant, moyen, statut, date_paiement, reference, note, id_user)
                 VALUES (?, ?, ?, ?, 'paye', datetime('now'), ?, ?, ?)"
            )->execute([
                $saleId ?: null,
                $rentalId ?: null,
                (float)$amount,
                $method,
                trim((string)($input['reference'] ?? '')) ?: null,
                trim((string)($input['note'] ?? '')) ?: null,
                (int)$actor['id'],
            ]);
            $this->audit->record($actor, 'paiement_enregistre', 'paiement', (int)$this->pdo->lastInsertId(), [
                'montant'      => (float)$amount,
                'operation_id' => $operationId,
            ]);
        });
    }

    public function refund(array $actor, int $paymentId): void
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        if ($paymentId < 1) {
            throw new DomainException('Paiement invalide.');
        }
        $this->transaction(function () use ($actor, $paymentId): void {
            $st = $this->pdo->prepare("UPDATE paiement SET statut = 'rembourse' WHERE id = ? AND statut = 'paye'");
            $st->execute([$paymentId]);
            if ($st->rowCount() !== 1) {
                throw new DomainException('Seul un paiement reçu peut être remboursé.');
            }
            $this->audit->record($actor, 'remboursement', 'paiement', $paymentId);
        });
    }

    // --- Utilisés par VenteModel / LocationModel ---

    public function paidForSale(int $saleId): float
    {
        return $this->sum('id_vente', $saleId);
    }

    public function paidForLocation(int $rentalId): float
    {
        return $this->sum('id_location', $rentalId);
    }

    public function assertNoUnrefunded(string $type, int $id): void
    {
        $column = $type === 'vente' ? 'id_vente' : 'id_location';
        if ($this->exists("SELECT 1 FROM paiement WHERE $column = ? AND statut = 'paye'", [$id])) {
            throw new DomainException('Des paiements non remboursés existent : remboursez-les avant d’annuler.');
        }
    }

    private function sum(string $column, int $id): float
    {
        $q = $this->pdo->prepare(
            "SELECT COALESCE(SUM(montant), 0) FROM paiement WHERE $column = ? AND statut = 'paye'"
        );
        $q->execute([$id]);
        return (float)$q->fetchColumn();
    }
}