@echo off
rem ============================================================================
rem  Test de non-regression de l'API v1 (version Windows de tests/v1.sh)
rem
rem  Prerequis : serveur lance avec le mode developpement (PowerShell) :
rem      $env:API_DEV="1"; php -S localhost:8000 -t public public/index.php
rem
rem  Utilisation (depuis la racine du projet) :
rem      tests\v1.bat ref     : enregistre les reponses de reference (tests\ref)
rem      tests\v1.bat         : rejoue les appels et compare avec la reference
rem
rem  Variables facultatives : BASE, VEHICULE (vehicule DISPONIBLE), CLIENT
rem  Seuls le code HTTP et le corps sont compares.
rem ============================================================================
setlocal

if not defined BASE set "BASE=http://localhost:8000/api/v1"
if not defined VEHICULE set "VEHICULE=3"
if not defined CLIENT set "CLIENT=1"
set "GEST=2"
set "VEND=3"
set "BODY="
set "MASQUE="

set "DIR=%~dp0"
set "OUTILS=%DIR%v1-outils.ps1"
rem PowerShell : on ajoute son dossier habituel au PATH (il peut manquer), sinon on tente pwsh
set "PATH=%PATH%;%SystemRoot%\System32\WindowsPowerShell\v1.0"
set "PSCMD=powershell"
where powershell >nul 2>&1
if errorlevel 1 set "PSCMD=pwsh"
where %PSCMD% >nul 2>&1
if errorlevel 1 (
    echo ERREUR : PowerShell est introuvable ^(ni powershell ni pwsh dans le PATH^).
    exit /b 1
)
set "PS=%PSCMD% -NoProfile -ExecutionPolicy Bypass -File"
if not exist "%OUTILS%" goto :ps1_manquant

where curl.exe >nul 2>&1
if errorlevel 1 (
    echo ERREUR : curl.exe est introuvable ^(Windows 10 ou plus recent requis^).
    exit /b 1
)

set "OUT=%DIR%out"
if /i "%~1"=="ref" set "OUT=%DIR%ref"
if exist "%OUT%" rmdir /s /q "%OUT%"
mkdir "%OUT%"

call :appel 01_liste              %GEST% GET    /ventes
call :appel 02_une                %GEST% GET    /ventes/1
call :appel 03_introuvable_404    %GEST% GET    /ventes/99999
call :appel 04_route_inconnue_404 %GEST% GET    /inconnu
set "BODY={}"
call :appel 05_validation_400     %VEND% POST   /ventes
call :appel 06_sans_auth_401      0      GET    /ventes

rem --- Creation, modification puis suppression (la base retrouve son etat initial)
set "BODY={"vehicle_id":%VEHICULE%,"client_id":%CLIENT%}"
set "JSON=%BODY:"=\"%"
set "BODY="
curl.exe -s -X POST "%BASE%/ventes" -H "X-Dev-User: %VEND%" -H "Content-Type: application/json" -d "%JSON%" -w "\n[HTTP %%{http_code}]\n" > "%OUT%\creation.raw"

set "ID="
for /f %%i in ('%PS% "%OUTILS%" extraireId "%OUT%\creation.raw"') do set "ID=%%i"
if not defined ID goto :id_invalide
echo %ID%| findstr /r "^[0-9][0-9]*$" >nul
if errorlevel 1 goto :id_invalide
%PS% "%OUTILS%" normaliser "%OUT%\creation.raw" "%OUT%\07_creation_201.txt" %ID%
del "%OUT%\creation.raw"

set "BODY={"client_id":%CLIENT%,"prix_vente":1234567}"
set "MASQUE=%ID%"
call :appel 08_modification_200   %GEST% PUT    /ventes/%ID%
call :appel 09_suppression_204    %GEST% DELETE /ventes/%ID%
call :appel 10_suppression_404    %GEST% DELETE /ventes/%ID%

if /i "%~1"=="ref" goto :fin_ref

echo == Comparaison avec tests\ref ==
%PS% "%OUTILS%" comparer "%DIR%ref" "%OUT%"
exit /b %ERRORLEVEL%

:fin_ref
echo References enregistrees dans %OUT%
exit /b 0

:ps1_manquant
echo ERREUR : v1-outils.ps1 est introuvable. Il doit se trouver dans le meme dossier que v1.bat :
echo   %OUTILS%
exit /b 1

:id_invalide
echo ECHEC : la creation n'a pas renvoye d'id valide. Verifiez que le serveur est lance avec API_DEV=1
echo et que le vehicule %VEHICULE% est disponible. Reponse recue :
type "%OUT%\creation.raw"
exit /b 1


rem ----------------------------------------------------------------------------
rem  :appel NOM UTILISATEUR VERBE CHEMIN   (corps JSON eventuel dans la variable BODY,
rem                                         id a masquer eventuel dans MASQUE)
rem ----------------------------------------------------------------------------
:appel
set "F=%OUT%\%~1.txt"
if defined BODY goto :avec_corps
curl.exe -s -X %~3 "%BASE%%~4" -H "X-Dev-User: %~2" -w "\n[HTTP %%{http_code}]\n" > "%F%"
goto :apres_curl
:avec_corps
set "JSON=%BODY:"=\"%"
curl.exe -s -X %~3 "%BASE%%~4" -H "X-Dev-User: %~2" -H "Content-Type: application/json" -d "%JSON%" -w "\n[HTTP %%{http_code}]\n" > "%F%"
:apres_curl
set "BODY="
%PS% "%OUTILS%" normaliser "%F%" "%F%" %MASQUE%
set "MASQUE="
goto :eof