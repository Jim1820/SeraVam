@echo off
rem ============================================================
rem  Tests de l'API v2 (assertions) - version Windows de tests/v2.sh
rem  Serveur lance avec API_DEV=1 (voir tests/v1).
rem    tests\v2.bat
rem  Prerequis : curl.exe (inclus dans Windows 10/11) et findstr.
rem  Hypothese : les reponses JSON sont compactes (une seule ligne).
rem ============================================================
setlocal EnableExtensions EnableDelayedExpansion
chcp 65001 >nul

if not defined BASE set "BASE=http://localhost:8000"
set "V2=%BASE%/api/v2"
set "GEST=2"
set "VEND=3"
if not defined VEHICULE set "VEHICULE=3"
if not defined CLIENT set "CLIENT=1"
set "OK=0"
set "KO=0"

set "AUTH_G=-H X-Dev-User:%GEST%"
set "AUTH_V=-H X-Dev-User:%VEND%"
set "JSON=-H Content-Type:application/json"

rem Dossier temporaire (chemins relatifs, sans espaces)
set "TMPD=.v2tmp"
if not exist "%TMPD%" mkdir "%TMPD%"
set "HDR=%TMPD%\h.txt"
set "BODY=%TMPD%\b.txt"

rem Corps JSON des requetes
>"%TMPD%\vide.json"     echo {}
>"%TMPD%\metier.json"   echo {"vehicle_id":99999,"client_id":1}
>"%TMPD%\creation.json" echo {"vehicle_id":%VEHICULE%,"client_id":%CLIENT%}
>"%TMPD%\put_ok.json"   echo {"client_id":%CLIENT%,"prix_vente":1234567}
>"%TMPD%\put_ko.json"   echo {"client_id":%CLIENT%,"prix_vente":-5}

rem NB : dans les motifs, le caractere ` (accent grave) represente un guillemet ".
rem      Les motifs sont des expressions regulieres findstr (pas de + ni de |).

call :verifier "1 enveloppe data + meta"  200 "`data`:\[.*`meta`:{`page`:1,`limite`:10,`total`:[0-9][0-9]*}" "%V2%/ventes" "%AUTH_G%"
call :verifier "2 champ date_creation"    200 "`date_creation`:`" "%V2%/ventes/1" "%AUTH_G%"
call :absent   "2 ancien champ date_vente absent" "`date_vente`" "" "" "%V2%/ventes/1" "%AUTH_G%"
call :verifier "3 montant en objet"       200 "`prix_vente`:{`valeur`:[0-9.][0-9.]*,`devise`:`MGA`}" "%V2%/ventes/1" "%AUTH_G%"
call :verifier "4 pagination limite=1"    200 "`limite`:1,`total`:[0-9][0-9]*" "%V2%/ventes?page=1&limite=1" "%AUTH_G%"
call :verifier "4 page 2"                 200 "`page`:2" "%V2%/ventes?page=2&limite=1" "%AUTH_G%"
call :verifier "5 filtre statut=confirmee" 200 "`statut`:`confirmee`" "%V2%/ventes?statut=confirmee" "%AUTH_G%"
call :absent   "5 filtre : aucun autre statut" "`statut`:`en_attente`" "`statut`:`annulee`" "" "%V2%/ventes?statut=confirmee" "%AUTH_G%"
call :verifier "5 statut invalide -> 400" 400 "`code`:`VALIDATION`.*`champs`:{`statut`" "%V2%/ventes?statut=bidon" "%AUTH_G%"
call :verifier "6 404 format v2"           404 "`erreur`:{`code`:`NON_TROUVE`,`message`:`.*`}" "%V2%/ventes/99999" "%AUTH_G%"
call :verifier "6 route inconnue v2 -> 404" 404 "`code`:`NON_TROUVE`" "%V2%/inconnu" ""
call :verifier "6 401 sans authentification" 401 "`code`:`NON_AUTHENTIFIE`" "%V2%/ventes" ""
call :verifier "6 403 mauvais role"        403 "`code`:`INTERDIT`" "%V2%/ventes" "%AUTH_V%"
call :verifier "6 validation champ par champ" 400 "`code`:`VALIDATION`.*`champs`:{`client_id`:`.*`,`vehicle_id`:`.*`}" "%V2%/ventes" "-X POST %AUTH_V% %JSON% -d @%TMPD%\vide.json"
call :verifier "6 regle metier -> REGLE_METIER" 400 "`code`:`REGLE_METIER`" "%V2%/ventes" "-X POST %AUTH_V% %JSON% -d @%TMPD%\metier.json"

rem ---- Cycle creation -> modification -> suppression ----
set "URL=%V2%/ventes"
set "ARGS=-X POST %AUTH_V% %JSON% -d @%TMPD%\creation.json"
call :req
set "ID="
for /f "usebackq tokens=3 delims=:," %%a in ("%BODY%") do if not defined ID set "ID=%%a"
call :check "POST -> 201 + Location v2" 201 "Location: /api/v2/ventes/!ID!" H

