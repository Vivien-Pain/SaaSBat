<?php

namespace App\Controller\Admin;

use App\Entity\Material;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class MaterialCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Material::class;
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm(),
            TextField::new('name', 'Nom du matériau'),
            TextField::new('unit', 'Unité (kg, sac, L, unité...)'),
            MoneyField::new('unitPrice', 'Prix par unité')
                ->setCurrency('EUR')
                ->setStoredAsCents(false)
                ->setNumDecimals(1)
                ->setFormTypeOption('attr', ['step' => '0.1', 'min' => 0, 'max' => 9999.9]),
        ];
    }
}
