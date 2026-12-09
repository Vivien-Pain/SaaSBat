<?php

namespace App\Controller\Admin;

use App\Entity\User;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Validator\Constraints\NotBlank;

class UserCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm(),
            TextField::new('name', 'Nom complet'),
            EmailField::new('email', 'Adresse email'),
            ChoiceField::new('roles', 'Rôles')
                ->onlyOnForms()
                ->setChoices([
                    'Artisan' => 'ROLE_USER',
                    'Administrateur' => 'ROLE_ADMIN',
                ])
                ->allowMultipleChoices(),
            AssociationField::new('company', 'Entreprise'),
            ArrayField::new('roles', 'Rôles')->hideOnForm(),
            TextField::new('plainPassword', 'Nouveau mot de passe')
                ->onlyOnForms()
                ->setRequired(Crud::PAGE_NEW === $pageName)
                ->setFormType(PasswordType::class)
                ->setFormTypeOption('mapped', false)
                ->setFormTypeOption('hash_property_path', 'password')
                ->setFormTypeOption(
                    'constraints',
                    Crud::PAGE_NEW === $pageName ? [new NotBlank(message: 'Le mot de passe est obligatoire.')] : [],
                ),
        ];
    }
}
