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
}