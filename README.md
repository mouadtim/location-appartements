# ImmoLoc — Application Web de Gestion de Location d'Appartements

Application web de gestion de location d'appartements développée en PHP natif avec une architecture MVC légère, MySQL, HTML5, Bootstrap 5, CSS3 et JavaScript.

Ce dépôt contient le socle technique commun ainsi que les modules développés par les membres de l'équipe.

---

## 1. Technologies utilisées

- **Backend :** PHP natif (PDO)
- **Base de données :** MySQL
- **Frontend :** HTML5, CSS3, Bootstrap 5.3.3, JavaScript
- **Icônes :** Bootstrap Icons
- **Environnement local :** XAMPP
- **Gestion de versions :** Git et GitHub
- **Gestion des tâches :** Trello
- **Email :** PHPMailer via SMTP Gmail

## 2. Installation locale

### 2.1. Cloner le dépôt

```bash
cd C:\xampp\htdocs
git clone https://github.com/mouadtim/location-appartements.git
cd location-appartements
git switch develop
git pull origin develop
```

### 2.2. Démarrer XAMPP

Démarrer les services suivants :

- Apache
- MySQL

### 2.3. Créer la base de données

Ouvrir phpMyAdmin :

http://localhost/phpmyadmin

Importer le fichier :

`database/schema.sql`

**Attention :** le script de schéma est prévu pour une installation initiale
sur une base vierge et insère des comptes de démonstration. Ne pas le réimporter
sur une base contenant des données.

### 2.4. Configurer la connexion MySQL

Copier :

`app/config/database.example.php`

Vers :

`app/config/database.php`

Configurer les identifiants locaux si nécessaire.

Paramètres par défaut du projet :

- Hôte : `localhost`
- Base de données : `location_appartements`
- Utilisateur : `root`
- Mot de passe : vide par défaut sous XAMPP
- Encodage : `utf8mb4`

Le fichier `database.php` est ignoré par Git. Chaque membre doit donc créer et configurer son propre fichier local.

### 2.5. Lancer l'application

Ouvrir :

http://localhost/location-appartements/public/

Adapter le chemin si le dossier du projet porte un autre nom.

### 2.6. Installer PHPMailer et configurer les emails

Depuis la racine du projet, installer les dépendances PHP :

```bash
composer install --no-dev --optimize-autoloader
```

Copier `app/config/mail.example.php` vers `app/config/mail.php`, puis définir
les variables d'environnement suivantes sur le serveur PHP :

| Variable | Valeur |
|---|---|
| `SMTP_USERNAME` | Adresse Gmail utilisée comme expéditeur |
| `SMTP_PASSWORD` | Mot de passe d'application Google (pas le mot de passe du compte) |
| `SMTP_FROM_EMAIL` | Même adresse Gmail que `SMTP_USERNAME` |
| `APP_URL` | URL absolue du dossier `public`, sans `/` final (HTTPS en production) |

Le serveur SMTP est `smtp.gmail.com`, port `587`, avec STARTTLS. Il faut activer
la validation en deux étapes du compte Google et générer un mot de passe
d'application. Ne jamais enregistrer ce secret dans Git. Le fichier local
`app/config/mail.php` est ignoré par Git.

Les emails sont envoyés en HTML responsive, avec un bouton d'action mis en forme
et une version texte pour les clients mail qui n'affichent pas le HTML. Ils
contiennent aussi un pixel de suivi qui marque la notification comme lue lorsque
le client de messagerie charge l'image. Le blocage des images ou les proxys de
confidentialité peuvent empêcher ou anticiper ce signal ; l'état de lecture dans
l'application demeure disponible séparément.

### 2.7. Paiements Stripe

Installer les dépendances Composer puis exécuter une fois la migration
`database/migrations/2026_12_10_stripe_payments.sql` sur une base déjà installée.
Pour une base vierge, `database/schema.sql` contient déjà la table des paiements.

