<?php

namespace App\Form;

use App\Entity\Kit;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\LessThanOrEqual;
use Symfony\Component\Validator\Constraints\PositiveOrZero;

final class KitType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom du kit',
            ])
            ->add('laborTime', NumberType::class, [
                'label' => 'Temps de pose (heures / m²)',
                'scale' => 1,
                'attr' => ['step' => '0.1', 'min' => 0, 'max' => 9999.9],
                'constraints' => [
                    new PositiveOrZero(message: 'Le temps de pose ne peut pas être négatif.'),
                    new LessThanOrEqual(value: 9999.9, message: 'Le temps de pose ne peut pas dépasser 9999,9.'),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Kit::class]);
    }

    public function getBlockPrefix(): string
    {
        return 'form';
    }
}
