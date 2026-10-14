# SaaSBat - Application de devis pour le bâtiment

## Présentation du MVP
Application métier permettant aux artisans de générer des devis détaillés basés sur des prises de cotes et des systèmes d'ouvrages (Kits).
Périmètre fonctionnel (MVP) :
- Inscription/Connexion et gestion du profil Entreprise (SIRET obligatoire pour les devis).
- Gestion des dossiers chantiers (Client, Zone, Photos).
- Prise de cotes détaillées (dimensions, type de mur, état du support).
- Système de Kits (1 Kit = X Matériaux + temps de pose).
- Calcul automatique des quantités et du prix total.
- Génération de devis PDF.

## Architecture de la base de données (Doctrine ORM)
- `Company` : id, siret, name, address.
- `User` : id, company_id, email, password, role, name.
- `Client` : id, company_id, full_name, address, phone, email.
- `Project` : id, client_id, name, status.
- `Zone` : id, project_id, name, is_exterior.
- `Photo` : id, project_id, file_path.
- `Measurement` : id, zone_id, name, photo_id, wall_type, support_condition, specificities, width, height, calculated_area.
- `Kit` : id, name, labor_time.
- `Material` : id, name, unit, unit_price.
- `KitMaterial` : id, kit_id, material_id, quantity.
- `Quote` : id, project_id, reference, total_ht, total_ttc, status.
- `QuoteLine` : id, quote_id, kit_id, measurement_id, client_label, quantity, unit_price, total_price.

## Commandes et Stack
- **Backend** : Symfony 7, API Platform, FrankenPHP,Twig.
- **Base de données** : PostgreSQL.
- **Démarrage** : `docker compose up -d`
- **Console** : `php bin/console`

## ⚠️ Règles générales et Création de code
- **Maker Bundle Obligatoire** : Ne créez jamais de fichiers Symfony à la main en partant de zéro. Utilisez impérativement les commandes de génération : 
  - `php bin/console make:entity` pour les entités.
  - `php bin/console make:controller` pour les contrôleurs.
  - `php bin/console make:migration` pour les migrations de base de données.
- Ne jamais modifier les dossiers de migrations à la main, relire la migration générée avant de l'exécuter[cite: 4].
- Ne jamais committer automatiquement.