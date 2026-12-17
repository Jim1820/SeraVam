<?php
final class OffreModel extends BaseModel
{
    /** @return array{0: ?int, 1: float} [id_offre, montant_remise] */
    public function discount($offerId, float $base, string $service): array
    {
        $id = (int) $offerId;
        if ($id < 1) {
            return [null, 0.0];
        }
        $st = $this->pdo->prepare(
            'SELECT o.id, o.type_remise, o.valeur_remise, ts.libelle AS service
             FROM offre o LEFT JOIN type_service ts ON ts.id_type_service = o.id_type_service
             WHERE o.id = ? AND o.is_active = 1
               AND date(\'now\') BETWEEN o.date_debut AND o.date_fin'
        );
        $st->execute([$id]);
        $offer = $st->fetch(PDO::FETCH_ASSOC);
        if (!$offer || ($offer['service'] !== null && $offer['service'] !== $service)) {
            throw new DomainException('Cette offre n’est pas valide pour l’opération.');
        }
        $amount = $offer['type_remise'] === 'pourcentage'
            ? $base * (float) $offer['valeur_remise'] / 100
            : (float) $offer['valeur_remise'];
        return [$id, min($base, $amount)];
    }

    /** Offres actives proposées dans les formulaires de vente / location. */
    public function activeForForms(array $actor): array
    {
        $this->authorization->requireRole($actor, 'vendeur');
        return $this->pdo->query(
            "SELECT o.id, o.libelle, o.type_remise, o.valeur_remise, ts.libelle AS service FROM offre o
             LEFT JOIN type_service ts ON ts.id_type_service = o.id_type_service
             WHERE o.is_active = 1 AND date('now') BETWEEN o.date_debut AND o.date_fin
               AND (o.id_type_service IS NULL OR ts.libelle IN ('vente', 'location'))
             ORDER BY o.libelle"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Toutes les offres (page tarifs du gestionnaire). */
    public function all(array $actor): array
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        return $this->pdo->query(
            'SELECT o.id, o.libelle, o.description, o.type_remise, o.valeur_remise,
                    o.date_debut, o.date_fin, o.is_active, s.libelle AS service
             FROM offre o LEFT JOIN type_service s ON s.id_type_service = o.id_type_service
             ORDER BY o.id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function save(array $actor, array $input): void
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        $label        = trim((string)($input['libelle'] ?? ''));
        $description  = trim((string)($input['description'] ?? ''));
        $discountType = (string)($input['type_remise'] ?? '');
        $value        = filter_var($input['valeur_remise'] ?? null, FILTER_VALIDATE_FLOAT);
        $start        = trim((string)($input['date_debut'] ?? ''));
        $end          = trim((string)($input['date_fin'] ?? ''));
        $service      = (string)($input['service'] ?? '');
        if ($label === '' || $value === false || $value <= 0
            || !in_array($discountType, ['pourcentage', 'montant'], true)
            || ($discountType === 'pourcentage' && $value > 100)
            || !in_array($service, ['tous', 'location', 'vente'], true)
            || !$this->validDate($start) || !$this->validDate($end) || $end < $start) {
            throw new DomainException('Informations d’offre invalides.');
        }
        $serviceId = $service === 'tous' ? null : $this->serviceId($service);

        $this->transaction(function () use ($actor, $input, $label, $description, $discountType, $value, $start, $end, $serviceId): void {
            if (!empty($input['offer_id'])) {
                $id = (int)$input['offer_id'];
                if (!$this->exists('SELECT 1 FROM offre WHERE id = ?', [$id])) {
                    throw new DomainException('Offre introuvable.');
                }
                $this->pdo->prepare(
                    'UPDATE offre SET id_type_service = ?, libelle = ?, description = ?,
                                      type_remise = ?, valeur_remise = ?, date_debut = ?, date_fin = ?
                     WHERE id = ?'
                )->execute([$serviceId, $label, $description ?: null, $discountType, (float)$value, $start, $end, $id]);
                $action = 'modification';
            } else {
                $this->pdo->prepare(
                    'INSERT INTO offre (id_type_service, libelle, description, type_remise, valeur_remise, date_debut, date_fin)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                )->execute([$serviceId, $label, $description ?: null, $discountType, (float)$value, $start, $end]);
                $id = (int)$this->pdo->lastInsertId();
                $action = 'creation';
            }
            $this->audit->record($actor, $action, 'offre', $id, ['libelle' => $label]);
        });
    }

    public function setActive(array $actor, int $id, bool $active): void
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        if ($id < 1) {
            throw new DomainException('Élément tarifaire invalide.');
        }
        $this->transaction(function () use ($actor, $id, $active): void {
            $st = $this->pdo->prepare('UPDATE offre SET is_active = ? WHERE id = ?');
            $st->execute([$active ? 1 : 0, $id]);
            if ($st->rowCount() === 0) {
                if (!$this->exists('SELECT 1 FROM offre WHERE id = ?', [$id])) {
                    throw new DomainException('Tarif ou offre introuvable.');
                }
                return;
            }
            $this->audit->record($actor, $active ? 'activation' : 'desactivation', 'offre', $id);
        });
    }

    private function validDate(string $date): bool
    {
        $parsed = DateTime::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
