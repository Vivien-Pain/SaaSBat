<?php

namespace App\Controller\Admin;

use App\Entity\Material;
use App\Service\UnitCatalog;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class MaterialCrudController extends AbstractCrudController
{
    public function __construct(private readonly UnitCatalog $unitCatalog)
    {
    }

    public static function getEntityFqcn(): string
    {
        return Material::class;
    }

    public function configureFields(string $pageName): iterable
    {
        $material = $this->getContext()->getEntity()->getInstance();

        return [
            IdField::new('id')->hideOnForm(),
            TextField::new('name', 'Nom du matériau'),
            AssociationField::new('user', 'Artisan')
                ->setFormTypeOption('required', true),
            ChoiceField::new('unit', 'Unité')
                ->setChoices($this->unitCatalog->choices(
                    $this->getContext()->getI18n()->getLocale(),
                    $material instanceof Material
                        ? $material->getUnit()
                        : null,
                ))
                ->setFormTypeOption('choice_translation_domain', false),
            MoneyField::new('unitPrice', 'Prix par unité')
                ->setCurrency('EUR')
                ->setStoredAsCents(false)
                ->setNumDecimals(1)
                ->setFormTypeOption('attr', ['step' => '0.1', 'min' => 0, 'max' => 9999.9]),
        ];
    }
}
