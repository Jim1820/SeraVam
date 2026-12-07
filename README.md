# Mini squelette FlightPHP MVC – Validation AJAX (PHP 7 + Bootstrap)

## Objectif
- Formulaire d’inscription avec **validation AJAX** (endpoint JSON) + **soumission finale** (POST classique).
- **Une seule source de vérité** des règles de validation côté serveur (`app/services/Validator.php`).

## Prérequis
- PHP 7.4+ avec PDO SQLite activé
- Apache (XAMPP/WAMP/MAMP)
- FlightPHP installé (recommandé via Composer)

## Installation des dépendances Flight
1) Ouvrir un terminal dans le dossier du projet
2) Installer les dépendances :
```bash
composer install
```
> Cette étape est nécessaire : elle crée `vendor/autoload.php`, utilisé au démarrage.

## Configuration DB
La base SQLite est `app/database/app.sqlite` et son schéma se trouve dans `app/database/schema.sql`.
La connexion PDO est disponible dans les routes avec `Flight::get('db')`.


## Lancement 
`php -S localhost:8000 -t public`

## Routes
- GET  /                           -> affiche « Hello »
- GET  /register                 -> page formulaire
- POST /register                 -> inscription (revalide + insert)
- POST /api/validate/register     -> validation AJAX (JSON)

## Notes pédagogiques
- AJAX améliore l’UX.
- La sécurité reste côté serveur : `POST /register` **revalide toujours**.
