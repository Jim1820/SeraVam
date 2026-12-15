<?php
class BusinessService
{
    private AuthorizationService $authorization;
    private AuditService $audit;

    public function __construct(private PDO $pdo)
    {
        $this->authorization = new AuthorizationService($pdo);
        $this->audit = new AuditService($pdo);
    }

    private function assertNoUnrefundedPayments(string $type, int $operationId): void
    {
        $column = $type === 'vente' ? 'id_vente' : 'id_location';
        $st = $this->pdo->prepare(
            "SELECT COUNT(*) FROM paiement WHERE {$column} = ? AND statut = 'paye'"
        );
        $st->execute([$operationId]);
        if ((int)$st->fetchColumn() > 0) {
            throw new DomainException('Remboursez d’abord les paiements reçus avant d’annuler cette opération.');
        }
    }

    public function clients(array $actor): array
    {
        $this->authorization->requireRole($actor, 'vendeur');
        return $this->pdo->query(
            'SELECT id, nom, prenom, telephone, email, adresse FROM client ORDER BY id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createClient(array $actor, array $input): int
    {
        $this->authorization->requireRole($actor, 'vendeur');
        $nom = trim((string)($input['nom'] ?? ''));
        $prenom = trim((string)($input['prenom'] ?? ''));
        $telephone = trim((string)($input['telephone'] ?? ''));
        $email = mb_strtolower(trim((string)($input['email'] ?? '')));
        $adresse = trim((string)($input['adresse'] ?? ''));

        if (mb_strlen($nom) < 2) {
            throw new DomainException('Le nom du client doit contenir au moins 2 caractères.');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('L’adresse e-mail du client est invalide.');
        }

        $this->pdo->beginTransaction();
        try {
            $st = $this->pdo->prepare(
                'INSERT INTO client (nom, prenom, telephone, email, adresse) VALUES (?, ?, ?, ?, ?)'
            );
            $st->execute([
                $nom,
                $prenom ?: null,
                $telephone ?: null,
                $email ?: null,
                $adresse ?: null,
            ]);
            $id = (int)$this->pdo->lastInsertId();
            $this->audit->record($actor, 'creation', 'client', $id, ['nom' => $nom]);
            $this->pdo->commit();
            return $id;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function transactionFormOptions(array $actor): array
    {
        $this->authorization->requireRole($actor, 'vendeur');
        $vehicles = $this->pdo->query(
            "SELECT v.id, v.modele, v.prix, v.matricule, m.nom AS marque
             FROM voiture v
             JOIN marque m ON m.id_marque = v.id_marque
             JOIN status_vehicule sv ON sv.id = (
                 SELECT sv2.id FROM status_vehicule sv2
                 WHERE sv2.id_vehicule = v.id ORDER BY sv2.id DESC LIMIT 1
             )
             JOIN status s ON s.id_status = sv.id_status
             WHERE v.archived_at IS NULL AND s.libelle = 'disponible'
             ORDER BY m.nom, v.modele"
        )->fetchAll(PDO::FETCH_ASSOC);
        $clients = $this->pdo->query(
            'SELECT id, nom, prenom FROM client ORDER BY nom, prenom'
        )->fetchAll(PDO::FETCH_ASSOC);
        $tariffs = $this->pdo->query(
            "SELECT t.id, t.libelle, t.prix FROM tarif t
             JOIN type_service ts ON ts.id_type_service = t.id_type_service
             WHERE ts.libelle = 'location' AND t.is_active = 1
               AND t.date_debut <= date('now')
               AND (t.date_fin IS NULL OR t.date_fin >= date('now'))
             ORDER BY t.prix"
        )->fetchAll(PDO::FETCH_ASSOC);
        $offers = $this->pdo->query(
            "SELECT o.id, o.libelle, o.type_remise, o.valeur_remise, ts.libelle AS service FROM offre o
             LEFT JOIN type_service ts ON ts.id_type_service = o.id_type_service
             WHERE o.is_active = 1 AND date('now') BETWEEN o.date_debut AND o.date_fin
               AND (o.id_type_service IS NULL OR ts.libelle IN ('vente', 'location'))
             ORDER BY o.libelle"
        )->fetchAll(PDO::FETCH_ASSOC);

        return ['vehicles' => $vehicles, 'clients' => $clients, 'tariffs' => $tariffs, 'offers' => $offers];
    }

    public function createSale(array $actor, array $input): int
    {
        $this->authorization->requireRole($actor, 'vendeur');
        $vehicleId = (int)($input['vehicle_id'] ?? 0);
        $clientId = (int)($input['client_id'] ?? 0);
        $vehicle = $this->availableVehicle($vehicleId);
        $this->assertClientExists($clientId);
        $price = (float)$vehicle['prix'];
        [$offerId, $discount] = $this->discount($input['offer_id'] ?? '', $price, 'vente');

        $this->pdo->beginTransaction();
        try {
            $this->assertVehicleStillAvailable($vehicleId);
            $insert = $this->pdo->prepare(
                "INSERT INTO vente
                    (id_voiture, id_client, id_user, prix_vente, statut, montant_remise, id_offre)
                 VALUES (?, ?, ?, ?, 'en_attente', ?, ?)"
            );
            $insert->execute([
                $vehicleId,
                $clientId,
                (int)$actor['id'],
                $price,
                $discount,
                $offerId,
            ]);
            $saleId = (int)$this->pdo->lastInsertId();
            $this->setVehicleStatus($vehicleId, 'reserve');
            $this->recordStatusHistory('vente', $saleId, null, 'en_attente', (int)$actor['id']);
            $this->audit->record($actor, 'initialisation', 'vente', $saleId, ['vehicule_id' => $vehicleId]);
            $this->pdo->commit();
            return $saleId;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function createRental(array $actor, array $input): int
    {
        $this->authorization->requireRole($actor, 'vendeur');
        $vehicleId = (int)($input['vehicle_id'] ?? 0);
        $clientId = (int)($input['client_id'] ?? 0);
        $start = trim((string)($input['date_debut'] ?? ''));
        $end = trim((string)($input['date_fin'] ?? ''));
        $vehicle = $this->availableVehicle($vehicleId);
        $this->assertClientExists($clientId);
        $this->assertDateRange($start, $end);
        $tariff = $this->findRentalTariff((int)($input['tariff_id'] ?? 0), $start);
        $days = $this->rentalDays($start, $end);
        $base = (float)$tariff['prix'] * $days;
        [$offerId, $discount] = $this->discount($input['offer_id'] ?? '', $base, 'location');

        $this->pdo->beginTransaction();
        try {
            $this->assertVehicleStillAvailable($vehicleId);
            $this->assertNoRentalConflict($vehicleId, $start, $end);
            $insert = $this->pdo->prepare(
                "INSERT INTO location
                    (id_voiture, id_client, id_user, date_debut, date_fin, prix_jour,
                     montant_total, statut, montant_remise, id_offre)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'en_attente', ?, ?)"
            );
            $insert->execute([
                $vehicleId,
                $clientId,
                (int)$actor['id'],
                $start,
                $end,
                (float)$tariff['prix'],
                max(0, $base - $discount),
                $discount,
                $offerId,
            ]);
            $rentalId = (int)$this->pdo->lastInsertId();
            $this->setVehicleStatus($vehicleId, 'reserve');
            $this->recordStatusHistory('location', $rentalId, null, 'en_attente', (int)$actor['id']);
            $this->audit->record($actor, 'initialisation', 'location', $rentalId, ['vehicule_id' => $vehicleId]);
            $this->pdo->commit();
            return $rentalId;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function sales(array $actor): array
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        return $this->pdo->query(
            'SELECT v.id, v.id_client, v.prix_vente, v.montant_remise, v.statut, v.date_vente,
                    c.nom AS client_nom, c.prenom AS client_prenom,
                     a.modele, a.matricule, u.prenom AS employe,
                     COALESCE((SELECT SUM(p.montant) FROM paiement p
                               WHERE p.id_vente = v.id AND p.statut = \'paye\'), 0) AS montant_paye
             FROM vente v
             JOIN client c ON c.id = v.id_client
             JOIN voiture a ON a.id = v.id_voiture
             LEFT JOIN users u ON u.id = v.id_user
             ORDER BY v.id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateSale(array $actor, array $input): void
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        $id = (int)($input['sale_id'] ?? 0);
        $clientId = (int)($input['client_id'] ?? 0);
        $price = filter_var($input['prix_vente'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($id < 1 || $clientId < 1 || $price === false || $price < 0) {
            throw new DomainException('Les informations de vente sont invalides.');
        }
        $this->assertClientExists($clientId);
        $sale = $this->saleById($id);
        if ($sale['statut'] === 'annulee') {
            throw new DomainException('Une vente annulée ne peut plus être modifiée.');
        }

        $this->pdo->beginTransaction();
        try {
            $paidQuery = $this->pdo->prepare(
                "SELECT COALESCE(SUM(montant), 0) FROM paiement WHERE id_vente = ? AND statut = 'paye'"
            );
            $paidQuery->execute([$id]);
            $alreadyPaid = (float)$paidQuery->fetchColumn();
            $saleTotal = max(0, (float)$price - (float)$sale['montant_remise']);
            if ($saleTotal < $alreadyPaid) {
                throw new DomainException('Le nouveau prix est inférieur aux paiements déjà enregistrés.');
            }
            $update = $this->pdo->prepare('UPDATE vente SET id_client = ?, prix_vente = ? WHERE id = ?');
            $update->execute([$clientId, (float)$price, $id]);
            $this->audit->record($actor, 'modification', 'vente', $id, ['prix_vente' => (float)$price]);
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function actOnSale(array $actor, int $id, string $action, string $reason = ''): void
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        $sale = $this->saleById($id);
        $this->pdo->beginTransaction();
        try {
            if ($action === 'confirmer') {
                if ($sale['statut'] !== 'en_attente') {
                    throw new DomainException('Seule une vente en attente peut être confirmée.');
                }
                $paidQuery = $this->pdo->prepare(
                    "SELECT COALESCE(SUM(montant), 0) FROM paiement
                     WHERE id_vente = ? AND statut = 'paye'"
                );
                $paidQuery->execute([$id]);
                $total = max(0, (float)$sale['prix_vente'] - (float)$sale['montant_remise']);
                if ((float)$paidQuery->fetchColumn() + 0.00001 < $total) {
                    throw new DomainException('Le paiement intégral de la vente est requis avant confirmation.');
                }
                $this->assertVehicleNotSold($sale['id_voiture']);
                $movementId = $this->createMovement((int)$sale['id_voiture'], 'vente');
                $update = $this->pdo->prepare(
                    "UPDATE vente SET statut = 'confirmee', id_mouvement = ? WHERE id = ?"
                );
                $update->execute([$movementId, $id]);
                $this->setVehicleStatus((int)$sale['id_voiture'], 'vendu');
                $this->recordStatusHistory('vente', $id, $sale['statut'], 'confirmee', (int)$actor['id']);
            } elseif ($action === 'annuler') {
                if ($sale['statut'] === 'annulee') {
                    throw new DomainException('Cette vente est déjà annulée.');
                }
                $this->assertNoUnrefundedPayments('vente', $id);
                $update = $this->pdo->prepare(
                    "UPDATE vente SET statut = 'annulee', annulee_le = datetime('now'), motif_annulation = ?
                     WHERE id = ?"
                );
                $update->execute([trim($reason) ?: null, $id]);
                $this->restoreVehicleStatus((int)$sale['id_voiture']);
                $this->recordStatusHistory('vente', $id, $sale['statut'], 'annulee', (int)$actor['id']);
            } else {
                throw new DomainException('Action sur la vente invalide.');
            }
            $this->audit->record($actor, $action, 'vente', $id, ['motif' => trim($reason)]);
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function rentals(array $actor, array $filters = []): array
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        $conditions = [];
        $parameters = [];
        if (($filters['overdue'] ?? '') === '1') {
            $conditions[] = "l.statut IN ('confirmee', 'en_cours')";
            $conditions[] = "l.date_fin < date('now')";
        }
        $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
        $query = $this->pdo->prepare(
            'SELECT l.id, l.date_debut, l.date_fin, l.prix_jour, l.montant_total,
                    l.montant_remise, l.statut, l.id_voiture, l.id_client,
                    c.nom AS client_nom, c.prenom AS client_prenom,
                    v.modele, v.matricule, u.prenom AS employe
             FROM location l
             JOIN client c ON c.id = l.id_client
             JOIN voiture v ON v.id = l.id_voiture
             LEFT JOIN users u ON u.id = l.id_user
             ' . $where . '
             ORDER BY l.id DESC'
        );
        $query->execute($parameters);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateRental(array $actor, array $input): void
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        $id = (int)($input['rental_id'] ?? 0);
        $start = trim((string)($input['date_debut'] ?? ''));
        $end = trim((string)($input['date_fin'] ?? ''));
        $clientId = (int)($input['client_id'] ?? 0);
        $price = filter_var($input['prix_jour'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($id < 1 || $clientId < 1 || $price === false || $price < 0) {
            throw new DomainException('Les informations de location sont invalides.');
        }
        $rental = $this->rentalById($id);
        if ($rental['statut'] === 'annulee' || $rental['statut'] === 'terminee') {
            throw new DomainException('Cette location ne peut plus être modifiée.');
        }
        if ($rental['statut'] !== 'en_attente' && $start !== $rental['date_debut']) {
            throw new DomainException('La date de début ne peut plus être modifiée après validation.');
        }

        $this->pdo->beginTransaction();
        try {
            $this->assertClientExists($clientId);
            if (!$this->validDate($start) || !$this->validDate($end) || $end < $start
                || ($rental['statut'] === 'en_attente' && $start < date('Y-m-d'))
                || (in_array($rental['statut'], ['confirmee', 'en_cours'], true)
                    && $end < date('Y-m-d'))) {
                throw new DomainException('Les dates de location sont invalides.');
            }
            $this->assertNoRentalConflict((int)$rental['id_voiture'], $start, $end, $id);
            $days = $this->rentalDays($start, $end);
            $base = (float)$price * $days;
            $discount = min((float)$rental['montant_remise'], $base);
            $newTotal = $base - $discount;
            $paidQuery = $this->pdo->prepare(
                "SELECT COALESCE(SUM(montant), 0) FROM paiement WHERE id_location = ? AND statut = 'paye'"
            );
            $paidQuery->execute([$id]);
            if ($newTotal < (float)$paidQuery->fetchColumn()) {
                throw new DomainException('Le nouveau total est inférieur aux paiements déjà enregistrés.');
            }
            $update = $this->pdo->prepare(
                'UPDATE location SET id_client = ?, date_debut = ?, date_fin = ?, prix_jour = ?,
                                     montant_total = ?, montant_remise = ? WHERE id = ?'
            );
            $update->execute([$clientId, $start, $end, (float)$price, $newTotal, $discount, $id]);
            $this->audit->record($actor, 'modification', 'location', $id, ['date_fin' => $end]);
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function actOnRental(array $actor, int $id, string $action, array $input = []): void
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        $rental = $this->rentalById($id);
        $this->pdo->beginTransaction();
        try {
            if ($action === 'confirmer') {
                if ($rental['statut'] !== 'en_attente') {
                    throw new DomainException('Seule une location en attente peut être confirmée.');
                }
                if ($rental['date_fin'] < date('Y-m-d')) {
                    throw new DomainException('La période de cette location est déjà terminée.');
                }
                $this->assertNoRentalConflict(
                    (int)$rental['id_voiture'],
                    $rental['date_debut'],
                    $rental['date_fin'],
                    $id
                );
                $this->assertNoActiveSale((int)$rental['id_voiture']);
                $movementId = $this->createMovement((int)$rental['id_voiture'], 'location');
                $nextStatus = $rental['date_debut'] <= date('Y-m-d') ? 'en_cours' : 'confirmee';
                $update = $this->pdo->prepare(
                    'UPDATE location SET statut = ?, id_mouvement = ? WHERE id = ?'
                );
                $update->execute([$nextStatus, $movementId, $id]);
                $this->setVehicleStatus(
                    (int)$rental['id_voiture'],
                    $rental['date_debut'] <= date('Y-m-d') ? 'loue' : 'reserve'
                );
                $this->recordStatusHistory(
                    'location',
                    $id,
                    $rental['statut'],
                    $nextStatus,
                    (int)$actor['id']
                );
            } elseif ($action === 'annuler') {
                if (in_array($rental['statut'], ['annulee', 'terminee'], true)) {
                    throw new DomainException('Cette location ne peut plus être annulée.');
                }
                $this->assertNoUnrefundedPayments('location', $id);
                $update = $this->pdo->prepare(
                    "UPDATE location SET statut = 'annulee', annulee_le = datetime('now'), motif_annulation = ?
                     WHERE id = ?"
                );
                $update->execute([trim((string)($input['motif'] ?? '')) ?: null, $id]);
                $this->restoreVehicleStatus((int)$rental['id_voiture']);
                $this->recordStatusHistory(
                    'location',
                    $id,
                    $rental['statut'],
                    'annulee',
                    (int)$actor['id']
                );
            } elseif ($action === 'terminer') {
                if (!in_array($rental['statut'], ['confirmee', 'en_cours'], true)) {
                    throw new DomainException('Seule une location confirmée ou en cours peut être terminée.');
                }
                if ($rental['date_debut'] > date('Y-m-d')) {
                    throw new DomainException('Une location ne peut pas être terminée avant sa date de début.');
                }
                $update = $this->pdo->prepare("UPDATE location SET statut = 'terminee' WHERE id = ?");
                $update->execute([$id]);
                $this->restoreVehicleStatus((int)$rental['id_voiture']);
                $this->recordStatusHistory(
                    'location',
                    $id,
                    $rental['statut'],
                    'terminee',
                    (int)$actor['id']
                );
            } elseif ($action === 'demarrer') {
                if ($rental['statut'] !== 'confirmee' || $rental['date_debut'] > date('Y-m-d')
                    || $rental['date_fin'] < date('Y-m-d')) {
                    throw new DomainException('Cette location ne peut pas être démarrée aujourd’hui.');
                }
                $update = $this->pdo->prepare("UPDATE location SET statut = 'en_cours' WHERE id = ?");
                $update->execute([$id]);
                $this->setVehicleStatus((int)$rental['id_voiture'], 'loue');
                $this->recordStatusHistory(
                    'location',
                    $id,
                    $rental['statut'],
                    'en_cours',
                    (int)$actor['id']
                );
            } elseif ($action === 'prolonger') {
                if (!in_array($rental['statut'], ['confirmee', 'en_cours'], true)) {
                    throw new DomainException('Seule une location confirmée ou en cours peut être prolongée.');
                }
                $newEnd = trim((string)($input['date_fin'] ?? ''));
                if (!$this->validDate($newEnd) || $newEnd < date('Y-m-d') || $newEnd <= $rental['date_fin']) {
                    throw new DomainException('La nouvelle date doit prolonger la location.');
                }
                $this->assertNoRentalConflict(
                    (int)$rental['id_voiture'],
                    $rental['date_debut'],
                    $newEnd,
                    $id
                );
                $days = $this->rentalDays($rental['date_debut'], $newEnd);
                $base = (float)$rental['prix_jour'] * $days;
                $discount = min((float)$rental['montant_remise'], $base);
                $update = $this->pdo->prepare(
                    'UPDATE location SET date_fin = ?, montant_total = ?, montant_remise = ? WHERE id = ?'
                );
                $update->execute([$newEnd, $base - $discount, $discount, $id]);
            } else {
                throw new DomainException('Action sur la location invalide.');
            }
            $this->audit->record($actor, $action, 'location', $id, [
                'motif' => trim((string)($input['motif'] ?? '')),
                'date_fin' => $input['date_fin'] ?? null,
            ]);
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function payments(array $actor): array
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

    public function statusHistory(array $actor, string $operationType, int $operationId): array
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        if (!in_array($operationType, ['vente', 'location'], true) || $operationId < 1) {
            throw new DomainException('Historique de statut invalide.');
        }
        $query = $this->pdo->prepare(
            'SELECT h.old_status, h.new_status, h.created_at,
                    u.prenom, u.nom
             FROM operation_status_history h
             LEFT JOIN users u ON u.id = h.id_user
             WHERE h.operation_type = ? AND h.operation_id = ?
             ORDER BY h.id ASC'
        );
        $query->execute([$operationType, $operationId]);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public function paymentsForSale(array $actor, int $saleId): array
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        $this->saleById($saleId);
        $query = $this->pdo->prepare(
            'SELECT id, montant, moyen, statut, date_paiement, reference
             FROM paiement WHERE id_vente = ? ORDER BY id DESC'
        );
        $query->execute([$saleId]);
        return $query->fetchAll(PDO::FETCH_ASSOC);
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

    public function recordPayment(array $actor, array $input): void
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        $saleId = (int)($input['sale_id'] ?? 0);
        $rentalId = (int)($input['rental_id'] ?? 0);
        $amount = filter_var($input['montant'] ?? null, FILTER_VALIDATE_FLOAT);
        $method = (string)($input['moyen'] ?? '');
        if (($saleId > 0) === ($rentalId > 0) || $amount === false || $amount <= 0
            || !in_array($method, ['especes', 'virement', 'mobile_money', 'carte', 'autre'], true)) {
            throw new DomainException('Renseignez une opération, un montant et un moyen de paiement valides.');
        }

        $this->pdo->beginTransaction();
        try {
        if ($saleId > 0) {
            $operation = $this->saleById($saleId);
            $total = max(0, (float)$operation['prix_vente'] - (float)$operation['montant_remise']);
            $condition = 'id_vente = ?';
            $operationId = $saleId;
            if (!in_array($operation['statut'], ['en_attente', 'confirmee'], true)) {
                throw new DomainException('Cette vente ne peut pas recevoir de paiement.');
            }
        } else {
            $operation = $this->rentalById($rentalId);
            $total = (float)$operation['montant_total'];
            $condition = 'id_location = ?';
            $operationId = $rentalId;
            if (!in_array($operation['statut'], ['confirmee', 'en_cours', 'terminee'], true)) {
                throw new DomainException('Cette location ne peut pas recevoir de paiement.');
            }
        }

        $paidQuery = $this->pdo->prepare(
            "SELECT COALESCE(SUM(montant), 0) FROM paiement
             WHERE {$condition} AND statut = 'paye'"
        );
        $paidQuery->execute([$operationId]);
        $remaining = $total - (float)$paidQuery->fetchColumn();
        if ((float)$amount > $remaining + 0.00001) {
            throw new DomainException('Le montant dépasse le solde restant à payer.');
        }

        $insert = $this->pdo->prepare(
            "INSERT INTO paiement (id_vente, id_location, montant, moyen, statut, date_paiement, reference, note, id_user)
             VALUES (?, ?, ?, ?, 'paye', datetime('now'), ?, ?, ?)"
        );
        $insert->execute([
            $saleId ?: null,
            $rentalId ?: null,
            (float)$amount,
            $method,
            trim((string)($input['reference'] ?? '')) ?: null,
            trim((string)($input['note'] ?? '')) ?: null,
            (int)$actor['id'],
        ]);
        $this->audit->record($actor, 'paiement_enregistre', 'paiement', (int)$this->pdo->lastInsertId(), [
            'montant' => (float)$amount,
            'operation_id' => $operationId,
        ]);
        $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function refundPayment(array $actor, int $paymentId): void
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        if ($paymentId < 1) {
            throw new DomainException('Paiement invalide.');
        }
        $this->pdo->beginTransaction();
        try {
            $st = $this->pdo->prepare("UPDATE paiement SET statut = 'rembourse' WHERE id = ? AND statut = 'paye'");
            $st->execute([$paymentId]);
            if ($st->rowCount() !== 1) {
                throw new DomainException('Seul un paiement reçu peut être remboursé.');
            }
            $this->audit->record($actor, 'remboursement', 'paiement', $paymentId);
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function pricing(array $actor): array
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        return [
            'tariffs' => $this->pdo->query(
                'SELECT t.id, t.libelle, t.prix, t.date_debut, t.date_fin, t.is_active, s.libelle AS service
                 FROM tarif t JOIN type_service s ON s.id_type_service = t.id_type_service
                 ORDER BY t.id DESC'
            )->fetchAll(PDO::FETCH_ASSOC),
            'offers' => $this->pdo->query(
                'SELECT o.id, o.libelle, o.description, o.type_remise, o.valeur_remise,
                        o.date_debut, o.date_fin, o.is_active, s.libelle AS service
                 FROM offre o LEFT JOIN type_service s ON s.id_type_service = o.id_type_service
                 ORDER BY o.id DESC'
            )->fetchAll(PDO::FETCH_ASSOC),
        ];
    }

    public function saveTariff(array $actor, array $input): void
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        $label = trim((string)($input['libelle'] ?? ''));
        $price = filter_var($input['prix'] ?? null, FILTER_VALIDATE_FLOAT);
        $start = trim((string)($input['date_debut'] ?? ''));
        $end = trim((string)($input['date_fin'] ?? ''));
        $service = (string)($input['service'] ?? '');
        if ($label === '' || $price === false || $price < 0
            || !in_array($service, ['location', 'vente'], true)
            || !$this->validDate($start) || ($end !== '' && (!$this->validDate($end) || $end < $start))) {
            throw new DomainException('Informations de tarif invalides.');
        }
        $serviceId = $this->serviceId($service);

        $this->pdo->beginTransaction();
        try {
            if (!empty($input['tariff_id'])) {
                $id = (int)$input['tariff_id'];
                $exists = $this->pdo->prepare('SELECT 1 FROM tarif WHERE id = ?');
                $exists->execute([$id]);
                if (!$exists->fetchColumn()) {
                    throw new DomainException('Tarif introuvable.');
                }
                $st = $this->pdo->prepare(
                    'UPDATE tarif SET id_type_service = ?, libelle = ?, prix = ?, date_debut = ?, date_fin = ?
                     WHERE id = ?'
                );
                $st->execute([$serviceId, $label, (float)$price, $start, $end ?: null, $id]);
                $action = 'modification';
            } else {
                $st = $this->pdo->prepare(
                    'INSERT INTO tarif (id_type_service, libelle, prix, date_debut, date_fin)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $st->execute([$serviceId, $label, (float)$price, $start, $end ?: null]);
                $id = (int)$this->pdo->lastInsertId();
                $action = 'creation';
            }
            $this->audit->record($actor, $action, 'tarif', $id, ['libelle' => $label]);
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($error instanceof PDOException && str_contains($error->getMessage(), 'UNIQUE')) {
                throw new DomainException('Un tarif existe déjà avec ce libellé et cette date de début.');
            }
            throw $error;
        }
    }

    public function saveOffer(array $actor, array $input): void
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        $label = trim((string)($input['libelle'] ?? ''));
        $description = trim((string)($input['description'] ?? ''));
        $discountType = (string)($input['type_remise'] ?? '');
        $value = filter_var($input['valeur_remise'] ?? null, FILTER_VALIDATE_FLOAT);
        $start = trim((string)($input['date_debut'] ?? ''));
        $end = trim((string)($input['date_fin'] ?? ''));
        $service = (string)($input['service'] ?? '');
        if ($label === '' || $value === false || $value <= 0
            || !in_array($discountType, ['pourcentage', 'montant'], true)
            || ($discountType === 'pourcentage' && $value > 100)
            || !in_array($service, ['tous', 'location', 'vente'], true)
            || !$this->validDate($start) || !$this->validDate($end) || $end < $start) {
            throw new DomainException('Informations d’offre invalides.');
        }
        $serviceId = $service === 'tous' ? null : $this->serviceId($service);

        $this->pdo->beginTransaction();
        try {
            if (!empty($input['offer_id'])) {
                $id = (int)$input['offer_id'];
                $exists = $this->pdo->prepare('SELECT 1 FROM offre WHERE id = ?');
                $exists->execute([$id]);
                if (!$exists->fetchColumn()) {
                    throw new DomainException('Offre introuvable.');
                }
                $st = $this->pdo->prepare(
                    'UPDATE offre SET id_type_service = ?, libelle = ?, description = ?,
                                      type_remise = ?, valeur_remise = ?, date_debut = ?, date_fin = ?
                     WHERE id = ?'
                );
                $st->execute([
                    $serviceId, $label, $description ?: null, $discountType, (float)$value,
                    $start, $end, $id,
                ]);
                $action = 'modification';
            } else {
                $st = $this->pdo->prepare(
                    'INSERT INTO offre
                        (id_type_service, libelle, description, type_remise, valeur_remise, date_debut, date_fin)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $st->execute([$serviceId, $label, $description ?: null, $discountType, (float)$value, $start, $end]);
                $id = (int)$this->pdo->lastInsertId();
                $action = 'creation';
            }
            $this->audit->record($actor, $action, 'offre', $id, ['libelle' => $label]);
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function setPricingActive(array $actor, string $type, int $id, bool $active): void
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        if ($id < 1 || !in_array($type, ['tarif', 'offre'], true)) {
            throw new DomainException('Élément tarifaire invalide.');
        }
        $table = $type === 'tarif' ? 'tarif' : 'offre';
        $this->pdo->beginTransaction();
        try {
            $st = $this->pdo->prepare("UPDATE {$table} SET is_active = ? WHERE id = ?");
            $st->execute([$active ? 1 : 0, $id]);
            if ($st->rowCount() === 0) {
                $exists = $this->pdo->prepare("SELECT 1 FROM {$table} WHERE id = ?");
                $exists->execute([$id]);
                if (!$exists->fetchColumn()) {
                    throw new DomainException('Tarif ou offre introuvable.');
                }
                $this->pdo->commit();
                return;
            }
            $this->audit->record($actor, $active ? 'activation' : 'desactivation', $type, $id);
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function reports(array $actor, array $filters = []): array
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        $start = trim((string)($filters['date_debut'] ?? ''));
        $end = trim((string)($filters['date_fin'] ?? ''));
        if (($start !== '' && !$this->validDate($start))
            || ($end !== '' && !$this->validDate($end))
            || ($start !== '' && $end !== '' && $end < $start)) {
            throw new DomainException('La période du rapport est invalide.');
        }
        $saleRange = $this->dateRangeSql('date_vente', $start, $end);
        $rentalRange = $this->dateRangeSql('date_debut', $start, $end);
        return [
            'fleet' => $this->pdo->query(
                'SELECT s.libelle, COUNT(*) AS total
                 FROM voiture v
                 JOIN status_vehicule sv ON sv.id = (
                     SELECT sv2.id FROM status_vehicule sv2
                     WHERE sv2.id_vehicule = v.id ORDER BY sv2.id DESC LIMIT 1
                 )
                 JOIN status s ON s.id_status = sv.id_status
                 WHERE v.archived_at IS NULL GROUP BY s.libelle ORDER BY s.libelle'
            )->fetchAll(PDO::FETCH_ASSOC),
            'sales' => $this->sumForPeriod(
                "SELECT COALESCE(SUM(prix_vente - montant_remise), 0)
                 FROM vente WHERE statut = 'confirmee'",
                'date_vente',
                $start,
                $end
            ),
            'rentals' => $this->sumForPeriod(
                "SELECT COALESCE(SUM(montant_total), 0)
                 FROM location WHERE statut IN ('confirmee', 'en_cours', 'terminee')",
                'date_debut',
                $start,
                $end
            ),
            'payments' => $this->sumForPeriod(
                "SELECT COALESCE(SUM(montant), 0) FROM paiement WHERE statut = 'paye'",
                'date_paiement',
                $start,
                $end
            ),
            'pending_sales' => (int)$this->pdo->query(
                "SELECT COUNT(*) FROM vente WHERE statut = 'en_attente'{$saleRange}"
            )->fetchColumn(),
            'pending_rentals' => (int)$this->pdo->query(
                "SELECT COUNT(*) FROM location WHERE statut = 'en_attente'{$rentalRange}"
            )->fetchColumn(),
            'period_start' => $start,
            'period_end' => $end,
        ];
    }

    public function dashboardActivityStats(array $actor, array $filters = []): array
    {
        $role = $this->authorization->currentRole($actor);
        if (!in_array($role, ['admin', 'gestionnaire'], true)) {
            throw new DomainException('Ces statistiques sont réservées à l’administration et au gestionnaire.');
        }

        $today = date('Y-m-d');
        $period = is_scalar($filters['periode'] ?? null) ? (string)$filters['periode'] : 'mois';
        $start = '';
        $end = '';
        switch ($period) {
            case 'aujourdhui':
                $start = $end = $today;
                break;
            case '7jours':
                $start = (new DateTimeImmutable($today))->modify('-6 days')->format('Y-m-d');
                $end = $today;
                break;
            case '30jours':
                $start = (new DateTimeImmutable($today))->modify('-29 days')->format('Y-m-d');
                $end = $today;
                break;
            case 'annee':
                $start = date('Y-01-01');
                $end = $today;
                break;
            case 'tout':
                break;
            case 'personnalisee':
                $start = is_scalar($filters['date_debut'] ?? null)
                    ? trim((string)$filters['date_debut'])
                    : '';
                $end = is_scalar($filters['date_fin'] ?? null)
                    ? trim((string)$filters['date_fin'])
                    : '';
                if ($start === '' && $end === '') {
                    $start = date('Y-m-01');
                    $end = $today;
                }
                break;
            case 'mois':
            default:
                $period = 'mois';
                $start = date('Y-m-01');
                $end = $today;
                break;
        }

        if (($start !== '' && !$this->validDate($start))
            || ($end !== '' && !$this->validDate($end))
            || ($start !== '' && $end !== '' && $end < $start)) {
            throw new DomainException('La période choisie est invalide.');
        }

        $operations = "
            SELECT date(v.date_vente) AS registered_on, v.statut,
                   CASE WHEN v.statut = 'confirmee'
                        THEN MAX(0, v.prix_vente - v.montant_remise) ELSE 0 END AS sales_revenue,
                   0 AS rental_revenue, 'vente' AS operation_type
            FROM vente v
            UNION ALL
            SELECT date(COALESCE(
                       (SELECT j.created_at FROM journal_actions j
                        WHERE j.entite = 'location' AND j.entite_id = l.id
                          AND j.action = 'initialisation'
                        ORDER BY j.id LIMIT 1),
                       mv.date_mouvement,
                       l.date_debut
                   )) AS registered_on,
                   l.statut, 0 AS sales_revenue,
                   CASE WHEN l.statut IN ('confirmee', 'en_cours', 'terminee')
                        THEN l.montant_total ELSE 0 END AS rental_revenue,
                   'location' AS operation_type
            FROM location l
            LEFT JOIN mouvement_vehicule mv ON mv.id = l.id_mouvement
        ";

        $where = [];
        $parameters = [];
        if ($start !== '') {
            $where[] = 'registered_on >= ?';
            $parameters[] = $start;
        }
        if ($end !== '') {
            $where[] = 'registered_on <= ?';
            $parameters[] = $end;
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $summaryQuery = $this->pdo->prepare(
            "SELECT COUNT(*) AS orders_in_period,
                    COALESCE(SUM(CASE WHEN operation_type = 'vente' THEN 1 ELSE 0 END), 0) AS sales_in_period,
                    COALESCE(SUM(CASE WHEN operation_type = 'location' THEN 1 ELSE 0 END), 0) AS rentals_in_period,
                    COALESCE(SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END), 0) AS pending_orders,
                    COALESCE(SUM(CASE WHEN operation_type = 'vente' AND statut = 'en_attente' THEN 1 ELSE 0 END), 0) AS pending_sales,
                    COALESCE(SUM(CASE WHEN operation_type = 'location' AND statut = 'en_attente' THEN 1 ELSE 0 END), 0) AS pending_rentals,
                    COALESCE(SUM(sales_revenue + rental_revenue), 0) AS revenue
             FROM ({$operations}) operations{$whereSql}"
        );
        $summaryQuery->execute($parameters);
        $summary = $summaryQuery->fetch(PDO::FETCH_ASSOC);
        $todayQuery = $this->pdo->prepare(
            "SELECT COUNT(*) FROM ({$operations}) operations WHERE registered_on = ?"
        );
        $todayQuery->execute([$today]);

        $duration = null;
        if ($start !== '' && $end !== '') {
            $duration = (int)(new DateTimeImmutable($start))->diff(new DateTimeImmutable($end))->days;
        }
        $monthly = $duration === null || $duration > 62;
        $bucketExpression = $monthly ? "substr(registered_on, 1, 7)" : 'registered_on';
        $trendQuery = $this->pdo->prepare(
            "SELECT {$bucketExpression} AS bucket,
                    COALESCE(SUM(sales_revenue), 0) AS sales_revenue,
                    COALESCE(SUM(rental_revenue), 0) AS rental_revenue,
                    SUM(CASE WHEN operation_type = 'vente' THEN 1 ELSE 0 END) AS sales_count,
                    SUM(CASE WHEN operation_type = 'location' THEN 1 ELSE 0 END) AS rentals_count
             FROM ({$operations}) operations{$whereSql}
             GROUP BY bucket ORDER BY bucket"
        );
        $trendQuery->execute($parameters);
        $rows = $trendQuery->fetchAll(PDO::FETCH_ASSOC);

        $series = [];
        foreach ($rows as $row) {
            $series[$row['bucket']] = [
                'sales_revenue' => (float)$row['sales_revenue'],
                'rental_revenue' => (float)$row['rental_revenue'],
                'sales_count' => (int)$row['sales_count'],
                'rentals_count' => (int)$row['rentals_count'],
            ];
        }

        if ($start !== '' && $end !== '' && ($duration === null || $duration <= 3660)) {
            $cursor = new DateTimeImmutable($monthly ? substr($start, 0, 7) . '-01' : $start);
            $last = new DateTimeImmutable($monthly ? substr($end, 0, 7) . '-01' : $end);
            $step = $monthly ? 'P1M' : 'P1D';
            for (; $cursor <= $last; $cursor = $cursor->add(new DateInterval($step))) {
                $bucket = $monthly ? $cursor->format('Y-m') : $cursor->format('Y-m-d');
                if (!isset($series[$bucket])) {
                    $series[$bucket] = [
                        'sales_revenue' => 0.0,
                        'rental_revenue' => 0.0,
                        'sales_count' => 0,
                        'rentals_count' => 0,
                    ];
                }
            }
            ksort($series);
        }

        $trend = [];
        foreach ($series as $bucket => $values) {
            $trend[] = array_merge($values, [
                'label' => $monthly
                    ? DateTimeImmutable::createFromFormat('!Y-m', $bucket)->format('m/Y')
                    : DateTimeImmutable::createFromFormat('!Y-m-d', $bucket)->format('d/m'),
            ]);
        }

        return [
            'orders_today' => (int)$todayQuery->fetchColumn(),
            'orders_in_period' => (int)$summary['orders_in_period'],
            'sales_in_period' => (int)$summary['sales_in_period'],
            'rentals_in_period' => (int)$summary['rentals_in_period'],
            'pending_orders' => (int)$summary['pending_orders'],
            'pending_sales_in_period' => (int)$summary['pending_sales'],
            'pending_rentals_in_period' => (int)$summary['pending_rentals'],
            'revenue' => (float)$summary['revenue'],
            'period' => $period,
            'period_start' => $start,
            'period_end' => $end,
            'trend' => $trend,
            'trend_monthly' => $monthly,
        ];
    }

    public function dashboardAlerts(array $actor): array
    {
        $role = $this->authorization->currentRole($actor);
        if (!in_array($role, ['admin', 'gestionnaire'], true)) {
            throw new DomainException('Ces alertes sont réservées à l’administration et au gestionnaire.');
        }

        $lowStock = (int)$this->pdo->query(
            "SELECT COUNT(*) FROM voiture v
             JOIN status_vehicule sv ON sv.id = (
                 SELECT sv2.id FROM status_vehicule sv2
                 WHERE sv2.id_vehicule = v.id ORDER BY sv2.id DESC LIMIT 1
             )
             JOIN status s ON s.id_status = sv.id_status
             WHERE v.archived_at IS NULL AND s.libelle = 'disponible'"
        )->fetchColumn();
        $overdue = (int)$this->pdo->query(
            "SELECT COUNT(*) FROM location
             WHERE statut IN ('confirmee', 'en_cours') AND date_fin < date('now')"
        )->fetchColumn();

        $alerts = [];
        if ($lowStock < 3) {
            $alerts[] = [
                'type' => 'low_stock',
                'level' => 'warning',
                'title' => 'Stock disponible faible',
                'message' => $lowStock . ' véhicule(s) disponible(s), seuil recommandé : 3.',
                'link' => '/manager/vehicles?status=disponible',
                'link_label' => 'Voir les véhicules disponibles',
            ];
        }
        if ($overdue > 0) {
            $alerts[] = [
                'type' => 'overdue',
                'level' => 'danger',
                'title' => 'Locations en retard',
                'message' => $overdue . ' contrat(s) dont la date de fin est dépassée.',
                'link' => '/manager/rentals?overdue=1',
                'link_label' => 'Voir les locations en retard',
            ];
        }
        return $alerts;
    }

    private function clientsForSelect(): array
    {
        return $this->pdo->query('SELECT id, nom, prenom FROM client ORDER BY nom, prenom')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function managerClients(array $actor): array
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        return $this->clientsForSelect();
    }

    private function availableVehicle(int $id): array
    {
        if ($id < 1) {
            throw new DomainException('Sélectionnez un véhicule.');
        }
        $st = $this->pdo->prepare(
            "SELECT v.id, v.prix FROM voiture v
             JOIN status_vehicule sv ON sv.id = (
                 SELECT sv2.id FROM status_vehicule sv2
                 WHERE sv2.id_vehicule = v.id ORDER BY sv2.id DESC LIMIT 1
             )
             JOIN status s ON s.id_status = sv.id_status
             WHERE v.id = ? AND v.archived_at IS NULL AND s.libelle = 'disponible'"
        );
        $st->execute([$id]);
        $vehicle = $st->fetch(PDO::FETCH_ASSOC);
        if (!$vehicle) {
            throw new DomainException('Ce véhicule n’est plus disponible.');
        }
        return $vehicle;
    }

    private function assertVehicleStillAvailable(int $id): void
    {
        $this->availableVehicle($id);
    }

    private function assertVehicleNotSold(int $id): void
    {
        $st = $this->pdo->prepare(
            "SELECT s.libelle FROM voiture v
             JOIN status_vehicule sv ON sv.id = (
                 SELECT sv2.id FROM status_vehicule sv2
                 WHERE sv2.id_vehicule = v.id ORDER BY sv2.id DESC LIMIT 1
             )
             JOIN status s ON s.id_status = sv.id_status WHERE v.id = ?"
        );
        $st->execute([$id]);
        if ($st->fetchColumn() === 'vendu') {
            throw new DomainException('Ce véhicule est déjà vendu.');
        }
    }

    private function assertClientExists(int $id): void
    {
        $st = $this->pdo->prepare('SELECT 1 FROM client WHERE id = ?');
        $st->execute([$id]);
        if (!$st->fetchColumn()) {
            throw new DomainException('Sélectionnez un client valide.');
        }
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

    private function rentalDays(string $start, string $end): int
    {
        return max(1, (int)(new DateTime($start))->diff(new DateTime($end))->days);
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

    private function discount($offerId, float $base, string $service): array
    {
        $id = (int)$offerId;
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
            ? $base * (float)$offer['valeur_remise'] / 100
            : (float)$offer['valeur_remise'];
        return [$id, min($base, $amount)];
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

    private function saleById(int $id): array
    {
        $st = $this->pdo->prepare('SELECT * FROM vente WHERE id = ?');
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new DomainException('Vente introuvable.');
        }
        return $row;
    }

    private function rentalById(int $id): array
    {
        $st = $this->pdo->prepare('SELECT * FROM location WHERE id = ?');
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new DomainException('Location introuvable.');
        }
        return $row;
    }

    private function serviceId(string $service): int
    {
        $st = $this->pdo->prepare('SELECT id_type_service FROM type_service WHERE libelle = ?');
        $st->execute([$service]);
        $id = $st->fetchColumn();
        if ($id === false) {
            throw new RuntimeException('Missing service type in database: ' . $service);
        }
        return (int)$id;
    }

    private function setVehicleStatus(int $vehicleId, string $status): void
    {
        $statusQuery = $this->pdo->prepare('SELECT id_status FROM status WHERE libelle = ?');
        $statusQuery->execute([$status]);
        $statusId = $statusQuery->fetchColumn();
        if ($statusId === false) {
            throw new RuntimeException('Missing vehicle status in database: ' . $status);
        }
        $insert = $this->pdo->prepare(
            'INSERT INTO status_vehicule (id_vehicule, id_status) VALUES (?, ?)'
        );
        $insert->execute([$vehicleId, (int)$statusId]);
    }

    private function recordStatusHistory(
        string $operationType,
        int $operationId,
        ?string $oldStatus,
        string $newStatus,
        int $userId
    ): void {
        $allowed = [
            'vente' => [
                null => ['en_attente'],
                'en_attente' => ['confirmee', 'annulee'],
                'confirmee' => ['annulee'],
            ],
            'location' => [
                null => ['en_attente'],
                'en_attente' => ['confirmee', 'en_cours', 'annulee'],
                'confirmee' => ['en_cours', 'terminee', 'annulee'],
                'en_cours' => ['terminee', 'annulee'],
            ],
        ];
        if (!isset($allowed[$operationType][$oldStatus])
            || !in_array($newStatus, $allowed[$operationType][$oldStatus], true)) {
            throw new DomainException('Transition de statut non autorisée.');
        }

        $insert = $this->pdo->prepare(
            'INSERT INTO operation_status_history
                (operation_type, operation_id, old_status, new_status, id_user)
             VALUES (?, ?, ?, ?, ?)'
        );
        $insert->execute([$operationType, $operationId, $oldStatus, $newStatus, $userId ?: null]);
    }

    private function createMovement(int $vehicleId, string $service): int
    {
        $insert = $this->pdo->prepare(
            'INSERT INTO mouvement_vehicule (id_voiture, id_type_service)
             VALUES (?, (SELECT id_type_service FROM type_service WHERE libelle = ?))'
        );
        $insert->execute([$vehicleId, $service]);
        return (int)$this->pdo->lastInsertId();
    }

    private function restoreVehicleStatus(int $vehicleId): void
    {
        $confirmedSale = $this->pdo->prepare(
            "SELECT 1 FROM vente WHERE id_voiture = ? AND statut = 'confirmee' LIMIT 1"
        );
        $confirmedSale->execute([$vehicleId]);
        if ($confirmedSale->fetchColumn()) {
            $this->setVehicleStatus($vehicleId, 'vendu');
            return;
        }
        $activeRental = $this->pdo->prepare(
            "SELECT date_debut FROM location
             WHERE id_voiture = ? AND statut IN ('confirmee', 'en_cours')
               AND date_fin >= date('now')
             ORDER BY date_debut LIMIT 1"
        );
        $activeRental->execute([$vehicleId]);
        $start = $activeRental->fetchColumn();
        if ($start !== false) {
            $this->setVehicleStatus($vehicleId, $start <= date('Y-m-d') ? 'loue' : 'reserve');
            return;
        }
        $pending = $this->pdo->prepare(
            "SELECT
                (SELECT COUNT(*) FROM vente WHERE id_voiture = ? AND statut = 'en_attente') +
                (SELECT COUNT(*) FROM location WHERE id_voiture = ? AND statut = 'en_attente')"
        );
        $pending->execute([$vehicleId, $vehicleId]);
        if ((int)$pending->fetchColumn() > 0) {
            $this->setVehicleStatus($vehicleId, 'reserve');
            return;
        }
        $this->setVehicleStatus($vehicleId, 'disponible');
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

    private function dateRangeSql(string $column, string $start, string $end): string
    {
        $conditions = [];
        if ($start !== '') {
            $conditions[] = "date({$column}) >= '{$start}'";
        }
        if ($end !== '') {
            $conditions[] = "date({$column}) <= '{$end}'";
        }
        return $conditions ? ' AND ' . implode(' AND ', $conditions) : '';
    }

    private function sumForPeriod(string $sql, string $column, string $start, string $end): float
    {
        $range = $this->dateRangeSql($column, $start, $end);
        return (float)$this->pdo->query($sql . $range)->fetchColumn();
    }
}
