#!/bin/bash
# Tests de l'API v2 (assertions). Serveur lancé avec API_DEV=1 (voir tests/v1.sh).
#   bash tests/v2.sh
BASE=${BASE:-http://localhost:8000}
V2=$BASE/api/v2
GEST=2; VEND=3
VEHICULE=${VEHICULE:-3}; CLIENT=${CLIENT:-1}
OK=0; KO=0

# verifier "nom" "motif attendu dans la réponse (regex)" curl-args...
verifier() {
  local nom=$1 motif=$2; shift 2
  local rep; rep=$(curl -s -i "$@" | tr -d '\r' | tr '\n' ' ')   # une seule ligne : statut + en-têtes + corps
  if echo "$rep" | grep -Eq "$motif"; then echo "OK    $nom"; OK=$((OK+1))
  else echo "KO    $nom   (attendu : $motif)"; echo "$rep" | cut -c1-400 | sed 's/^/        /'; KO=$((KO+1)); fi
}
absent() {  # absent "nom" "motif interdit" curl-args...
  local nom=$1 motif=$2; shift 2
  if curl -s -i "$@" | tr -d '\r' | grep -Eiq "$motif"; then echo "KO    $nom   (présent : $motif)"; KO=$((KO+1)); else echo "OK    $nom"; OK=$((OK+1)); fi
}
G=(-H "X-Dev-User: $GEST")
V=(-H "X-Dev-User: $VEND")
J=(-H "Content-Type: application/json")

verifier "1 enveloppe data + meta"        '"data":\[.*"meta":\{"page":1,"limite":10,"total":[0-9]+\}' "${G[@]}" $V2/ventes
verifier "2 champ date_creation"          '"date_creation":"' "${G[@]}" $V2/ventes/1
absent   "2 ancien champ date_vente absent" '"date_vente"' "${G[@]}" $V2/ventes/1
verifier "3 montant en objet"             '"prix_vente":\{"valeur":[0-9.]+,"devise":"MGA"\}' "${G[@]}" $V2/ventes/1
verifier "4 pagination limite=1"          '"limite":1,"total":[0-9]+' "${G[@]}" "$V2/ventes?page=1&limite=1"
verifier "4 page 2"                       '"page":2' "${G[@]}" "$V2/ventes?page=2&limite=1"
verifier "5 filtre statut=confirmee"      '"statut":"confirmee"' "${G[@]}" "$V2/ventes?statut=confirmee"
absent   "5 filtre : aucun autre statut"  '"statut":"(en_attente|annulee)"' "${G[@]}" "$V2/ventes?statut=confirmee"
verifier "5 statut invalide -> 400"       'HTTP/1.1 400.*"code":"VALIDATION".*"champs":\{"statut"' "${G[@]}" "$V2/ventes?statut=bidon"
verifier "6 404 format v2"                'HTTP/1.1 404.*"erreur":\{"code":"NON_TROUVE","message":"[^"]+"\}' "${G[@]}" $V2/ventes/99999
verifier "6 route inconnue v2 -> 404"     'HTTP/1.1 404.*"code":"NON_TROUVE"' $V2/inconnu
verifier "6 401 sans authentification"    'HTTP/1.1 401.*"code":"NON_AUTHENTIFIE"' $V2/ventes
verifier "6 403 mauvais rôle"             'HTTP/1.1 403.*"code":"INTERDIT"' "${V[@]}" $V2/ventes
verifier "6 validation champ par champ"   'HTTP/1.1 400.*"code":"VALIDATION".*"champs":\{"client_id":"[^"]+","vehicle_id":"[^"]+"\}' -X POST "${V[@]}" "${J[@]}" -d '{}' $V2/ventes
verifier "6 règle métier -> REGLE_METIER" 'HTTP/1.1 400.*"code":"REGLE_METIER"' -X POST "${V[@]}" "${J[@]}" -d '{"vehicle_id":99999,"client_id":1}' $V2/ventes

# Cycle création -> modification -> suppression
CREATION=$(curl -s -i -X POST "${V[@]}" "${J[@]}" -d "{\"vehicle_id\":$VEHICULE,\"client_id\":$CLIENT}" $V2/ventes | tr -d '\r')
ID=$(echo "$CREATION" | sed -nE 's/.*"data":\{"id":([0-9]+).*/\1/p' | head -n 1)
if echo "$CREATION" | grep -q "HTTP/1.1 201" && echo "$CREATION" | grep -q "Location: /api/v2/ventes/$ID"; then echo "OK    POST -> 201 + Location v2"; OK=$((OK+1)); else echo "KO    POST -> 201 + Location v2"; echo "$CREATION" | head; KO=$((KO+1)); fi
verifier "PUT -> 200"                      'HTTP/1.1 200.*"valeur":1234567' -X PUT "${G[@]}" "${J[@]}" -d "{\"client_id\":$CLIENT,\"prix_vente\":1234567}" $V2/ventes/$ID
verifier "PUT champs invalides -> 400"     'HTTP/1.1 400.*"champs":\{"prix_vente"' -X PUT "${G[@]}" "${J[@]}" -d "{\"client_id\":$CLIENT,\"prix_vente\":-5}" $V2/ventes/$ID
verifier "DELETE -> 204"                   'HTTP/1.1 204' -X DELETE "${G[@]}" $V2/ventes/$ID
verifier "DELETE à nouveau -> 404"         'HTTP/1.1 404' -X DELETE "${G[@]}" $V2/ventes/$ID

# Dépréciation : v1 uniquement
verifier "dépréciation présente sur v1"    'Deprecation: ' "${G[@]}" $BASE/api/v1/ventes
verifier "Sunset présent sur v1"           'Sunset: ' "${G[@]}" $BASE/api/v1/ventes
verifier "Link successor-version sur v1"   'Link: </api/v2>; rel="successor-version"' "${G[@]}" $BASE/api/v1/ventes
verifier "dépréciation aussi sur une erreur v1 (404)" 'HTTP/1.1 404.*Deprecation: ' "${G[@]}" $BASE/api/v1/ventes/99999
verifier "version inconnue v9 -> 404 JSON" 'HTTP/1.1 404.*"erreur":"Route introuvable."' "${G[@]}" $BASE/api/v9/ventes
absent   "AUCUN en-tête de dépréciation sur v9" '^(Deprecation|Sunset|Link):' "${G[@]}" $BASE/api/v9/ventes
absent   "AUCUN en-tête de dépréciation sur v2" '^(Deprecation|Sunset):' "${G[@]}" $V2/ventes

echo; echo "Résultat : $OK OK, $KO KO"; [ $KO -eq 0 ]
