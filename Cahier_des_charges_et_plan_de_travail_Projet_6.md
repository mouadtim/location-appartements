**CAHIER DES CHARGES
ET PLAN DE TRAVAIL**

**APPLICATION WEB DE GESTION
DE LOCATION D’APPARTEMENTS**

**PROJET N° 6 — DÉVELOPPEMENT WEB**

| **Élément** | **Choix / information** |
| --- | --- |
| Équipe | 4 étudiants |
| Durée prévisionnelle | Moins d’un mois (planning de référence : 30 jours) |
| Technologies | PHP natif, HTML5, Bootstrap 5, CSS3, MySQL |
| Administration de la base | phpMyAdmin |
| Environnement local proposé | XAMPP |
| Collaboration | Git et GitHub |
| Version du document | Version initiale à discuter et améliorer collectivement |

_Document de référence commun à l’équipe_

# Mode d’emploi de ce document

Ce document sert de référence commune aux quatre membres. Il fixe l’objectif du projet, les fonctionnalités attendues, les choix techniques de départ, les responsabilités et les étapes de réalisation.

Les éléments issus du sujet du professeur constituent le périmètre fonctionnel de référence. Les choix d’architecture, les règles de gestion complémentaires et la répartition des tâches sont des propositions de conception à valider par l’équipe.

- Chaque membre peut proposer des améliorations.
- Toute modification du périmètre, des rôles ou des technologies doit être discutée et validée collectivement.
- Les fonctionnalités obligatoires ne doivent pas être abandonnées au profit d’ajouts secondaires.
- Le document sera mis à jour après la réunion de validation de l’équipe.

# 1. Présentation générale du projet

## 1.1 Contexte

La location d’appartements entre particuliers s’appuie de plus en plus sur des plateformes numériques. Le projet consiste à développer une application web permettant de publier, rechercher et réserver des appartements en ligne, tout en facilitant la communication entre les utilisateurs.

## 1.2 Objectif général

Concevoir et réaliser une application web centralisant la publication d’annonces d’appartements, la recherche de logements, la gestion des réservations et les échanges entre propriétaires et clients.

## 1.3 Objectifs spécifiques

- Permettre aux propriétaires de publier et gérer leurs appartements.
- Permettre aux clients de rechercher des logements selon des critères pertinents.
- Permettre aux clients d’effectuer des demandes de réservation.
- Permettre aux propriétaires de traiter les demandes reçues.
- Assurer la communication entre propriétaires et clients.
- Permettre à l’administrateur de gérer les utilisateurs et de valider les annonces.

# 2. Acteurs et responsabilités fonctionnelles

## 2.1 Administrateur

- Gérer les utilisateurs.
- Valider ou refuser les appartements publiés.
- Consulter et superviser les réservations.
- Assurer la supervision générale de la plateforme.

## 2.2 Propriétaire

- Créer un compte, se connecter et gérer son profil.
- Ajouter, modifier, consulter et supprimer ses appartements.
- Ajouter des photos aux annonces.
- Consulter les demandes de réservation.
- Accepter ou refuser les demandes.
- Répondre aux questions et communiquer avec les clients.
- Consulter ses notifications.

## 2.3 Client / locataire

- Créer un compte, se connecter et gérer son profil.
- Rechercher des appartements par ville, prix et dates.
- Consulter les détails et les photos d’un appartement.
- Effectuer, modifier ou annuler une réservation selon son état.
- Consulter l’historique de ses réservations.
- Communiquer avec le propriétaire.
- Consulter ses notifications.

# 3. Périmètre fonctionnel détaillé

## 3.1 Gestion des utilisateurs

- Inscription et connexion.
- Déconnexion et gestion des sessions.
- Modification du profil.
- Gestion des rôles : administrateur, propriétaire et client.
- Contrôle des droits d’accès selon le rôle.

## 3.2 Gestion des appartements

