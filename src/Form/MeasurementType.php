<?php

namespace App\Form;

use App\Entity\Measurement;
use App\Entity\Photo;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MeasurementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $unitSystem = $options['unit_system'];
        $lengthUnitLabel = $unitSystem === 'imperial' ? 'ft' : 'm';

        $workChoices = $options['is_exterior']
            ? [
                'Terrasse (bois / dalle / béton)' => 'terrasse',
                'Allée / Cour / Pavage' => 'allee_pavage',
                'Façade / Pignon' => 'facade',
                'Clôture / Muret' => 'cloture',
                'Toiture / Couverture' => 'toiture',
                'Garde-corps / Bordure' => 'garde_corps',
            ]
            : [
                'Mur / Cloison' => 'mur_cloison',
                'Sol (parquet / carrelage)' => 'sol_interieur',
                'Plafond / Faux-plafond' => 'plafond',
                'Plinthes / Moulures' => 'plinthes',
                'Escalier / Trémie' => 'escalier',
            ];

        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom de la cote',
                'attr' => ['placeholder' => 'Ex: Terrasse Sud, Mur Salon...'],
            ])
           ->add('wallType', ChoiceType::class, [
                'label' => 'Type d\'ouvrage',
                'required' => true,
                'placeholder' => 'Choisir un type d\'ouvrage...',
                'choices' => $workChoices,
            ])
            ->add('supportCondition', ChoiceType::class, [
                'label' => 'État du support',
                'required' => true,
                'data' => 'bon',
                'choices' => [
                    'Neuf / Brut' => 'neuf',
                    'Bon état' => 'bon',
                    'À préparer' => 'a_preparer',
                    'Dégradé / À déposer' => 'degrade',
                ],
            ])
            ->add('surfaceCategory', ChoiceType::class, [
                'label' => 'Mode de calcul',
                'choices' => [
                    'Horizontal (Longueur × Largeur) — Terrasse, Sol, Plafond' => Measurement::CATEGORY_HORIZONTAL,
                    'Vertical (Largeur × Hauteur) — Mur, Façade, Clôture' => Measurement::CATEGORY_VERTICAL,
                    'Linéaire (Longueur seule) — Plinthe, Garde-corps' => Measurement::CATEGORY_LINEAR,
                ],
                'attr' => ['data-category-selector' => 'true'],
            ])
            ->add('length', NumberType::class, [
                'label' => sprintf('Longueur (%s)', $lengthUnitLabel),
                'required' => false,
                'html5' => true,
                'scale' => 2,
                'invalid_message' => 'Veuillez saisir un nombre valide.',
                'attr' => ['step' => '0.01', 'min' => '0.01', 'data-field' => 'length'],
            ])
            ->add('width', NumberType::class, [
                'label' => sprintf('Largeur (%s)', $lengthUnitLabel),
                'required' => false,
                'html5' => true,
                'scale' => 2,
                'invalid_message' => 'Veuillez saisir un nombre valide.',
                'attr' => ['step' => '0.01', 'min' => '0.01', 'data-field' => 'width'],
            ])
            ->add('height', NumberType::class, [
                'label' => sprintf('Hauteur (%s)', $lengthUnitLabel),
                'required' => false,
                'html5' => true,
                'scale' => 2,
                'invalid_message' => 'Veuillez saisir un nombre valide.',
                'attr' => ['step' => '0.01', 'min' => '0.01', 'data-field' => 'height'],
            ])
            ->add('specificities', TextareaType::class, [
                'label' => 'Spécificités / Contraintes',
                'required' => false,
                'attr' => ['rows' => 2, 'placeholder' => 'Ex: Pente 2%, découpes autour d\'un poteau...'],
            ])
            ->add('photo', EntityType::class, [
                'class' => Photo::class,
                'choices' => $options['photos'],
                'choice_label' => static fn (Photo $photo) => basename((string) $photo->getFilePath()),
                'required' => false,
                'placeholder' => 'Aucune photo associée',
                'label' => 'Photo du chantier',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([    
            'data_class' => Measurement::class,
            'photos' => [],
            'unit_system' => 'metric',
            'is_exterior' => false,
        ]);

        $resolver->setAllowedTypes('unit_system', 'string');
        $resolver->setAllowedTypes('is_exterior', 'bool');
    }
}