<?php
final class TarifModel extends BaseModel
{
    /** Tarifs de location actifs aujourd'hui (formulaire de location). */
    public function activeRental(array $actor): array
    {
        $this->authorization->requireRole($actor, 'vendeur');
        return $this->pdo->query(
            "SELECT t.id, t.libelle, t.prix FROM tarif t
             JOIN type_service ts ON ts.id_type_service = t.id_type_service
             WHERE ts.libelle = 'location' AND t.is_active = 1
               AND t.date_debut <= date('now')
               AND (t.date_fin IS NULL OR t.date_fin >= date('now'))
             ORDER BY t.prix"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Tous les tarifs (page tarifs du gestionnaire). */
    public function all(array $actor): array
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        return $this->pdo->query(
            'SELECT t.id, t.libelle, t.prix, t.date_debut, t.date_fin, t.is_active, s.libelle AS service
             FROM tarif t JOIN type_service s ON s.id_type_service = t.id_type_service
             ORDER BY t.id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function save(array $actor, array $input): void
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        $label   = trim((string)($input['libelle'] ?? ''));
        $price   = filter_var($input['prix'] ?? null, FILTER_VALIDATE_FLOAT);
        $start   = trim((string)($input['date_debut'] ?? ''));
        $end     = trim((string)($input['date_fin'] ?? ''));
        $service = (string)($input['service'] ?? '');
        if ($label === '' || $price === false || $price < 0
            || !in_array($service, ['location', 'vente'], true)
            || !$this->validDate($start) || ($end !== '' && (!$this->validDate($end) || $end < $start))) {
            throw new DomainException('Informations de tarif invalides.');
        }
        $serviceId = $this->serviceId($service);

        try {
            $this->transaction(function () use ($actor, $input, $label, $price, $start, $end, $serviceId): void {
                if (!empty($input['tariff_id'])) {
                    $id = (int)$input['tariff_id'];
                    if (!$this->exists('SELECT 1 FROM tarif WHERE id = ?', [$id])) {
                        throw new DomainException('Tarif introuvable.');
                    }
                    $this->pdo->prepare(
                        'UPDATE tarif SET id_type_service = ?, libelle = ?, prix = ?, date_debut = ?, date_fin = ?
                         WHERE id = ?'
                    )->execute([$serviceId, $label, (float)$price, $start, $end ?: null, $id]);
                    $action = 'modification';
                } else {
                    $this->pdo->prepare(
                        'INSERT INTO tarif (id_type_service, libelle, prix, date_debut, date_fin) VALUES (?, ?, ?, ?, ?)'
                    )->execute([$serviceId, $label, (float)$price, $start, $end ?: null]);
                    $id = (int)$this->pdo->lastInsertId();
                    $action = 'creation';
                }
                $this->audit->record($actor, $action, 'tarif', $id, ['libelle' => $label]);
            });
        } catch (PDOException $error) {
            if (str_contains($error->getMessage(), 'UNIQUE')) {
                throw new DomainException('Un tarif existe déjà avec ce libellé et cette date de début.');
            }
            throw $error;
        }
    }

    public function setActive(array $actor, int $id, bool $active): void
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        if ($id < 1) {
            throw new DomainException('Élément tarifaire invalide.');
        }
        $this->transaction(function () use ($actor, $id, $active): void {
            $st = $this->pdo->prepare('UPDATE tarif SET is_active = ? WHERE id = ?');
            $st->execute([$active ? 1 : 0, $id]);
            if ($st->rowCount() === 0) {
                if (!$this->exists('SELECT 1 FROM tarif WHERE id = ?', [$id])) {
                    throw new DomainException('Tarif ou offre introuvable.');
                }
                return;
            }
            $this->audit->record($actor, $active ? 'activation' : 'desactivation', 'tarif', $id);
        });
    }

    private function validDate(string $date): bool
    {
        $parsed = DateTime::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