- Ajout, modification, consultation et suppression d’un appartement.
- Enregistrement du titre, de la description, de l’adresse, de la ville, du prix par nuit, du nombre de chambres et de la capacité maximale.
- Ajout et consultation de plusieurs photos par appartement.
- Soumission de l’annonce à l’administrateur pour validation.

## 3.3 Recherche d’appartements

- Recherche par ville.
- Filtrage par prix.
- Recherche selon les dates d’arrivée et de départ.
- Affichage des résultats sous forme de cartes.
- Consultation d’une fiche détaillée.

## 3.4 Gestion des réservations

- Création d’une demande avec appartement, dates et nombre de personnes.
- Calcul du montant total.
- Consultation de l’état de la demande.
- Acceptation ou refus par le propriétaire.
- Modification ou annulation selon les règles retenues.
- Consultation de l’historique des réservations.

## 3.5 Messagerie

- Création d’un échange entre un client et le propriétaire d’un appartement.
- Envoi et consultation des messages.
- Réponse aux questions.
- Conservation de l’historique des échanges.

## 3.6 Notifications

- Notification d’une nouvelle demande de réservation.
- Notification de l’acceptation ou du refus d’une demande.
- Notification d’un nouveau message.
- Consultation des notifications et indication de lecture.

# 4. Règles de gestion proposées

Les règles ci-dessous complètent le sujet afin de rendre le fonctionnement précis. Elles doivent être confirmées par l’équipe avant d’être considérées comme définitives.

| **Référence** | **Règle** |
| --- | --- |
| RG01 — Rôles | Chaque utilisateur possède un rôle déterminant les fonctionnalités auxquelles il peut accéder. |
| RG02 — Propriété | Un propriétaire ne peut modifier ou supprimer que ses propres appartements. |
| RG03 — Validation | Une annonce créée est en attente de validation et n’apparaît publiquement qu’après approbation de l’administrateur. |
| RG04 — Montant | Montant total = prix par nuit × nombre de nuits. Le calcul est réalisé côté serveur. |
| RG05 — Dates | La date de départ doit être strictement postérieure à la date d’arrivée. |
| RG06 — Chevauchement | Deux réservations confirmées ne peuvent pas se chevaucher pour un même appartement. |
| RG07 — Capacité | Le nombre de personnes ne doit pas dépasser la capacité maximale du logement. |
| RG08 — Statuts | Statuts proposés : en attente, confirmée, refusée, annulée. |
| RG09 — Sécurité | Les mots de passe sont hachés et les autorisations sont vérifiées côté serveur. |

# 5. Choix techniques et architecture

| **Composant** | **Technologie / choix** |
| --- | --- |
| Langage serveur | PHP natif (sans framework PHP imposé à ce stade) |
| Structure | HTML5 |
| Framework CSS | Bootstrap 5 |
| Personnalisation graphique | CSS3 |
| Base de données | MySQL |
| Administration BD | phpMyAdmin |
| Serveur local | XAMPP (proposition) |
| Éditeur | Visual Studio Code (proposition) |
| Versionnement | Git |
| Collaboration | GitHub |

## 5.1 Architecture logicielle recommandée

Une architecture MVC légère est proposée afin de séparer les responsabilités :

- Model : accès aux données et requêtes SQL.
- View : pages et composants de l’interface.
- Controller : réception des actions, validation, logique applicative et coordination entre modèles et vues.

L’objectif est de conserver une structure simple, adaptée à PHP natif et au délai du projet. L’équipe peut ajuster cette organisation si une proposition plus simple et cohérente est validée.

## 5.2 Arborescence de référence

location-appartements/
├── app/
│ ├── config/
│ │ └── database.php
│ ├── models/
│ │ ├── User.php
│ │ ├── Apartment.php
│ │ ├── Reservation.php
│ │ ├── Conversation.php
│ │ ├── Message.php
│ │ └── Notification.php
│ ├── controllers/
│ │ ├── AuthController.php
│ │ ├── UserController.php
│ │ ├── ApartmentController.php
│ │ ├── ReservationController.php
│ │ └── MessageController.php
│ └── views/
│ ├── layouts/
│ ├── auth/
│ ├── client/
│ ├── owner/
│ └── admin/
├── public/
│ ├── index.php
│ ├── assets/
│ │ ├── css/
│ │ ├── js/
│ │ └── images/
│ └── uploads/
│ └── apartments/
├── database/
│ └── schema.sql
├── docs/
│ └── cahier-des-charges.docx
├── .gitignore
└── README.md

