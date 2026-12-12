@echo off
setlocal
cd /d "%~dp0"
if errorlevel 1 goto failed_directory

echo WARNING: this will erase the current application database.
choice /C ON /N /M "Continue? O=Oui, N=Non "
if errorlevel 2 goto cancelled

where php >nul 2>nul
if errorlevel 1 goto missing_php
where sqlite3 >nul 2>nul
if errorlevel 1 goto missing_sqlite

if not exist ".\database\app.sqlite" goto create_database

set "BACKUP=.\database\app.sqlite.bak"
set "SUFFIX=0"
:choose_backup_name
if exist "%BACKUP%" goto next_backup_name
goto save_backup

:next_backup_name
set /a SUFFIX+=1
set "BACKUP=.\database\app.sqlite.bak.%SUFFIX%"
goto choose_backup_name

:save_backup
copy /Y ".\database\app.sqlite" "%BACKUP%" >nul
if errorlevel 1 goto failed_backup
echo Existing database backed up to "%BACKUP%".
del /Q ".\database\app.sqlite"
if exist ".\database\app.sqlite" goto failed_delete

:create_database
php ".\database\migrate.php"
if errorlevel 1 goto failed_migration

sqlite3 -bail ".\database\app.sqlite" ".read .\database\seed.sql"
if errorlevel 1 goto failed_seed

echo.
echo Database reset completed successfully.
echo Schema created and seed data loaded.
pause
exit /b 0

:cancelled
echo Operation cancelled. No database changes were made.
exit /b 0

:failed_directory
echo ERROR: could not open the project directory.
goto failure

:missing_php
echo ERROR: PHP was not found on PATH. Install PHP or add it to PATH.
goto failure

:missing_sqlite
echo ERROR: sqlite3 was not found on PATH. Install SQLite or add it to PATH.
goto failure

:failed_backup
echo ERROR: could not back up the existing database. It was not deleted.
goto failure

:failed_delete
echo ERROR: could not remove the existing database. Close the application and try again.
goto failure

:failed_migration
echo ERROR: migration failed. Seed data was not loaded.
goto failure

:failed_seed
echo ERROR: seed.sql failed. Check the SQLite error above.
goto failure

:failure
echo.
pause
exit /b 1
