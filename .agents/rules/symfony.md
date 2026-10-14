trigger: glob
globs: "src/**/*.php"

# Conventions Symfony et Doctrine (SaaSBat)

## Génération de code
- Utiliser systématiquement `php bin/console make:entity`, `make:controller`, ou `make:form` pour initier de nouveaux fichiers.
- Une fois le fichier généré par la commande `make`, vous pouvez l'éditer pour y ajouter la logique métier spécifique.

## Entités et Base de données
- Utiliser strictement les attributs PHP 8 pour le mapping Doctrine (`#[ORM\Entity]`, `#[ORM\Column]`).
- Les relations doivent correspondre au schéma de base de données prévu.
- Pour les champs monétaires ou de dimensions (`unit_price`, `width`, etc.), utilisez les bons types (float/decimal) dans l'attribut ORM.