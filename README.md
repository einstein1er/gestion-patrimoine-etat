# Application de Gestion du Patrimoine

Application web de gestion du patrimoine développée avec **Laravel**, **PostgreSQL**, **Docker** et une **architecture microservices**.

Le projet permet de centraliser et de suivre les biens d’une organisation, leurs catégories, leurs localisations, leurs affectations, leurs maintenances, les notifications et le journal des actions réalisées.

## Contexte du projet

Ce projet a été réalisé dans le cadre du **brief Simplon**.

L’objectif est de mettre en place une solution digitale permettant de :

- Centraliser les informations relatives aux biens.
- Suivre les affectations des biens aux utilisateurs.
- Suivre les opérations de maintenance.
- Notifier les utilisateurs lors d’actions importantes.
- Conserver une trace des actions réalisées dans un journal d’audit.
- Sécuriser l’accès à l’application grâce à une authentification par token.
- Déployer la solution avec Docker et PostgreSQL.

## Fonctionnalités principales

### Authentification

- Inscription.
- Connexion.
- Déconnexion.
- Consultation du profil.
- Modification du profil.
- Changement du mot de passe.
- Vérification du token avec Laravel Sanctum.

### Gestion du patrimoine

- Gestion des biens.
- Gestion des catégories.
- Gestion des localisations.
- Gestion des affectations.
- Consultation et suivi des biens.

### Maintenances

- Création d’interventions de maintenance.
- Suivi du type, de la date, du coût et du statut.
- Association des interventions aux biens.

### Notifications

- Création de notifications.
- Consultation des notifications.
- Marquage des notifications comme lues.
- Suppression des notifications.
- Affichage des notifications dans une cloche.

### Journal d’audit

- Enregistrement des actions réalisées.
- Consultation du journal.
- Recherche par auteur, action, ressource ou numéro.
- Filtres par région, service et période.
- Tri et pagination des résultats.

### Paramètres

- Consultation et modification du profil.
- Changement du mot de passe.
- Accès à l’administration.
- Gestion des utilisateurs et des rôles.

## Architecture microservices

L’application repose sur une architecture microservices. Chaque service possède son propre code Laravel, ses routes API, ses contrôleurs, ses modèles et ses migrations.

```text
Navigateur
   |
   v
Frontend Laravel
   |
   +--> auth-service
   +--> patrimoine-service
   +--> maintenance-service
   +--> notification-service
   |
   +--> patrimoine-audit-worker
   |
   +--> PostgreSQL
```

### Services de l’application

| Service | Rôle |
|---|---|
| `frontend` | Interface utilisateur, pages Blade, sessions et appels vers les API. |
| `auth-service` | Authentification, inscription, connexion, profil, mot de passe et vérification des tokens. |
| `patrimoine-service` | Gestion des biens, catégories, localisations, affectations et maintenances. |
| `maintenance-service` | Gestion des interventions techniques. |
| `notification-service` | Gestion des notifications. |
| `patrimoine-audit-worker` | Collecte périodique des actions pour alimenter le journal d’audit. |
| `PostgreSQL` | Base de données relationnelle conteneurisée. |

## Technologies utilisées

| Élément | Technologie |
|---|---|
| Backend | Laravel / PHP |
| Frontend | Laravel Blade, HTML, CSS, JavaScript, Tailwind CSS |
| Base de données | PostgreSQL |
| Authentification | Laravel Sanctum |
| Conteneurisation | Docker |
| Orchestration | Docker Compose |
| Communication | API REST / JSON |
| Conception | UML |
| Maquettes | Figma |

## Base de données PostgreSQL

PostgreSQL est conteneurisé dans le fichier `compose.yaml`.

Le service utilise l’image :

```yaml
image: postgres:18
```

Les données sont conservées dans un volume Docker :

```yaml
patrimoine_db
```

Tous les services Laravel utilisent PostgreSQL :

```env
DB_CONNECTION=pgsql
```

## Installation et démarrage

### Prérequis

- Docker Desktop ou Docker Engine.
- Docker Compose.
- Un navigateur web moderne.

### Démarrer l’application

Depuis la racine du projet, exécutez :

```bash
sudo docker compose up -d
```

### Vérifier les conteneurs

```bash
sudo docker compose ps
```

### Consulter les logs

```bash
sudo docker compose logs -f
```

### Arrêter l’application

```bash
sudo docker compose down
```

## Accès à l’application

Après le démarrage des conteneurs, ouvrez votre navigateur et accédez à :

```text
http://localhost:9000/connexion
```

## Comptes de test

| Rôle | Email | Mot de passe |
|---|---|---|
| Administrateur | `admin@patrimoine.tg` | `password` |
| Utilisateur | `utilisateur@patrimoine.tg` | `password` |


## Structure du projet

```text
.
├── frontend/
│   ├── app/
│   ├── resources/views/
│   ├── routes/
│   └── .env
├── auth-service/
│   ├── app/
│   ├── routes/
│   ├── database/migrations/
│   └── .env
├── patrimoine-service/
│   ├── app/
│   ├── routes/
│   ├── database/migrations/
│   └── .env
├── maintenance-service/
│   ├── app/
│   ├── routes/
│   ├── database/migrations/
│   └── .env
├── notification-service/
│   ├── app/
│   ├── routes/
│   ├── database/migrations/
│   └── .env
├── compose.yaml
└── documents/
    ├── 01_Analyse_du_besoin.pdf
    ├── 02_Maquettes_Figma.docx
    ├── 03_Proposition_financiere.docx
    ├── 05_Diagrammes_UML_illustres.docx
    ├── 06_Guide_d_utilisation.docx
    └── Fiche_technique_Gestion_Patrimoine.pdf
```

## Documents du projet

Les documents liés au brief sont disponibles dans le dossier `documents/` :

- Analyse du besoin.
- Maquettes Figma.
- Proposition financière.
- Fiche technique.
- Diagrammes UML.
- Guide d’utilisation.

## Lien Figma

Lien vers les maquettes Figma :

```text
https://www.figma.com/proto/l7R54ZQ9ePDXR09fVnyWgk/Sans-titre?node-id=151-602&t=lKvplXG8Wyzsw5wA-1
```

## Sécurité

- Authentification basée sur Laravel Sanctum.
- Mots de passe hachés.
- Vérification des tokens avant l’accès aux API protégées.
- Sessions côté frontend.
- Journalisation des actions importantes.

## Améliorations futures

- Gestion complète des utilisateurs depuis l’interface.
- Gestion avancée des rôles et permissions.
- Rapports et exports PDF / Excel.
- Notifications en temps réel.
- Tests automatisés.
- Déploiement en production avec HTTPS et sauvegardes automatiques.

## Auteur

Projet réalisé par:
   Guy Mari Mohamed CAMARA,Développeur junior Web et Mobile