Le compte marchand Stripe doit être établi dans un [pays pris en charge par
Stripe](https://stripe.com/global). Le Maroc n'apparaît pas dans la liste actuelle
des pays où une entreprise peut ouvrir un compte marchand Stripe standard.
Les prix de l'application sont en MAD, tandis que le PaymentIntent est créé en USD
ou EUR. Copier `app/config/stripe.example.php` vers `app/config/stripe.php` et
configurer les champs locaux suivants :

| Champ | Valeur |
|---|---|
| `secret_key` | Clé secrète de test ou de production du compte Stripe |
| `publishable_key` | Clé publique du même mode Stripe |
| `webhook_secret` | Secret `whsec_...` fourni par Stripe CLI ou le Dashboard |
| `currency` | `usd` ou `eur` |
| `mad_to_currency_rate` | Taux explicite : unités de la devise facturée pour 1 MAD |

Stripe utilise `APP_URL` comme base de l'URL de retour après paiement, par exemple
`https://exemple.com/location-appartements/public`. En local, `localhost` est
détecté automatiquement ; une URL publique en HTTP est refusée.

`app/config/stripe.php` est ignoré par Git : ne pas le forcer dans un commit.
Stripe convertit le règlement d'un paiement, mais ne calcule pas le montant dû à
partir du prix affiché en MAD. Le taux de facturation doit donc être défini
explicitement et réellement convenu.

Par exemple, un taux de `0.025` signifie qu'un prix de 100 MAD est facturé
2,50 USD/EUR selon la devise configurée. Définir un taux réellement convenu et
le mettre à jour avec prudence : un PaymentIntent créé conserve son montant.
Ne jamais inclure les clés dans un fichier versionné ni forcer `stripe.php` dans
un commit.

Pour le développement local, démarrer Stripe CLI et transférer les événements
vers `http://localhost/location-appartements/public/webhook.php`.
Copier le secret de signature affiché par la CLI dans le champ `webhook_secret`.
En production, enregistrer cette même URL comme endpoint webhook et
écouter l'événement `payment_intent.succeeded`.

Le client ne peut créer un PaymentIntent qu'après la confirmation du propriétaire.
Le serveur calcule le prix et la conversion depuis la réservation en base; le
webhook vérifie la signature et le montant avant de marquer le paiement confirmé.
Les emails de reçu au client et au propriétaire sont envoyés par PHPMailer.

## 3. Comptes de démonstration

Mot de passe commun : `password`

| Rôle | Adresse e-mail |
|---|---|
| Administrateur | admin@location.ma |
| Propriétaire | owner@location.ma |
| Client | client@location.ma |

Ces comptes sont réservés au développement et aux tests locaux. Ne pas utiliser ces identifiants par défaut en production.

## 4. Architecture du projet

```text
location-appartements/
│
├── app/
│   ├── config/
│   │   ├── database.example.php
│   │   └── database.php
│   │
│   ├── helpers/
│   │   └── security.php
│   │
│   ├── models/
│   │
│   ├── controllers/
│   │
│   └── views/
│       ├── layouts/
│       │   ├── header.php
│       │   └── footer.php
│       ├── auth/
│       ├── client/
│       ├── owner/
│       └── admin/
│
├── public/
│   ├── index.php
│   ├── assets/
│   │   ├── css/
│   │   ├── js/
│   │   └── images/
│   └── uploads/
│       └── apartments/
│
├── database/
│   └── schema.sql
│
├── docs/
│
├── .gitignore
└── README.md
```

### Responsabilités des dossiers

| Dossier | Responsabilité |
|---|---|
| `app/config/` | Configuration de la connexion à la base de données |
| `app/helpers/` | Fonctions communes de sécurité et utilitaires |
| `app/models/` | Requêtes SQL et accès aux données |
| `app/controllers/` | Traitement des requêtes et logique applicative |
| `app/views/` | Interfaces HTML/PHP |
| `app/views/layouts/` | Structure commune des pages |
| `public/` | Point d'entrée public, ressources statiques et fichiers accessibles |
| `database/` | Script de création de la base de données |
| `docs/` | Documentation technique et documents du projet |

## 5. Base de données

Nom de la base : `location_appartements`

Le schéma utilise MySQL avec InnoDB et l'encodage UTF-8.

### Tables principales

| Table | Rôle |
|---|---|
| `users` | Comptes clients, propriétaires et administrateurs |
| `apartments` | Informations des appartements |
| `apartment_photos` | Photos associées aux appartements |
| `reservations` | Réservations des clients |
| `conversations` | Conversations entre clients et propriétaires |
| `messages` | Messages échangés |
| `notifications` | Notifications des utilisateurs |

### Relations principales

- Un utilisateur propriétaire peut posséder plusieurs appartements.
- Un appartement peut avoir plusieurs photos.
- Un appartement peut recevoir plusieurs réservations.
- Un client peut effectuer plusieurs réservations.
- Une conversation est associée à un appartement, un propriétaire et un client.
- Une conversation peut contenir plusieurs messages.
- Un utilisateur peut recevoir plusieurs notifications.

### Clés étrangères

Les relations utilisent des clés étrangères avec `ON DELETE CASCADE`.

La suppression d'un enregistrement parent peut donc entraîner la suppression de ses enregistrements associés. Il faut tenir compte de cette règle avant toute opération de suppression.

### Valeurs importantes

**Rôles utilisateurs (`users.role`) :**

- `admin`
- `owner`
- `client`

**Statuts des appartements (`apartments.status`) :**

- `pending`
- `approved`
- `rejected`

**Statuts des réservations (`reservations.status`) :**

- `pending`
- `confirmed`
- `rejected`
- `cancelled`

Respecter exactement ces valeurs dans les requêtes SQL et dans le code PHP.

Pour une base existante créée avec l'ancien schéma, exécuter une seule fois
`database/migrations/2026_12_09_member4_communication.sql` dans phpMyAdmin,
en sélectionnant d'abord la base `location_appartements`. Cette migration ajoute
notamment les champs de suivi email requis par les notifications. Ne pas exécuter
cette migration après avoir importé le `schema.sql` mis à jour.

Si une réservation échoue, l'application affiche une référence de diagnostic.
Retrouvez la même référence dans les journaux PHP/Apache de XAMPP ; les détails
SQL restent dans ces journaux et ne sont pas exposés dans la page.

## 6. Architecture MVC et conventions de développement

Le projet utilise une architecture MVC légère.

### Model

Le modèle contient les interactions avec la base de données.

Exemples :

- `User.php`
- `AdminModel.php`

Les requêtes SQL doivent être placées dans les modèles plutôt que directement dans les vues.

Utiliser PDO et les requêtes préparées pour les données provenant des utilisateurs.

### Controller

Le contrôleur reçoit la requête, vérifie les autorisations, appelle les modèles et transmet les données à la vue.

Exemple de convention :

```php
public function dashboard(): void
{
    requireRole('owner');

    // Récupérer les données depuis les modèles.

    require_once __DIR__ . '/../views/owner/dashboard.php';
}
```

### View

La vue affiche les données transmises par le contrôleur.

Les vues doivent utiliser les layouts communs :

```php
<?php
$pageTitle = 'Titre de la page';
require_once __DIR__ . '/../layouts/header.php';
?>

<!-- Contenu de la page -->

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
```

Le chemin relatif doit être adapté à l'emplacement réel de la vue.

## 7. Gestion des sessions et authentification

Après une connexion réussie, les informations de l'utilisateur sont stockées dans les variables de session suivantes :

| Variable | Description |
|---|---|
| `$_SESSION['user_id']` | Identifiant de l'utilisateur |
| `$_SESSION['user_name']` | Nom complet de l'utilisateur |
| `$_SESSION['user_role']` | Rôle de l'utilisateur |

Ne pas créer d'autres variables de session pour représenter ces mêmes informations.

### Protection des accès

Utiliser les fonctions communes :

```php
requireLogin();
```

Pour toute page nécessitant une connexion.

```php
requireRole('owner');
```

Pour une page réservée aux propriétaires.

```php
requireRole('admin');
```

Pour une page réservée aux administrateurs.

```php
requireRole(['owner', 'admin']);
```

Pour une page accessible à plusieurs rôles.

La protection doit être effectuée côté serveur dans les contrôleurs, et pas uniquement en masquant les liens dans l'interface.

## 8. Fonctions communes de sécurité

Toutes ces fonctions sont disponibles dans :

`app/helpers/security.php`

| Fonction | Utilisation |
|---|---|
| `e($value)` | Échapper les données affichées en HTML contre les attaques XSS |
| `generateCsrfToken()` | Générer ou récupérer le token CSRF |
| `csrfField()` | Générer le champ HTML caché du token CSRF |
| `verifyCsrfToken($token)` | Vérifier le token envoyé par un formulaire |
| `setFlash($type, $message)` | Enregistrer un message temporaire |
| `getFlash()` | Récupérer puis supprimer le message temporaire |
| `isLoggedIn()` | Vérifier si un utilisateur est connecté |
| `currentUserRole()` | Récupérer le rôle de l'utilisateur connecté |
| `requireLogin()` | Exiger une connexion |
| `requireRole($allowedRoles)` | Vérifier les autorisations selon le rôle |

### Exemple : formulaire sécurisé

```php
<form method="POST">
    <?= csrfField() ?>

    <!-- Champs du formulaire -->

    <button type="submit">Envoyer</button>
</form>
```

Dans le contrôleur :

```php
if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    // Rejeter la requête.
}
```

Pour afficher une donnée provenant de la base :

```php
<?= e($user['full_name']) ?>
```

Ne pas afficher directement des données utilisateur sans échappement HTML.

## 9. Routage centralisé

Le point d'entrée de l'application est :

`public/index.php`

Les pages sont accessibles avec le paramètre `page`.

Exemple :

```text
http://localhost/location-appartements/public/index.php?page=login
```

### Routes actuellement implémentées

| Route | Contrôleur | Méthode |
|---|---|---|
| `home` | Route par défaut | Affichage de l'accueil provisoire |
| `register` | `AuthController` | `register()` |
| `login` | `AuthController` | `login()` |
| `logout` | `AuthController` | `logout()` |
| `profile` | `UserController` | `profile()` |
| `admin-dashboard` | `AdminController` | `dashboard()` |
| `admin-moderate-apartment` | `AdminController` | `moderateApartment()` |
| `admin-manage-user` | `AdminController` | `manageUser()` |
| `owner-apartments` | `ApartmentController` | `index()` |
| `owner-dashboard` | `ApartmentController` | `dashboard()` |
| `owner-apartment-create` | `ApartmentController` | `create()` |
| `owner-apartment-edit&id={id}` | `ApartmentController` | `edit()` |
| `owner-apartment-deactivate` | `ApartmentController` | `deactivate()` |
| `owner-apartment-reactivate` | `ApartmentController` | `reactivate()` |
| `owner-apartment-photo-upload` | `ApartmentController` | `uploadPhotos()` |
| `owner-apartment-photo-delete` | `ApartmentController` | `deletePhoto()` |
| `my-reservations` | `ReservationController` | historique du client |
| `owner-reservations` | `ReservationController` | demandes reçues du propriétaire |
| `reservation-create` | `ReservationController` | créer une demande |
| `reservation-edit` | `ReservationController` | modifier une demande en attente |
| `reservation-cancel` | `ReservationController` | annuler une demande admissible |
| `reservation-respond` | `ReservationController` | confirmer ou refuser une demande |
| `messages` | `MessageController` | consulter les conversations |
| `message-api` | `MessageController` | envoyer, actualiser et lire les messages |
| `notifications` | `NotificationController` | consulter et lire les notifications |
| `notification-api` | `NotificationController` | compteur de notifications non lues |
| `email-track` | `NotificationController` | pixel de suivi d'ouverture email |

La messagerie interroge le serveur toutes les 2,5 secondes pendant que l'onglet
est visible. Un message reçu passe à « lu » après affichage effectif dans la
zone visible de conversation ; les compteurs par conversation et globaux sont
calculés depuis les messages entrants encore non lus. Le client peut modifier
une demande en attente et annuler une demande en attente ou une réservation
confirmée avant sa date d'arrivée.

Les demandes en attente et les réservations confirmées rendent leurs nuits
indisponibles pour toute nouvelle demande. Les périodes suivent l'intervalle
`arrivée incluse / départ exclu` : le jour de départ peut être le jour d'arrivée
d'un séjour suivant. Les demandes refusées ou annulées libèrent les dates.

Chaque notification de réservation est ajoutée dans l'application et envoyée
par email. Chaque message produit une notification dans l'application ; les
emails des messages envoyés par un client au propriétaire sont limités au
premier contact par paire propriétaire/client. Les réponses du propriétaire
envoient une notification email au client.

La page `owner-apartments` permet de rechercher par titre ou ville, filtrer par
statut administratif et activation, et parcourir les résultats par pages de
9 annonces. Le statut administratif (en attente, approuvé ou refusé) est
distinct de l'activation par le propriétaire ; une annonce publique doit être
à la fois approuvée et activée.

### Téléversement des photos d'appartement

Le propriétaire peut ajouter et supprimer jusqu'à 15 photos par appartement.
Les formats acceptés sont JPG, PNG et WebP, avec une taille maximale de 5 Mo
par photo. Le serveur vérifie le type MIME réel et le contenu de l'image ; les
noms enregistrés sont générés côté serveur.

Dans `php.ini`, vérifier que `upload_max_filesize` vaut au moins `5M`,
que `max_file_uploads` vaut au moins `15` et que le dossier
`public/uploads/apartments/` est accessible en écriture par Apache. La taille
totale d'un envoi dépend aussi de `post_max_size` ; si elle est dépassée,
l'application demande de téléverser les photos en plusieurs fois. Pour envoyer
les quinze photos de 5 Mo en une seule fois, `post_max_size` doit être augmenté
(environ `80M`).

### Checklist de tests manuels — Module 3

| Scénario | Résultat attendu |
|---|---|
| Un propriétaire crée une annonce valide | Elle apparaît dans sa liste avec le statut `pending`. |
| Un formulaire d'annonce contient des valeurs invalides | Des erreurs sont affichées et aucune annonce n'est créée/modifiée. |
| Un client ouvre une route propriétaire | L'accès est refusé côté serveur. |
| Un propriétaire ouvre/modifie l'annonce d'un autre propriétaire | L'annonce est traitée comme introuvable ; aucune donnée ne change. |
| Un propriétaire modifie une annonce approuvée | Elle repasse à `pending` pour une nouvelle validation. |
| Un propriétaire désactive puis réactive une annonce | `is_active` change, le statut administratif et les réservations restent inchangés. |
| Un propriétaire recherche par titre/ville et combine les filtres de statut et d'activation | Seules ses annonces correspondant aux critères sont affichées ; la pagination conserve les filtres. |
| Un terme de recherche contient des apostrophes ou des caractères SQL | La recherche reste limitée aux annonces du propriétaire et ne produit pas d'erreur SQL. |
| Un filtre de statut ou un numéro de page est invalide | Une erreur compréhensible est signalée ; aucune donnée n'est modifiée. |
| Un formulaire sensible est envoyé sans jeton CSRF valide | L'action est refusée et l'annonce ou la photo reste inchangée. |
| Une photo JPG, PNG ou WebP valide est ajoutée | Elle est stockée sous un nom généré et son chemin est enregistré en base. |
| Une image invalide, un format non accepté ou un fichier de plus de 5 Mo est envoyé | L'envoi est refusé et la galerie reste inchangée. |
| La limite de 15 photos est atteinte | Toute photo supplémentaire est refusée. |
| La photo principale est supprimée | Une autre photo devient principale si l'appartement en a encore. |
| Les compteurs du tableau de bord sont consultés | Ils correspondent aux annonces du propriétaire et ne sont pas accessibles au client. |

### Convention pour ajouter une route

1. Créer le contrôleur correspondant.
2. Ajouter son `require_once` dans `public/index.php`.
3. Ajouter un `case` dans le `switch`.
4. Appeler la méthode du contrôleur.
5. Vérifier les autorisations dans le contrôleur.

Exemple :

```php
case 'example':
    (new ExampleController($db))->index();
    break;
```

Ne pas créer un second routeur indépendant.

## 10. Intégration des modules et fichiers partagés

Certains fichiers sont utilisés par plusieurs membres :

- `public/index.php`
- `app/helpers/security.php`
- `app/config/database.example.php`
- `app/views/layouts/header.php`
- `app/views/layouts/footer.php`
- `database/schema.sql`

### Règles de collaboration

1. Ne pas modifier les fonctions communes sans prévenir l'équipe.
2. Ne pas modifier seul le routeur central sans coordination.
3. Ne pas modifier la structure de la base de données sans informer les autres membres.
4. Réutiliser les fonctions et conventions déjà présentes.
5. Éviter de modifier les fichiers d'un autre module sans accord.
6. Signaler les nouvelles routes, tables et méthodes nécessaires à l'intégration.

**Intégration du routeur :** chaque membre doit communiquer les routes nécessaires à son module. Les modifications de `public/index.php` doivent être coordonnées afin d'éviter plusieurs modifications concurrentes du même fichier.

## 11. Workflow Git et GitHub

Les branches principales sont :

- `main` : version stable du projet.
- `develop` : branche commune d'intégration.

### Workflow obligatoire

```text
develop
   |
   └── feature/nom-du-module
              |
              ├── Développement
              ├── Tests
              ├── Commit
              └── Push
                    |
                    └── Pull Request vers develop
                              |
                              └── Merge après vérification
```

### Commandes de travail

Toujours commencer depuis la dernière version de `develop` :

```bash
git switch develop
git pull origin develop
git switch -c feature/nom-du-module
```

Après le développement :

```bash
git status
git add .
git commit -m "Description des modifications"
git push -u origin feature/nom-du-module
```

Ensuite, ouvrir une Pull Request sur GitHub :

- Base : `develop`
- Compare : `feature/nom-du-module`

Attendre la vérification et le merge avant de considérer la fonctionnalité comme intégrée.

Ne jamais pousser directement sur `main` ou `develop`.

### Bonnes pratiques

- Faire des commits avec des messages explicites.
- Ne pas inclure `database.php` dans les commits.
- Ne pas pousser des fichiers temporaires ou des identifiants personnels.
- Récupérer régulièrement les changements de `develop`.
- Prévenir l'équipe avant de modifier un fichier partagé.

## 12. Gestion des tâches

Le suivi du travail se fait sur le tableau Trello du projet.

Chaque fonctionnalité doit être représentée par une carte attribuée à un membre de l'équipe.

Mettre à jour l'état des cartes au fur et à mesure du développement et signaler les fonctionnalités prêtes pour vérification.

---
