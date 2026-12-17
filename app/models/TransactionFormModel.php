<?php
/** Remplace BusinessService::transactionFormOptions() : données des formulaires vente / location. */
final class TransactionFormModel extends BaseModel
{
    public function options(array $actor): array
    {
        $this->authorization->requireRole($actor, 'vendeur');
        return [
            'vehicles' => (new VoitureModel($this->pdo))->bookable($actor),
            'clients'  => (new ClientModel($this->pdo))->forSelect($actor, 'vendeur'),
            'tariffs'  => (new TarifModel($this->pdo))->activeRental($actor),
            'offers'   => (new OffreModel($this->pdo))->activeForForms($actor),
        ];
    }
}
