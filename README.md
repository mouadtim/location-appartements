
# Application Web de Gestion de Location d'Appartements

Application web développée en PHP natif avec une architecture MVC légère, MySQL, HTML5, Bootstrap 5 et CSS3.

## Technologies utilisées

- PHP
- MySQL
- HTML5
- CSS3
- Bootstrap 5
- JavaScript
- Git et GitHub

## Installation locale (XAMPP)

### 1. Cloner le dépôt

```bash
git clone <URL_DU_DEPOT>
cd location-appartements
git checkout develop
```

Remplacez `<URL_DU_DEPOT>` par l'URL HTTPS de votre dépôt GitHub.

Adaptez le nom du dossier dans la commande `cd` si votre dépôt porte un autre nom.

### 2. Démarrer les services

Ouvrir XAMPP et démarrer :

- Apache
- MySQL

### 3. Créer la base de données

Ouvrir phpMyAdmin :

http://localhost/phpmyadmin

Importer le fichier :

`database/schema.sql`

### 4. Configurer la connexion

Copier :

`app/config/database.example.php`

Vers :

`app/config/database.php`

Adapter les identifiants MySQL si nécessaire.

### 5. Lancer l'application

Ouvrir dans le navigateur :

`http://localhost/location-appartements/public/index.php`

Adapter le chemin selon le nom réel du dossier du projet.

## Comptes de démonstration

Mot de passe commun : `password`

| Rôle | Adresse e-mail |
|---|---|
| Administrateur | admin@location.ma |
| Propriétaire | owner@location.ma |
| Client | client@location.ma |

## Architecture du projet

```text
app/
  config/
  helpers/
  models/
  controllers/
  views/
    layouts/
    auth/
    client/
    owner/
    admin/

public/
  assets/
    css/
    js/
    images/
  uploads/
    apartments/

database/
docs/
```

## Workflow Git

Ne jamais pousser directement sur `main` ou `develop`.

Chaque membre travaille sur une branche dédiée :

- `feature/auth` — Authentification et administration
- `feature/frontend` — Interface et recherche
- `feature/apartments` — Gestion des appartements
- `feature/reservations` — Réservations et messagerie

Une Pull Request doit être ouverte vers `develop` après avoir testé la fonctionnalité.
