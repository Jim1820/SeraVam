<?php

final class LocationModel extends BaseModel
{
    private VoitureModel $voitures;
    private ClientModel $clients;
    private OffreModel $offres;
    private PaiementModel $paiements;
    private MouvementVehiculeModel $mouvements;
    private OperationStatusHistoryModel $history;

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
        $this->voitures   = new VoitureModel($pdo);
        $this->clients    = new ClientModel($pdo);
        $this->offres     = new OffreModel($pdo);
        $this->paiements  = new PaiementModel($pdo);
        $this->mouvements = new MouvementVehiculeModel($pdo);
        $this->history    = new OperationStatusHistoryModel($pdo);
    }

    private const SELECT =
        "SELECT l.id, l.date_debut, l.date_fin, l.prix_jour, l.montant_total,
                l.montant_remise, l.statut, l.id_voiture, l.id_client,
                c.nom AS client_nom, c.prenom AS client_prenom,
                v.modele, v.matricule, u.prenom AS employe
         FROM location l
         JOIN client c ON c.id = l.id_client
         JOIN voiture v ON v.id = l.id_voiture
         LEFT JOIN users u ON u.id = l.id_user";

    public function all(array $actor, array $filters = []): array
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        $where = '';
        if (($filters['overdue'] ?? '') === '1') {
            $where = " WHERE l.statut IN ('confirmee', 'en_cours') AND l.date_fin < date('now')";
        }
        return $this->pdo->query(self::SELECT . $where . ' ORDER BY l.id DESC')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(array $actor, int $id): ?array
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        $q = $this->pdo->prepare(self::SELECT . ' WHERE l.id = ?');
        $q->execute([$id]);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function create(array $actor, array $input): int
    {
        $this->authorization->requireRole($actor, 'vendeur');
        $vehicleId = (int)($input['vehicle_id'] ?? 0);
        $clientId  = (int)($input['client_id'] ?? 0);
        $start     = trim((string)($input['date_debut'] ?? ''));
        $end       = trim((string)($input['date_fin'] ?? ''));
        $this->voitures->findAvailable($vehicleId);
        $this->clients->assertExists($clientId);
        $this->assertDateRange($start, $end);
        $tariff = $this->findRentalTariff((int)($input['tariff_id'] ?? 0), $start);
        $base   = (float)$tariff['prix'] * $this->rentalDays($start, $end);
        [$offerId, $discount] = $this->offres->discount($input['offer_id'] ?? '', $base, 'location');

        return $this->transaction(function () use ($actor, $vehicleId, $clientId, $start, $end, $tariff, $base, $offerId, $discount): int {
            $this->voitures->findAvailable($vehicleId); // revérification dans la transaction
            $this->assertNoRentalConflict($vehicleId, $start, $end);
            $this->pdo->prepare(
                "INSERT INTO location
                    (id_voiture, id_client, id_user, date_debut, date_fin, prix_jour,
                     montant_total, statut, montant_remise, id_offre)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'en_attente', ?, ?)"
            )->execute([
                $vehicleId, $clientId, (int)$actor['id'], $start, $end,
                (float)$tariff['prix'], max(0, $base - $discount), $discount, $offerId,
            ]);
            $rentalId = (int)$this->pdo->lastInsertId();
            $this->voitures->setStatus($vehicleId, 'reserve');
            $this->history->record('location', $rentalId, null, 'en_attente', (int)$actor['id']);
            $this->audit->record($actor, 'initialisation', 'location', $rentalId, ['vehicule_id' => $vehicleId]);
            return $rentalId;
        });
    }

    public function update(array $actor, array $input): void
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        $id       = (int)($input['rental_id'] ?? 0);
        $start    = trim((string)($input['date_debut'] ?? ''));
        $end      = trim((string)($input['date_fin'] ?? ''));
        $clientId = (int)($input['client_id'] ?? 0);
        $price    = filter_var($input['prix_jour'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($id < 1 || $clientId < 1 || $price === false || $price < 0) {
            throw new DomainException('Les informations de location sont invalides.');
        }
        $rental = $this->byId($id);
        if (in_array($rental['statut'], ['annulee', 'terminee'], true)) {
            throw new DomainException('Cette location ne peut plus être modifiée.');
        }
        if ($rental['statut'] !== 'en_attente' && $start !== $rental['date_debut']) {
            throw new DomainException('La date de début ne peut plus être modifiée après validation.');
        }

        $this->transaction(function () use ($actor, $id, $start, $end, $clientId, $price, $rental): void {
            $this->clients->assertExists($clientId);
            if (!$this->validDate($start) || !$this->validDate($end) || $end < $start
                || ($rental['statut'] === 'en_attente' && $start < date('Y-m-d'))
                || (in_array($rental['statut'], ['confirmee', 'en_cours'], true) && $end < date('Y-m-d'))) {
                throw new DomainException('Les dates de location sont invalides.');
            }
            $this->assertNoRentalConflict((int)$rental['id_voiture'], $start, $end, $id);
            $base     = (float)$price * $this->rentalDays($start, $end);
            $discount = min((float)$rental['montant_remise'], $base);
            $newTotal = $base - $discount;
            if ($newTotal < $this->paiements->paidForLocation($id)) {
                throw new DomainException('Le nouveau total est inférieur aux paiements déjà enregistrés.');
            }
            $this->pdo->prepare(
                'UPDATE location SET id_client = ?, date_debut = ?, date_fin = ?, prix_jour = ?,
                                     montant_total = ?, montant_remise = ? WHERE id = ?'
            )->execute([$clientId, $start, $end, (float)$price, $newTotal, $discount, $id]);
            $this->audit->record($actor, 'modification', 'location', $id, ['date_fin' => $end]);
        });
    }

    public function act(array $actor, int $id, string $action, array $input = []): void
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        $rental = $this->byId($id);

        $this->transaction(function () use ($actor, $id, $action, $input, $rental): void {
            switch ($action) {
                case 'confirmer':  $this->confirm($actor, $rental); break;
                case 'annuler':    $this->cancel($actor, $rental, $input); break;
                case 'terminer':   $this->finish($actor, $rental); break;
                case 'demarrer':   $this->start($actor, $rental); break;
                case 'prolonger':  $this->extend($rental, $input); break;
                default: throw new DomainException('Action sur la location invalide.');
            }
            $this->audit->record($actor, $action, 'location', $id, [
                'motif'    => trim((string)($input['motif'] ?? '')),
                'date_fin' => $input['date_fin'] ?? null,
            ]);
        });
    }

    private function confirm(array $actor, array $r): void
    {
        if ($r['statut'] !== 'en_attente') {
            throw new DomainException('Seule une location en attente peut être confirmée.');
        }
        if ($r['date_fin'] < date('Y-m-d')) {
            throw new DomainException('La période de cette location est déjà terminée.');
        }
        $this->assertNoRentalConflict((int)$r['id_voiture'], $r['date_debut'], $r['date_fin'], (int)$r['id']);
        $this->assertNoActiveSale((int)$r['id_voiture']);
        $movementId = $this->mouvements->create((int)$r['id_voiture'], 'location');
        $started    = $r['date_debut'] <= date('Y-m-d');
        $next       = $started ? 'en_cours' : 'confirmee';
        $this->pdo->prepare('UPDATE location SET statut = ?, id_mouvement = ? WHERE id = ?')
            ->execute([$next, $movementId, $r['id']]);
        $this->voitures->setStatus((int)$r['id_voiture'], $started ? 'loue' : 'reserve');
        $this->history->record('location', (int)$r['id'], $r['statut'], $next, (int)$actor['id']);
    }

    private function cancel(array $actor, array $r, array $input): void
    {
        if (in_array($r['statut'], ['annulee', 'terminee'], true)) {
            throw new DomainException('Cette location ne peut plus être annulée.');
        }
        $this->paiements->assertNoUnrefunded('location', (int)$r['id']);
        $this->pdo->prepare(
            "UPDATE location SET statut = 'annulee', annulee_le = datetime('now'), motif_annulation = ?
             WHERE id = ?"
        )->execute([trim((string)($input['motif'] ?? '')) ?: null, $r['id']]);
        $this->voitures->restoreStatus((int)$r['id_voiture']);
        $this->history->record('location', (int)$r['id'], $r['statut'], 'annulee', (int)$actor['id']);
    }

    private function finish(array $actor, array $r): void
    {
        if (!in_array($r['statut'], ['confirmee', 'en_cours'], true)) {
            throw new DomainException('Seule une location confirmée ou en cours peut être terminée.');
        }
        if ($r['date_debut'] > date('Y-m-d')) {
            throw new DomainException('Une location ne peut pas être terminée avant sa date de début.');
        }
        $this->pdo->prepare("UPDATE location SET statut = 'terminee' WHERE id = ?")->execute([$r['id']]);
        $this->voitures->restoreStatus((int)$r['id_voiture']);
        $this->history->record('location', (int)$r['id'], $r['statut'], 'terminee', (int)$actor['id']);
    }

    private function start(array $actor, array $r): void
    {
        if ($r['statut'] !== 'confirmee' || $r['date_debut'] > date('Y-m-d') || $r['date_fin'] < date('Y-m-d')) {
            throw new DomainException('Cette location ne peut pas être démarrée aujourd’hui.');
        }
        $this->pdo->prepare("UPDATE location SET statut = 'en_cours' WHERE id = ?")->execute([$r['id']]);
        $this->voitures->setStatus((int)$r['id_voiture'], 'loue');
        $this->history->record('location', (int)$r['id'], $r['statut'], 'en_cours', (int)$actor['id']);
    }

    private function extend(array $r, array $input): void
    {
        if (!in_array($r['statut'], ['confirmee', 'en_cours'], true)) {
            throw new DomainException('Seule une location confirmée ou en cours peut être prolongée.');
        }
        $newEnd = trim((string)($input['date_fin'] ?? ''));
        if (!$this->validDate($newEnd) || $newEnd < date('Y-m-d') || $newEnd <= $r['date_fin']) {
            throw new DomainException('La nouvelle date doit prolonger la location.');
        }
        $this->assertNoRentalConflict((int)$r['id_voiture'], $r['date_debut'], $newEnd, (int)$r['id']);
        $base     = (float)$r['prix_jour'] * $this->rentalDays($r['date_debut'], $newEnd);
        $discount = min((float)$r['montant_remise'], $base);
        $this->pdo->prepare('UPDATE location SET date_fin = ?, montant_total = ?, montant_remise = ? WHERE id = ?')
            ->execute([$newEnd, $base - $discount, $discount, $r['id']]);
    }

    private function byId(int $id): array
    {
        $q = $this->pdo->prepare('SELECT * FROM location WHERE id = ?');
        $q->execute([$id]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new DomainException('Location introuvable.');
        }
        return $row;
    }

    private function findRentalTariff(int $id, string $date): array
    {
        if ($id < 1) {
            throw new DomainException('Choisissez un tarif de location.');
        }
        $st = $this->pdo->prepare(
            "SELECT t.id, t.prix FROM tarif t
             JOIN type_service s ON s.id_type_service = t.id_type_service
             WHERE t.id = ? AND s.libelle = 'location' AND t.is_active = 1
               AND t.date_debut <= ? AND (t.date_fin IS NULL OR t.date_fin >= ?)"
        );
        $st->execute([$id, $date, $date]);
        $tariff = $st->fetch(PDO::FETCH_ASSOC);
        if (!$tariff) {
            throw new DomainException('Le tarif n’est pas actif pour cette date.');
        }
        return $tariff;
    }

    private function rentalDays(string $start, string $end): int
    {
        return max(1, (int)(new DateTime($start))->diff(new DateTime($end))->days);
    }

    private function assertDateRange(string $start, string $end): void
    {
        if (!$this->validDate($start) || !$this->validDate($end) || $end < $start || $start < date('Y-m-d')) {
            throw new DomainException('Les dates de location sont invalides.');
        }
    }

    private function validDate(string $date): bool
    {
        $parsed = DateTime::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    private function assertNoRentalConflict(int $vehicleId, string $start, string $end, int $ignoreId = 0): void
    {
        $st = $this->pdo->prepare(
            "SELECT COUNT(*) FROM location
             WHERE id_voiture = ? AND statut IN ('en_attente', 'confirmee', 'en_cours')
               AND date_debut <= ? AND date_fin >= ? AND id != ?"
        );
        $st->execute([$vehicleId, $end, $start, $ignoreId]);
        if ((int)$st->fetchColumn() > 0) {
            throw new DomainException('Le véhicule est déjà réservé sur cette période.');
        }
    }

    private function assertNoActiveSale(int $vehicleId): void
    {
        $st = $this->pdo->prepare(
            "SELECT 1 FROM vente WHERE id_voiture = ? AND statut IN ('en_attente', 'confirmee') LIMIT 1"
        );
        $st->execute([$vehicleId]);
        if ($st->fetchColumn()) {
            throw new DomainException('Ce véhicule est déjà réservé ou vendu dans le cadre d’une vente.');
        }
    }

    // À copier depuis BusinessService :
    // , , assertDateRange, validDate,
    // assertNoRentalConflict, assertNoActiveSale
}