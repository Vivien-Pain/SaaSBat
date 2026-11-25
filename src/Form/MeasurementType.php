<?php

namespace App\Form;

use App\Entity\Measurement;
use App\Entity\Photo;
use App\Service\UnitCatalog;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\CallbackTransformer;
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
        $unitSystem = $options['unit_system'];
        $lengthUnit = 'imperial' === $unitSystem ? 'ft' : 'm';
        $maximumLength = UnitCatalog::convert(9999.9, 'length', 'metric', $unitSystem);
        $minimumLength = UnitCatalog::convert(0.1, 'length', 'metric', $unitSystem);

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
            ->add('photo', EntityType::class, [
                'class' => Photo::class,
                'choices' => $options['photos'],
                'choice_label' => static fn (Photo $photo): string => basename((string) $photo->getFilePath()),
                'label' => 'Photo associée',
                'placeholder' => 'Aucune photo',
                'required' => false,
            ])
            ->add('width', NumberType::class, [
                'label' => sprintf('Largeur (%s)', $lengthUnit),
                'scale' => 'imperial' === $unitSystem ? 2 : 1,
                'attr' => ['step' => 'imperial' === $unitSystem ? '0.01' : '0.1', 'min' => $minimumLength, 'max' => $maximumLength],
                'constraints' => [
                    new GreaterThan(value: 0, message: 'La largeur doit être supérieure à 0.'),
                    new LessThanOrEqual(value: $maximumLength, message: 'La largeur ne peut pas dépasser la limite autorisée.'),
                ],
            ])
            ->add('height', NumberType::class, [
                'label' => sprintf('Hauteur (%s)', $lengthUnit),
                'scale' => 'imperial' === $unitSystem ? 2 : 1,
                'attr' => ['step' => 'imperial' === $unitSystem ? '0.01' : '0.1', 'min' => $minimumLength, 'max' => $maximumLength],
                'constraints' => [
                    new GreaterThan(value: 0, message: 'La hauteur doit être supérieure à 0.'),
                    new LessThanOrEqual(value: $maximumLength, message: 'La hauteur ne peut pas dépasser la limite autorisée.'),
                ],
            ])
        ;

        foreach (['width', 'height'] as $field) {
            $builder->get($field)->addModelTransformer(new CallbackTransformer(
                static fn (?float $meters): ?float => null === $meters
                    ? null
                    : UnitCatalog::convert($meters, 'length', 'metric', $unitSystem),
                static fn (?float $value): ?float => null === $value
                    ? null
                    : UnitCatalog::convert($value, 'length', $unitSystem, 'metric'),
            ));
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Measurement::class,
            'unit_system' => 'metric',
            'photos' => [],
        ]);
        $resolver->setAllowedValues('unit_system', ['metric', 'imperial']);
        $resolver->setAllowedTypes('photos', 'array');
    }
}