# 6. Conception préliminaire de la base de données

Nom proposé de la base : location\_appartements. Le modèle initial comprend les tables suivantes :

| **Table** | **Rôle / données principales** |
| --- | --- |
| users | Comptes, coordonnées, mot de passe haché et rôle. |
| apartments | Propriétaire, titre, description, adresse, ville, prix, chambres, capacité et statut. |
| apartment\_photos | Chemins des photos liées à un appartement. |
| reservations | Appartement, client, dates, nombre de personnes, montant et statut. |
| conversations | Appartement, propriétaire et client associés à un échange. |
| messages | Conversation, expéditeur, contenu, date et état de lecture. |
| notifications | Destinataire, contenu, date et état de lecture. |

Relations principales : un propriétaire possède plusieurs appartements ; un appartement possède plusieurs photos et peut recevoir plusieurs réservations ; un client peut effectuer plusieurs réservations ; une conversation regroupe plusieurs messages ; un utilisateur peut recevoir plusieurs notifications.

Le MCD, le MLD et le script SQL définitif devront être validés collectivement avant que chaque membre développe son module.

# 7. Répartition du travail entre les quatre membres

La répartition suivante est une proposition de départ. Elle doit être confirmée selon les compétences, les disponibilités et la charge réelle. Chaque membre est responsable de son module, mais l’intégration et les tests sont collectifs.

| **Membre** | **Responsabilité** | **Travaux à réaliser** | **Outils principaux** |
| --- | --- | --- | --- |
| Membre 1   Coordination + Authentification | Comptes, sessions, rôles et administration | Inscription, connexion, déconnexion, profil, contrôle d’accès, gestion des utilisateurs, validation des annonces côté administration, intégration et suivi du dépôt. | PHP, PDO, MySQL/phpMyAdmin, Bootstrap 5, VS Code, GitHub Projects/Issues |
| Membre 2   Interface + Recherche | Interface publique et parcours client | Maquettes, page d’accueil, navigation, cartes d’appartements, page détail, formulaires de recherche et filtres ville/prix/dates, responsive design. | HTML5, Bootstrap 5, CSS3, JavaScript léger, Figma (facultatif), VS Code, Git |
| Membre 3   Appartements | Gestion des annonces et des photos | CRUD des appartements, formulaire de publication, téléversement sécurisé des photos, tableau de bord propriétaire, statut des annonces et échanges avec le module administration. | PHP, PDO, MySQL/phpMyAdmin, HTML, Bootstrap 5, CSS, VS Code, Git |
| Membre 4   Réservations + Communication | Réservations, disponibilité, messagerie et notifications | Création et suivi des réservations, calcul du montant, contrôle des dates et chevauchements, acceptation/refus, historique, conversations, messages et notifications. | PHP, PDO, MySQL, transactions SQL, Bootstrap 5, VS Code, Git |

## 7.1 Livrables individuels attendus

- Membre 1 : module d’authentification testé, gestion des rôles, pages ou fonctions d’administration convenues, guide d’intégration.
- Membre 2 : maquettes ou références visuelles, pages publiques responsives, recherche et affichage des résultats.
- Membre 3 : module de gestion des appartements, gestion des photos, espace propriétaire et tests CRUD.
- Membre 4 : module de réservation et de communication, contrôles métier, tests des cas de dates et de disponibilité.

## 7.2 Règles de coordination entre modules

