<?php

final class VenteModel extends BaseModel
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
        "SELECT v.id, v.id_voiture, v.id_client, v.prix_vente, v.montant_remise, v.statut, v.date_vente,
                c.nom AS client_nom, c.prenom AS client_prenom,
                a.modele, a.matricule, u.prenom AS employe,
                COALESCE((SELECT SUM(p.montant) FROM paiement p
                          WHERE p.id_vente = v.id AND p.statut = 'paye'), 0) AS montant_paye
         FROM vente v
         JOIN client c ON c.id = v.id_client
         JOIN voiture a ON a.id = v.id_voiture
         LEFT JOIN users u ON u.id = v.id_user";

    public function all(array $actor): array
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        return $this->pdo->query(self::SELECT . ' ORDER BY v.id DESC')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(array $actor, int $id): ?array
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        $q = $this->pdo->prepare(self::SELECT . ' WHERE v.id = ?');
        $q->execute([$id]);
        return $q->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function create(array $actor, array $input): int
    {
        $this->authorization->requireRole($actor, 'vendeur');
        $vehicleId = (int)($input['vehicle_id'] ?? 0);
        $clientId  = (int)($input['client_id'] ?? 0);
        $vehicle   = $this->voitures->findAvailable($vehicleId);
        $this->clients->assertExists($clientId);
        $price = (float)$vehicle['prix'];
        [$offerId, $discount] = $this->offres->discount($input['offer_id'] ?? '', $price, 'vente');

        return $this->transaction(function () use ($actor, $vehicleId, $clientId, $price, $offerId, $discount): int {
            $this->voitures->findAvailable($vehicleId); // revérification dans la transaction
            $insert = $this->pdo->prepare(
                "INSERT INTO vente
                    (id_voiture, id_client, id_user, prix_vente, statut, montant_remise, id_offre)
                 VALUES (?, ?, ?, ?, 'en_attente', ?, ?)"
            );
            $insert->execute([$vehicleId, $clientId, (int)$actor['id'], $price, $discount, $offerId]);
            $saleId = (int)$this->pdo->lastInsertId();
            $this->voitures->setStatus($vehicleId, 'reserve');
            $this->history->record('vente', $saleId, null, 'en_attente', (int)$actor['id']);
            $this->audit->record($actor, 'initialisation', 'vente', $saleId, ['vehicule_id' => $vehicleId]);
            return $saleId;
        });
    }

    public function update(array $actor, array $input): void
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        $id       = (int)($input['sale_id'] ?? 0);
        $clientId = (int)($input['client_id'] ?? 0);
        $price    = filter_var($input['prix_vente'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($id < 1 || $clientId < 1 || $price === false || $price < 0) {
            throw new DomainException('Les informations de vente sont invalides.');
        }
        $this->clients->assertExists($clientId);
        $sale = $this->byId($id);
        if ($sale['statut'] === 'annulee') {
            throw new DomainException('Une vente annulée ne peut plus être modifiée.');
        }

        $this->transaction(function () use ($actor, $id, $clientId, $price, $sale): void {
            $saleTotal = max(0, (float)$price - (float)$sale['montant_remise']);
            if ($saleTotal < $this->paiements->paidForSale($id)) {
                throw new DomainException('Le nouveau prix est inférieur aux paiements déjà enregistrés.');
            }
            $this->pdo->prepare('UPDATE vente SET id_client = ?, prix_vente = ? WHERE id = ?')
                ->execute([$clientId, (float)$price, $id]);
            $this->audit->record($actor, 'modification', 'vente', $id, ['prix_vente' => (float)$price]);
        });
    }

    public function act(array $actor, int $id, string $action, string $reason = ''): void
    {
        $this->authorization->requireRole($actor, 'gestionnaire');
        $sale = $this->byId($id);

        $this->transaction(function () use ($actor, $id, $action, $reason, $sale): void {
            if ($action === 'confirmer') {
                if ($sale['statut'] !== 'en_attente') {
                    throw new DomainException('Seule une vente en attente peut être confirmée.');
                }
                $total = max(0, (float)$sale['prix_vente'] - (float)$sale['montant_remise']);
                if ($this->paiements->paidForSale($id) + 0.00001 < $total) {
                    throw new DomainException('Le paiement intégral de la vente est requis avant confirmation.');
                }
                $this->assertVehicleNotSold($sale['id_voiture']);
                $movementId = $this->mouvements->create((int)$sale['id_voiture'], 'vente');
                $this->pdo->prepare("UPDATE vente SET statut = 'confirmee', id_mouvement = ? WHERE id = ?")
                    ->execute([$movementId, $id]);
                $this->voitures->setStatus((int)$sale['id_voiture'], 'vendu');
                $this->history->record('vente', $id, $sale['statut'], 'confirmee', (int)$actor['id']);
            } elseif ($action === 'annuler') {
                if ($sale['statut'] === 'annulee') {
                    throw new DomainException('Cette vente est déjà annulée.');
                }
                $this->paiements->assertNoUnrefunded('vente', $id);
                $this->pdo->prepare(
                    "UPDATE vente SET statut = 'annulee', annulee_le = datetime('now'), motif_annulation = ?
                     WHERE id = ?"
                )->execute([trim($reason) ?: null, $id]);
                $this->voitures->restoreStatus((int)$sale['id_voiture']);
                $this->history->record('vente', $id, $sale['statut'], 'annulee', (int)$actor['id']);
            } else {
                throw new DomainException('Action sur la vente invalide.');
            }
            $this->audit->record($actor, $action, 'vente', $id, ['motif' => trim($reason)]);
        });
    }

    private function byId(int $id): array
    {
        $q = $this->pdo->prepare('SELECT * FROM vente WHERE id = ?');
        $q->execute([$id]);
        $row = $q->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new DomainException('Vente introuvable.');
        }
        return $row;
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

    // À copier depuis BusinessService : private function assertVehicleNotSold($vehicleId): void
}