<?php

namespace App\Controller\Admin;

use App\Entity\Kit;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class KitCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Kit::class;
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm(),
            TextField::new('name', 'Nom du kit'),
            NumberField::new('laborTime', 'Temps de pose (heures / m²)')
                ->setNumDecimals(3),
            AssociationField::new('kitMaterials', 'Composition')
                ->onlyOnDetail(),
        ];
    }
}