- Tous les membres utilisent le même schéma de base de données validé.
- Les noms des tables, colonnes, statuts et paramètres ne sont pas modifiés individuellement.
- Les interfaces entre modules sont définies avant le développement : noms des fichiers, méthodes, paramètres et redirections.
- Les changements de base de données sont annoncés à l’équipe et documentés dans database/schema.sql.
- Chaque module doit pouvoir être testé indépendamment puis intégré dans develop.
- Le membre chargé de la coordination ne doit pas être le seul à comprendre l’architecture : les décisions sont documentées.

# 8. Collaboration Git et GitHub

## 8.1 Organisation des branches

main : version stable et présentable
develop : version intégrée en cours de développement
feature/auth
feature/frontend
feature/apartments
feature/reservations

## 8.2 Workflow de travail

1. Cloner le dépôt commun.
2. Mettre à jour sa branche develop avant de créer ou reprendre une fonctionnalité.
3. Créer une branche feature dédiée à son travail.
4. Faire des commits courts avec des messages explicites.
5. Pousser la branche sur GitHub.
6. Ouvrir une Pull Request vers develop.
7. Faire relire et tester les modifications avant fusion.
8. Ne jamais développer directement sur main.

## 8.3 Outils Git de base

git clone URL\_DU\_DEPOT
git checkout develop
git pull origin develop
git checkout -b feature/nom-module

git add .
git commit -m "Description claire de la modification"
git push origin feature/nom-module

Le dépôt ne doit pas contenir de mots de passe, de fichiers de configuration privés, de données personnelles de test ni de dépendances inutiles. Un fichier .gitignore sera utilisé.

# 9. Plan de travail prévisionnel — 30 jours

| **Période** | **Travail collectif** | **Résultat attendu** |
| --- | --- | --- |
| J1–J3 | Valider le cahier des charges, les règles métier, les cas d’utilisation, le MCD/MLD et les outils. | Périmètre validé, conception initiale, environnement prêt. |
| J4–J5 | Créer le dépôt, l’arborescence, la base et la connexion PHP/MySQL ; préparer les maquettes. | Socle technique exécutable. |
| J6–J8 | Développer l’authentification et les premières interfaces ; définir les contrats entre modules. | Connexion, inscription et squelette des espaces. |
| J9–J14 | Développer annonces, photos, recherche, filtres et fiches appartement. | Parcours de publication et de recherche opérationnel. |
| J15–J19 | Développer réservation, disponibilité, statuts, historique et traitement propriétaire. | Cycle de réservation opérationnel. |
| J20–J22 | Développer messagerie, notifications et administration restante. | Communication et supervision fonctionnelles. |
| J23–J26 | Intégrer les modules, corriger les conflits, effectuer les tests fonctionnels et de sécurité. | Version intégrée et testée. |
| J27–J30 | Finaliser le rapport, les captures, la documentation d’installation et la démonstration. | Livraison et présentation du projet. |

## 9.1 Rythme de suivi conseillé

- Point d’équipe quotidien de 10 à 15 minutes : réalisé, prochain travail, blocage.
- Revue collective deux fois par semaine : démonstration des fonctionnalités terminées.
- Intégration fréquente : ne pas attendre la fin du développement pour fusionner.
- Tableau de suivi : À faire / En cours / À vérifier / Terminé.
- Chaque tâche GitHub doit avoir un responsable, une description, un résultat attendu et une échéance.

# 10. Exigences non fonctionnelles et qualité

## 10.1 Sécurité

- Utiliser PDO et des requêtes préparées.
- Hacher les mots de passe avec password\_hash() et vérifier avec password\_verify().
- Vérifier les rôles et les droits côté serveur pour chaque action sensible.
- Échapper les données affichées avec htmlspecialchars().
- Valider les données côté serveur ; ne pas se fier uniquement aux validations HTML/JavaScript.
- Contrôler le type réel, la taille et l’extension des images téléversées.
- Prévoir une protection CSRF pour les formulaires sensibles.
- Ne pas exposer les fichiers de configuration ni les secrets dans GitHub.

## 10.2 Ergonomie

- Interface responsive sur ordinateur et smartphone.
- Navigation cohérente entre les espaces.
- Formulaires simples et explicites.
- Messages de succès, d’erreur et de validation compréhensibles.
- Présentation homogène : couleurs, typographie, boutons et espacements.

