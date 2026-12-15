# SeraVam — vente et location de véhicules

Application PHP/Flight avec SQLite. Elle comprend un catalogue public et des espaces protégés par rôle.

## Prérequis et installation

- PHP 8.0+ avec les extensions PDO, PDO SQLite et mbstring
- Composer

Depuis le dossier `SeraVam` :

```bash
composer install
php database/migrate.php
```

La migration applique `database/schema.sql` et ajoute les nouvelles colonnes aux bases existantes sans supprimer leurs données. Elle peut être relancée.

Pour remplir la base avec les comptes et données de démonstration, exécuter ensuite :

```bash
sqlite3 database/app.sqlite ".read database/seed.sql"
```

Mot de passe des comptes de démonstration : `Admin1234!`

- Admin : `admin@example.com`
- Gestionnaire : `gestionnaire@example.com`
- Vendeur : `vendeur@example.com`

La base SQLite est `database/app.sqlite`. PDO active les clés étrangères et est accessible via `Flight::db()`.

Sous Windows, `reinitialise.bat` sauvegarde la base existante, la recrée, puis charge les données de démonstration. Il demande confirmation et nécessite `php` et `sqlite3` dans le `PATH`.

## Lancement local

```bash
php -S localhost:8000 -t public public/index.php
```

Ouvrir ensuite `http://localhost:8000/`. Le serveur PHP intégré est destiné au développement local.

## Rôles et autorisations

- **Visiteur** : parcourt le catalogue, recherche et filtre les véhicules disponibles.
- **Vendeur** : saisit les clients et initialise les ventes et locations.
- **Gestionnaire** : gère le parc, valide/modifie/annule les opérations, les paiements, les tarifs/offres, les rapports et l’historique.
- **Admin** : active/désactive les comptes, attribue leurs rôles, consulte le tableau de bord global et l’historique. L’inscription se fait publiquement; un nouveau compte reste inactif jusqu’à son activation par un administrateur.

Les contrôles sont effectués dans les routes/contrôleurs **et dans les services**. La navigation masquée dans une vue n’est qu’une aide d’interface, pas une mesure de sécurité. Les rôles disponibles sont fixes (`admin`, `gestionnaire`, `vendeur`) ; seul un administrateur peut attribuer ces rôles ou désactiver un compte.

Les annulations sont conservées dans l’historique. Un véhicule ayant des opérations ou mouvements antérieurs est archivé plutôt que supprimé. Les paiements sont saisis manuellement : aucun numéro de carte ni donnée bancaire sensible n’est conservé. Un paiement reçu doit être remboursé avant l’annulation de son opération.

## Principales routes

| Méthode | Route | Accès |
|---|---|---|
| GET | `/` | Public — catalogue |
| GET | `/vehicles/detail?id=…` | Public — détail d’un véhicule |
| GET / POST | `/login` | Authentification |
| GET / POST | `/register` | Inscription publique — compte créé inactif |
| POST | `/register/validate` | Validation du formulaire d’inscription |
| POST | `/logout` | Authentifié |
| GET | `/employee` | Vendeur — clients et initialisation |
| POST | `/employee/clients`, `/employee/sales`, `/employee/rentals` | Vendeur |
| GET | `/manager` | Gestionnaire — tableau de bord |
| GET | `/manager/vehicles`, `/manager/sales`, `/manager/rentals` | Gestionnaire |
| GET | `/manager/payments`, `/manager/pricing`, `/manager/reports`, `/manager/history` | Gestionnaire |
| GET | `/admin`, `/admin/users`, `/admin/history` | Admin |

Toutes les modifications utilisent des requêtes POST protégées par jeton CSRF.



Je veut ajouter dans les dashboard  ces elements suivant: 
Commandes du jour , Chiffre d'affaires , Commandes en attente , Choix de la période , Graphique d'évolution adapté à la donnée, Totaux identiques à ceux des listes. 

Tu peut toujours te referer au templete tsara-motors.html pour les modifications et ajout de nouvelle fonctionnaliter dans les pages. 