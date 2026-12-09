# SaaSBat

Application web de gestion de chantiers pour les artisans du bâtiment. SaaSBat
centralise les informations d'entreprise, les clients, les chantiers, les zones,
les photos, les prises de cotes et un catalogue d'ouvrages pour préparer la
génération de devis.

> **État du projet : MVP en cours de construction**
>
> Le socle d'authentification, les dossiers chantier, la saisie des surfaces
> et l'administration des kits et matériaux sont en place. Les calculs de prix,
> les devis et leur export PDF restent à développer.

## Sommaire

- [Objectifs](#objectifs)
- [Fonctionnalités](#fonctionnalités)
- [Avancement](#avancement)
- [Stack technique](#stack-technique)
- [Prérequis](#prérequis)
- [Installation avec Docker](#installation-avec-docker)
- [Installation locale](#installation-locale)
- [Utilisation](#utilisation)
- [Commandes utiles](#commandes-utiles)
- [Structure du projet](#structure-du-projet)
- [Modèle de données actuel](#modèle-de-données-actuel)
- [Sécurité et configuration](#sécurité-et-configuration)
- [Feuille de route](#feuille-de-route)
- [Développement et contribution](#développement-et-contribution)
- [Licence](#licence)

## Objectifs

SaaSBat a pour objectif de simplifier le cycle de préparation d'un devis :

1. créer ou retrouver un client ;
2. créer un chantier et ses zones ;
3. documenter le chantier avec des photos ;
4. saisir les prises de cotes ;
5. appliquer des kits d'ouvrages composés de matériaux et de temps de pose ;
6. calculer automatiquement les quantités et les montants ;
7. produire un devis PDF exploitable par l'artisan et son client.

## Fonctionnalités

### Disponibles

- Inscription d'un utilisateur avec rattachement à une entreprise.
- Connexion et déconnexion par session.
- Gestion du profil utilisateur et des informations de l'entreprise.
- Interface disponible en français, anglais et espagnol, avec langue choisie
  par utilisateur dans son profil.
- SIRET, nom et adresse de l'entreprise.
- Création et consultation des clients.
- Coordonnées client : nom, adresse, téléphone et e-mail.
- Création et consultation des chantiers.
- Statut de chantier, initialisé à `draft`.
- Association d'un chantier à un client.
- Création de zones intérieures ou extérieures.
- Ajout de photos à un chantier.
- Saisie des cotes par zone avec dimensions et calcul de surface.
- Administration des kits, matériaux et compositions dans EasyAdmin.
- Interface d'administration EasyAdmin à `/admin`.
- Gestion administrative des utilisateurs, entreprises, clients, chantiers,
  zones, photos, kits et matériaux.

### En préparation

- Association des cotes aux photos du chantier.
- Calcul du coût des kits à partir des quantités par m², des prix des matériaux
  et du temps de pose, avec un taux horaire défini pour chaque entreprise.
- Calcul des quantités et du prix total.
- Devis, lignes de devis, TVA et total TTC.
- Génération et téléchargement de devis PDF.

## Avancement

| Domaine | État | Détail |
| --- | :---: | --- |
| Socle Symfony et Docker | ✅ | Symfony, FrankenPHP et environnement de développement configurés |
| Authentification | ✅ | Inscription, connexion, déconnexion et rôles de base |
| Entreprise / profil | ✅ | Entreprise et langue d'interface rattachées au profil utilisateur |
| Clients | ✅ | Création et liste des clients |
| Chantiers | ✅ | Création, liste et détail d'un chantier |
| Zones | ✅ | Ajout de zones intérieures ou extérieures |
| Photos | ✅ | Upload de photos sur un chantier |
| Administration | ✅ | CRUD EasyAdmin sur les entités actuelles |
| Prise de cotes | 🟡 | Saisie par zone et calcul de surface ; association aux photos à compléter |
| Kits et matériaux | 🟡 | Catalogue et compositions administrables ; calcul des coûts à créer |
| Devis et calculs | ⏳ | Modèle métier et calculs à créer |
| Export PDF | ⏳ | À intégrer après le module devis |
| Tests automatisés | ✅ | Parcours HTTP de bout en bout avec une base SQLite isolée |

## Stack technique

- **Backend** : PHP 8.5+, Symfony 8.1
- **ORM et migrations** : Doctrine ORM 3.7, Doctrine Migrations
- **Interface** : Twig, Symfony UX Twig Components
- **Administration** : EasyAdmin 5
- **Serveur applicatif** : FrankenPHP avec Caddy
- **Base de données Docker actuelle** : MySQL 8.0
- **Conteneurisation** : Docker Compose
- **Dépendances PHP** : Composer
- **Dépendances front** : npm (la configuration front reste minimale à ce stade)

Le cadrage fonctionnel prévoit PostgreSQL à terme, mais la configuration
actuelle de [`compose.yaml`](./compose.yaml) et de l'image PHP utilise MySQL
(`mysql:8.0` et `pdo_mysql`). Il faut aligner ces deux choix avant une mise en
production.

## Prérequis

### Installation recommandée : Docker

- Docker et Docker Compose v2
- Git

Cette méthode ne nécessite pas d'installer PHP, Composer ou MySQL sur la
machine hôte.

### Installation locale

- PHP 8.5 ou supérieur
- Composer 2
- MySQL 8 ou compatible
- Extensions PHP : `ctype`, `iconv`, `intl`, `pdo_mysql`, `zip`
- Node.js et npm, uniquement pour les éventuels développements front

## Installation avec Docker

Depuis la racine du dépôt :

```bash
git clone https://github.com/Vivien-Pain/SaaSBat.git
cd SaaSBat
cp .env.example .env
# Remplacer les valeurs factices par des secrets forts et synchroniser le
# mot de passe MYSQL_PASSWORD avec celui de DATABASE_URL. Encoder dans l'URL
# tout caractère spécial du mot de passe.
docker compose up -d --build
```

Générer un secret applicatif avec `openssl rand -hex 32`. Ne jamais réutiliser
les identifiants d'exemple ni committer le fichier `.env`.

Les services exposent par défaut :

| Service | Adresse | Utilité |
| --- | --- | --- |
| Application | http://127.0.0.1:8000 | Interface SaaSBat |
| MySQL | Réseau Docker uniquement | Base de données |
| phpMyAdmin | http://127.0.0.1:8080 | Administration locale de la base |

Le conteneur attend la disponibilité de la base puis exécute les migrations
Doctrine au démarrage.

Pour utiliser le port HTTP 80 :

```bash
HTTP_PORT=80 docker compose up -d --build
```

Pour arrêter les conteneurs :

```bash
docker compose down
```

Pour supprimer également les données MySQL locales (action destructive) :

```bash
docker compose down -v
```

## Installation locale

1. Installer les prérequis.
2. Installer les dépendances PHP :

   ```bash
   composer install
   ```

3. Configurer les secrets et la connexion à la base dans `.env.local` :

   ```dotenv
   APP_ENV=dev
   APP_SECRET=<secret généré avec openssl rand -hex 32>
   DATABASE_URL="mysql://app:<mot-de-passe>@127.0.0.1:3306/app?serverVersion=8.0&charset=utf8mb4"
   ```

4. Créer la base et exécuter les migrations :

   ```bash
   php bin/console doctrine:database:create --if-not-exists
   php bin/console doctrine:migrations:migrate --no-interaction
   ```

5. Démarrer le serveur Symfony :

   ```bash
   symfony server:start
   ```

   L'application est alors disponible à l'adresse affichée par Symfony.

Ne copiez jamais les secrets de développement ou de production dans le dépôt.
Utilisez `.env.local` ou les variables d'environnement de l'hôte.

## Utilisation

### Parcours utilisateur

1. Ouvrir `/register` et créer un compte avec les informations de l'entreprise.
2. Se connecter via `/login`.
3. Vérifier ou modifier son profil via `/profil`, notamment la langue de
   l'interface (français, anglais ou espagnol).
4. Créer un client depuis `/clients`.
5. Créer un chantier depuis `/chantiers`.
6. Ouvrir le chantier pour ajouter des zones et des photos.
7. Depuis le chantier, ouvrir « Saisir les cotes » pour enregistrer les
   dimensions par zone et obtenir les surfaces.

### Administration

L'interface d'administration est accessible à `/admin/login`, puis `/admin`.
Elle permet actuellement de gérer :

- les utilisateurs ;
- les entreprises ;
- les clients ;
- les chantiers ;
- les zones ;
- les photos ;
- les kits et leur temps de pose en heures par m² ;
- les matériaux et leurs prix unitaires ;
- la composition des kits avec une quantité de matériau par m².

La stratégie d'autorisation doit être durcie avant la production : les rôles et
les accès d'administration doivent être vérifiés selon le profil métier
attendu.

## Commandes utiles

### Symfony et Doctrine

```bash
php bin/console about
php bin/console debug:router
php bin/console doctrine:migrations:status
php bin/console doctrine:migrations:migrate
php bin/console cache:clear
```

Dans Docker, préfixer les commandes par :

```bash
docker compose exec php php bin/console about
```

### Tests de bout en bout

La suite utilise le client HTTP de Symfony et une base SQLite dédiée dans
`var/`. Elle ne modifie pas la base MySQL de développement et n'a pas besoin
d'un navigateur ou d'un service supplémentaire.

```bash
docker compose exec php php bin/phpunit
```

Les tests vérifient l'accès aux pages privées et le parcours principal :
inscription, connexion, profil, client, chantier, zone, photo, prise de cote,
calcul de surface et filtre des chantiers terminés.

### Analyse statique et formatage PHP

Les contrôles suivants sont disponibles dans le conteneur :

```bash
docker compose exec php composer analyse
docker compose exec php composer cs-check
docker compose exec php composer cs-fix
```

PHPStan inclut les extensions Symfony et Doctrine pour analyser les types et
valider les requêtes DQL. PHP-CS-Fixer applique les règles Symfony du projet.

### Création de code

Les nouveaux éléments Symfony doivent être générés avec MakerBundle :

```bash
php bin/console make:entity
php bin/console make:controller
php bin/console make:form
php bin/console make:migration
```

Après une modification d'entité :

```bash
php bin/console make:migration
php bin/console doctrine:migrations:migrate --no-interaction
```

Relire toute migration générée avant de l'exécuter. Les fichiers du dossier
`migrations/` ne doivent pas être édités manuellement.

### Docker

```bash
docker compose ps
docker compose logs -f php
docker compose logs -f database
docker compose exec php php bin/console doctrine:migrations:status
```

## Structure du projet

```text
.
├── config/                 Configuration Symfony et routes
├── migrations/             Migrations Doctrine générées
├── public/                 Point d'entrée web et ressources publiques
├── src/
│   ├── Controller/         Contrôleurs applicatifs et EasyAdmin
│   ├── Entity/             Entités Doctrine
│   ├── Form/               Types de formulaires Symfony
│   ├── Repository/         Repositories Doctrine
│   └── Security/           Composants de sécurité
├── templates/              Vues Twig
├── translations/           Catalogues d'interface et de validation (fr/en/es)
├── frankenphp/             Caddyfile, configuration PHP et entrypoint
├── compose.yaml            Services Docker communs
├── compose.override.yaml   Configuration de développement
├── compose.prod.yaml       Configuration de production
└── Dockerfile              Image FrankenPHP multi-stage
```

## Modèle de données actuel

```text
Company 1 ── * User
Company 1 ── * Client
Client  1 ── * Project
Project 1 ── * Zone
Project 1 ── * Photo
Zone    1 ── * Measurement
Kit     1 ── * KitMaterial * ── 1 Material
```

Entités disponibles :

- `Company` : SIRET, nom, adresse.
- `User` : e-mail, mot de passe hashé, nom, rôles, entreprise et langue de
  l'interface (`fr`, `en` ou `es`).
- `Client` : identité et coordonnées, entreprise.
- `Project` : nom, statut, client, zones, photos.
- `Zone` : nom, indicateur extérieur/intérieur, chantier.
- `Photo` : chemin de fichier, chantier.
- `Measurement` : dimensions, type de surface, état du support et surface calculée.
- `Kit` : nom et temps de pose en heures par m².
- `Material` : nom, unité de vente et prix unitaire en euros.
- `KitMaterial` : quantité de matériau nécessaire par m² pour un kit.

Les entités `Quote` et `QuoteLine` restent à créer.

## Sécurité et configuration

- Les mots de passe sont hashés par le système de sécurité Symfony.
- L'e-mail utilisateur est unique.
- Les variables sensibles doivent être fournies par l'environnement.
- `APP_SECRET` et les mots de passe de base de données doivent être remplacés
  avant toute mise en production.
- Le profil `prod` utilise une image FrankenPHP dédiée et des dépendances
  Composer sans les paquets de développement.
- Les uploads de photos doivent être contrôlés et stockés selon une stratégie
  adaptée à la production (taille, type MIME, nommage et stockage persistant).

## Feuille de route

### Étape 1 — Stabilisation du socle

- Ajouter des tests unitaires et fonctionnels sur l'authentification et les
  parcours clients/chantiers.
- Définir les rôles et les règles d'accès par entreprise.
- Valider le stockage persistant et la validation des photos.
- Choisir définitivement MySQL ou PostgreSQL et aligner la documentation,
  Doctrine et Docker.

### Étape 2 — Prise de cotes

- Générer l'entité `Measurement` et sa migration.
- Ajouter dimensions, type de mur, état du support et spécificités.
- Calculer et afficher la surface.
- Associer une mesure à une zone et, si nécessaire, à une photo.

### Étape 3 — Kits et tarification

- Créer les entités `Material`, `Kit` et `KitMaterial`.
- Gérer unités, prix unitaires, quantités et temps de pose.
- Ajouter les règles d'arrondi et de mise à jour des prix.

### Étape 4 — Devis

- Créer `Quote` et `QuoteLine`.
- Calculer HT, TVA et TTC de façon fiable.
- Ajouter les statuts et la numérotation des devis.
- Générer un PDF et permettre son téléchargement.

## Développement et contribution

1. Créer une branche dédiée :

   ```bash
   git checkout -b feature/ma-fonctionnalite
   ```

2. Respecter les conventions Symfony et les générateurs MakerBundle.
3. Ajouter ou mettre à jour les tests concernés.
4. Vérifier les migrations et les commandes utiles en environnement Docker.
5. Ne pas committer de secrets, de fichiers `.env.local` ou de données
   utilisateur.

## Licence

Le projet est actuellement déclaré sous licence MIT dans `composer.json`.
Vérifier et compléter les mentions légales et le fichier de licence avant une
distribution publique.