call :verifier "PUT -> 200"              200 "`valeur`:1234567" "%V2%/ventes/!ID!" "-X PUT %AUTH_G% %JSON% -d @%TMPD%\put_ok.json"
call :verifier "PUT champs invalides -> 400" 400 "`champs`:{`prix_vente`" "%V2%/ventes/!ID!" "-X PUT %AUTH_G% %JSON% -d @%TMPD%\put_ko.json"
call :verifier "DELETE -> 204"           204 "" "%V2%/ventes/!ID!" "-X DELETE %AUTH_G%"
call :verifier "DELETE a nouveau -> 404" 404 "" "%V2%/ventes/!ID!" "-X DELETE %AUTH_G%"

rem ---- Deprecation : v1 uniquement ----
call :verifier "deprecation presente sur v1" - "Deprecation: " "%BASE%/api/v1/ventes" "%AUTH_G%" H
call :verifier "Sunset present sur v1"       - "Sunset: "      "%BASE%/api/v1/ventes" "%AUTH_G%" H
call :verifier "Link successor-version sur v1" - "Link: </api/v2>; rel=`successor-version`" "%BASE%/api/v1/ventes" "%AUTH_G%" H
call :verifier "deprecation aussi sur une erreur v1 (404)" 404 "Deprecation: " "%BASE%/api/v1/ventes/99999" "%AUTH_G%" H
call :verifier "version inconnue v9 -> 404 JSON" 404 "`erreur`:`Route introuvable.`" "%BASE%/api/v9/ventes" "%AUTH_G%"
call :absent   "AUCUN en-tete de deprecation sur v9" "^Deprecation:" "^Sunset:" "^Link:" "%BASE%/api/v9/ventes" "%AUTH_G%" H
call :absent   "AUCUN en-tete de deprecation sur v2" "^Deprecation:" "^Sunset:" "" "%V2%/ventes" "%AUTH_G%" H

echo.
echo Resultat : %OK% OK, %KO% KO
rmdir /s /q "%TMPD%" 2>nul
if %KO% neq 0 exit /b 1
exit /b 0


rem ============================================================
rem  Fonctions
rem ============================================================

:req
rem Execute la requete (URL, ARGS) ; statut HTTP dans STATUS, en-tetes dans HDR, corps dans BODY
set "STATUS=000"
for /f %%s in ('curl -s -D "%HDR%" -o "%BODY%" -w "%%{http_code}" %ARGS% "%URL%" 2^>nul') do set "STATUS=%%s"
exit /b

:verifier
rem :verifier "nom" statut_attendu|- "motif" "url" "args curl" [H]
set "URL=%~4"
set "ARGS=%~5"
call :req
call :check "%~1" "%~2" "%~3" "%~6"
exit /b

:check
rem :check "nom" statut_attendu|- "motif" [H]   (verifie la derniere reponse)
set "NOM=%~1"
set "EXP=%~2"
set "PAT=%~3"
set "SRC=%~4"
set "FLAG=1"
if not "!EXP!"=="-" if not "!STATUS!"=="!EXP!" set "FLAG=0"
if defined PAT (
  set "P=!PAT:`=\"!"
  if "!SRC!"=="H" (
    findstr /I /R /C:"!P!" "%HDR%" >nul || set "FLAG=0"
  ) else (
    findstr /R /C:"!P!" "%BODY%" >nul || set "FLAG=0"
  )
)
if "!FLAG!"=="1" (
  echo OK    !NOM!
  set /a OK+=1
) else (
  echo KO    !NOM!   [attendu : statut !EXP!, motif !PAT!]
  echo         statut recu : !STATUS!
  type "%BODY%"
  echo.
  set /a KO+=1
)
exit /b

:absent
rem :absent "nom" "motif1" "motif2|vide" "motif3|vide" "url" "args curl" [H]
set "URL=%~5"
set "ARGS=%~6"
call :req
set "NOM=%~1"
set "P1=%~2"
set "P2=%~3"
set "P3=%~4"
if not defined P2 set "P2=!P1!"
if not defined P3 set "P3=!P1!"
set "SRC=%~7"
set "P1=!P1:`=\"!"
set "P2=!P2:`=\"!"
set "P3=!P3:`=\"!"
if "!SRC!"=="H" (set "F=%HDR%") else (set "F=%BODY%")
findstr /I /R /C:"!P1!" /C:"!P2!" /C:"!P3!" "!F!" >nul
if errorlevel 1 (
  echo OK    !NOM!
  set /a OK+=1
) else (
  echo KO    !NOM!   [present]
  set /a KO+=1
)
exit /b