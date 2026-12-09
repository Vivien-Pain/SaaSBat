<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\IsTrue;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class RegistrationFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', null, [
                'label' => 'Nom complet',
                'constraints' => [
                    new NotBlank(message: 'Veuillez entrer votre nom'),
                ],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Adresse email',
                'constraints' => [
                    new NotBlank(message: 'Veuillez entrer votre adresse email.'),
                    new Email(message: 'Veuillez entrer une adresse email valide.'),
                    new Length(max: 180, maxMessage: 'L’adresse email ne peut pas dépasser {{ limit }} caractères.'),
                ],
            ])
            ->add('companyName', null, [
                'mapped' => false,
                'label' => 'Nom de l\'entreprise',
                'constraints' => [
                    new NotBlank(message: 'Veuillez entrer le nom de l\'entreprise'),
                ],
            ])
            ->add('siret', null, [
                'mapped' => false,
                'label' => 'Numéro SIRET (14 chiffres)',
                'constraints' => [
                    new NotBlank(message: 'Le numéro SIRET est obligatoire'),
                    new Length(
                        min: 14,
                        max: 14,
                        exactMessage: 'Le numéro SIRET doit comporter exactement 14 chiffres',
                    ),
                ],
            ])
            ->add('agreeTerms', CheckboxType::class, [
                'mapped' => false,
                'label' => 'Accepter les conditions d\'utilisation',
                'constraints' => [
                    new IsTrue(message: 'Vous devez accepter nos conditions d\'utilisation.'),
                ],
            ])
            ->add('plainPassword', PasswordType::class, [
                'mapped' => false,
                'label' => 'Mot de passe',
                'attr' => ['autocomplete' => 'new-password'],
                'constraints' => [
                    new NotBlank(message: 'Veuillez entrer un mot de passe'),
                    new Length(
                        min: 6,
                        minMessage: 'Votre mot de passe doit comporter au moins {{ limit }} caractères',
                        max: 4096,
                    ),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }
}