## 10.3 Fiabilité

- Contrôler les dates, les capacités et les montants.
- Empêcher les doubles réservations confirmées par une vérification serveur et une transaction adaptée.
- Tester les cas normaux, les erreurs et les accès non autorisés.
- Conserver un script SQL reproductible et une procédure d’installation.

# 11. Livrables attendus

- Code source complet dans le dépôt GitHub.
- Script SQL de création de la base et, si nécessaire, données de démonstration non sensibles.
- Diagrammes UML retenus (cas d’utilisation, séquence et/ou classes selon les besoins).
- MCD et MLD de la base de données.
- Application web fonctionnelle et testée.
- Rapport de conception et de réalisation.
- README avec prérequis, installation, configuration et lancement.
- Jeu de comptes de démonstration documenté sans mot de passe réel ou sensible.
- Support et scénario de démonstration.

# 12. Critères d’acceptation

- ☐ Un visiteur peut consulter les annonces approuvées.
- ☐ Un utilisateur peut s’inscrire, se connecter et se déconnecter.
- ☐ Les rôles limitent correctement les accès.
- ☐ Un propriétaire peut créer et gérer ses annonces.
- ☐ Un administrateur peut valider ou refuser les annonces.
- ☐ Un client peut rechercher par ville et prix, et utiliser les dates pour vérifier la disponibilité.
- ☐ Un client peut envoyer une demande de réservation.
- ☐ Le montant total est calculé correctement côté serveur.
- ☐ Le système empêche les chevauchements de réservations confirmées.
- ☐ Le propriétaire peut accepter ou refuser une demande.
- ☐ Le client peut consulter l’état et l’historique de ses réservations.
- ☐ Le client et le propriétaire peuvent échanger des messages.
- ☐ Les notifications essentielles sont consultables.
- ☐ L’application est utilisable sur ordinateur et smartphone.

# 13. Limites du périmètre initial

Pour respecter le délai et les technologies imposées, les fonctionnalités suivantes ne sont pas prioritaires et ne doivent être ajoutées qu’après validation et achèvement des fonctions essentielles :

- Paiement en ligne par carte bancaire.
- Application mobile native.
- Géolocalisation avancée et cartographie interactive.
- Système de notation et d’avis.
- Intégration avec des plateformes externes de réservation.
- Chat en temps réel avec WebSocket.

Ces éléments peuvent être proposés comme pistes d’amélioration, mais ne doivent pas détourner l’équipe du périmètre initial.

# 14. Processus de validation et d’évolution

1. Un membre formule une proposition en expliquant le besoin, le bénéfice, le coût en temps et les impacts techniques.
2. L’équipe vérifie que la proposition reste dans l’objectif du projet et le délai.
3. Les membres valident ou reportent la proposition.
4. Le cahier des charges, les Issues GitHub et la documentation sont mis à jour.
5. Une modification structurante du schéma de données ou des interfaces entre modules doit être annoncée avant le codage.

**PRINCIPE DIRECTEUR**

Nous développons une application web de gestion de location d’appartements. Les améliorations sont encouragées, mais toutes les décisions doivent rester alignées sur cet objectif, les fonctionnalités fondamentales du sujet, les technologies retenues et le délai disponible.

# 15. Fiche de validation par l’équipe

À compléter lors de la réunion de cadrage.

| **Point à valider** | **Décision / commentaires** |
| --- | --- |
| Périmètre fonctionnel |  |
| Règles de gestion et statuts |  |
| MCD / MLD et tables |  |
| Architecture PHP et arborescence |  |
| Répartition des responsabilités |  |
| Outils et organisation GitHub |  |
| Planning et dates de livraison |  |
| Améliorations retenues / reportées |  |

| **Membre** | **Nom** | **Validation / date** |
| --- | --- | --- |
| Membre 1 |  |  |
| Membre 2 |  |  |
| Membre 3 |  |  |
| Membre 4 |  |  |
