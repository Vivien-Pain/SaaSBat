<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\PositiveOrZero;
use Symfony\Component\Validator\Constraints\Regex;

class ProfileFormType extends AbstractType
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
                    new NotBlank(message: 'Veuillez entrer votre adresse email'),
                    new Email(message: 'Veuillez entrer une adresse email valide.'),
                ],
            ])
            ->add('locale', ChoiceType::class, [
                'label' => 'Langue de l’interface',
                'choices' => [
                    'Français' => 'fr',
                    'English' => 'en',
                    'Español' => 'es',
                ],
            ])
            ->add('unitSystem', ChoiceType::class, [
                'label' => 'Système d’unités',
                'choices' => [
                    'Métrique' => 'metric',
                    'Impérial' => 'imperial',
                ],
            ])
            ->add('companyName', TextType::class, [
                'label' => 'Raison sociale',
                'property_path' => 'company.name',
                'constraints' => [
                    new NotBlank(message: 'Veuillez entrer la raison sociale de votre entreprise.'),
                ],
            ])
            ->add('companySiret', TextType::class, [
                'label' => 'SIRET (14 chiffres)',
                'property_path' => 'company.siret',
                'attr' => ['inputmode' => 'numeric', 'maxlength' => 14],
                'constraints' => [
                    new NotBlank(message: 'Veuillez entrer le SIRET de votre entreprise.'),
                    new Regex(
                        pattern: '/^\d{14}$/',
                        message: 'Le SIRET doit comporter exactement 14 chiffres.',
                    ),
                ],
            ])
            ->add('companyAddress', TextareaType::class, [
                'label' => 'Adresse de l’entreprise',
                'property_path' => 'company.address',
                'attr' => ['rows' => 3],
                'constraints' => [
                    new NotBlank(message: 'Veuillez entrer l’adresse de votre entreprise.'),
                ],
            ])
            ->add('companyHourlyRate', NumberType::class, [
                'label' => 'Taux horaire de main-d’œuvre (€/h)',
                'property_path' => 'company.hourlyRate',
                'required' => false,
                'scale' => 2,
                'attr' => ['min' => 0, 'step' => '0.01'],
                'constraints' => [
                    new PositiveOrZero(message: 'Le taux horaire doit être positif ou nul.'),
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
