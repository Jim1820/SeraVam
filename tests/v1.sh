#!/bin/bash
# Test de non-régression de l'API v1.
#
# Prérequis : serveur lancé avec le mode développement activé
#   Git Bash / Linux :  API_DEV=1 php -S localhost:8000 -t public public/index.php
#   PowerShell       :  $env:API_DEV="1"; php -S localhost:8000 -t public public/index.php
#
# Utilisation :
#   bash tests/v1.sh ref    -> enregistre les réponses de référence (tests/ref/)
#   bash tests/v1.sh        -> rejoue les appels et compare avec la référence (diff)
#
# Seuls le CODE HTTP et le CORPS sont comparés (les en-têtes de dépréciation changent).

BASE=${BASE:-http://localhost:8000/api/v1}
GEST=2          # id d'un compte "gestionnaire"
VEND=3          # id d'un compte "vendeur"
VEHICULE=${VEHICULE:-3}   # id d'un véhicule DISPONIBLE
CLIENT=${CLIENT:-1}       # id d'un client existant

DIR="$(cd "$(dirname "$0")" && pwd)"
MODE=${1:-compare}
if [ "$MODE" = "ref" ]; then OUT="$DIR/ref"; else OUT="$DIR/out"; fi
rm -rf "$OUT"; mkdir -p "$OUT"

# appel NOM UTILISATEUR METHODE CHEMIN [CORPS JSON]
appel() {
  local nom=$1 user=$2 methode=$3 chemin=$4 corps=$5
  local args=(-s -X "$methode" "$BASE$chemin" -H "X-Dev-User: $user" -w '\n[HTTP %{http_code}]\n')
  [ -n "$corps" ] && args+=(-H "Content-Type: application/json" -d "$corps")
  curl "${args[@]}" \
    | sed -E 's/"date_vente":"[^"]*"/"date_vente":"DATE"/g' \
    > "$OUT/$nom.txt"
}

appel 01_liste              $GEST GET    /ventes
appel 02_une                $GEST GET    /ventes/1
appel 03_introuvable_404    $GEST GET    /ventes/99999
appel 04_route_inconnue_404 $GEST GET    /inconnu
appel 05_validation_400     $VEND POST   /ventes '{}'
appel 06_sans_auth_401      0     GET    /ventes

# Création -> modification -> suppression (la base retrouve son état initial)
curl -s -X POST "$BASE/ventes" -H "X-Dev-User: $VEND" -H "Content-Type: application/json" \
     -d "{\"vehicle_id\":$VEHICULE,\"client_id\":$CLIENT}" -w '\n[HTTP %{http_code}]\n' \
  > "$OUT/.creation.raw"
ID=$(sed -nE 's/.*"id":([0-9]+).*/\1/p' "$OUT/.creation.raw" | head -n 1)
sed -E 's/"id":[0-9]+/"id":ID/; s/"date_vente":"[^"]*"/"date_vente":"DATE"/' "$OUT/.creation.raw" > "$OUT/07_creation_201.txt"
rm -f "$OUT/.creation.raw"

if [ -z "$ID" ]; then
  echo "ECHEC : la création n'a pas renvoyé d'id (véhicule $VEHICULE disponible ? serveur lancé avec API_DEV=1 ?)"
  cat "$OUT/07_creation_201.txt"; exit 1
fi
appel 08_modification_200   $GEST PUT    /ventes/$ID "{\"client_id\":$CLIENT,\"prix_vente\":1234567}"
sed -i -E "s/\"id\":$ID([,}])/\"id\":ID\1/" "$OUT/08_modification_200.txt"
appel 09_suppression_204    $GEST DELETE /ventes/$ID
appel 10_suppression_404    $GEST DELETE /ventes/$ID

if [ "$MODE" = "ref" ]; then
  echo "Références enregistrées dans $OUT"; exit 0
fi

echo "== Comparaison avec tests/ref =="
STATUT=0
for f in "$DIR"/ref/*.txt; do
  n=$(basename "$f")
  if diff -q "$f" "$OUT/$n" >/dev/null; then echo "OK    $n"; else echo "DIFF  $n"; diff "$f" "$OUT/$n" | head -8; STATUT=1; fi
done
exit $STATUT
