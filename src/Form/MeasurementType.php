<?php

namespace App\Form;

use App\Entity\Measurement;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\GreaterThan;
use Symfony\Component\Validator\Constraints\LessThanOrEqual;
use Symfony\Component\Validator\Constraints\NotBlank;

class MeasurementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom de la cote',
                'constraints' => [new NotBlank(message: 'Donnez un nom à cette cote.')],
            ])
            ->add('wallType', ChoiceType::class, [
                'label' => 'Type de mur',
                'choices' => ['Mur intérieur' => 'interior', 'Mur extérieur' => 'exterior', 'Plafond' => 'ceiling', 'Sol' => 'floor'],
                'placeholder' => 'Sélectionner',
                'constraints' => [new NotBlank(message: 'Sélectionnez un type de mur.')],
            ])
            ->add('supportCondition', ChoiceType::class, [
                'label' => 'État du support',
                'choices' => ['Neuf / sain' => 'new', 'Bon état' => 'good', 'À préparer' => 'to_prepare', 'Dégradé' => 'damaged'],
                'placeholder' => 'Sélectionner',
                'constraints' => [new NotBlank(message: 'Sélectionnez l’état du support.')],
            ])
            ->add('specificities', TextareaType::class, [
                'label' => 'Spécificités',
                'required' => false,
                'empty_data' => '',
                'attr' => ['rows' => 3, 'placeholder' => 'Angles, ouvertures, contraintes particulières...'],
            ])
            ->add('width', NumberType::class, [
                'label' => 'Largeur (m)',
                'scale' => 1,
                'attr' => ['step' => '0.1', 'min' => 0.1, 'max' => 9999.9],
                'constraints' => [
                    new GreaterThan(value: 0, message: 'La largeur doit être supérieure à 0.'),
                    new LessThanOrEqual(value: 9999.9, message: 'La largeur ne peut pas dépasser 9999,9 m.'),
                ],
            ])
            ->add('height', NumberType::class, [
                'label' => 'Hauteur (m)',
                'scale' => 1,
                'attr' => ['step' => '0.1', 'min' => 0.1, 'max' => 9999.9],
                'constraints' => [
                    new GreaterThan(value: 0, message: 'La hauteur doit être supérieure à 0.'),
                    new LessThanOrEqual(value: 9999.9, message: 'La hauteur ne peut pas dépasser 9999,9 m.'),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Measurement::class,
        ]);
    }
}
