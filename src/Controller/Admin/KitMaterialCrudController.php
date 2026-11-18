<?php

namespace App\Controller\Admin;

use App\Entity\KitMaterial;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;

class KitMaterialCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return KitMaterial::class;
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm(),
            AssociationField::new('kit', 'Kit'),
            AssociationField::new('material', 'Matériau'),
            NumberField::new('quantity', 'Quantité par m²')
                ->setNumDecimals(1)
                ->setFormTypeOption('attr', ['step' => '0.1', 'min' => 0.1, 'max' => 9999.9]),
        ];
    }
}
