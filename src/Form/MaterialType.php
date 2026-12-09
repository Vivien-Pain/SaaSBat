<?php

namespace App\Form;

use App\Entity\Material;
use App\Service\UnitCatalog;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\LessThanOrEqual;
use Symfony\Component\Validator\Constraints\PositiveOrZero;

final class MaterialType extends AbstractType
{
    public function __construct(private readonly UnitCatalog $unitCatalog)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom du matériau',
            ])
            ->add('unit', ChoiceType::class, [
                'label' => 'Unité',
                'choices' => $this->unitCatalog->choices($options['locale']),
                'choice_translation_domain' => false,
                'placeholder' => 'Sélectionner',
            ])
            ->add('unitPrice', NumberType::class, [
                'label' => 'Prix par unité (€)',
                'scale' => 1,
                'attr' => ['step' => '0.1', 'min' => 0, 'max' => 9999.9],
                'constraints' => [
                    new PositiveOrZero(message: 'Le prix unitaire ne peut pas être négatif.'),
                    new LessThanOrEqual(value: 9999.9, message: 'Le prix unitaire ne peut pas dépasser 9999,9 €.'),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Material::class,
            'locale' => 'fr',
        ]);
        $resolver->setAllowedTypes('locale', 'string');
    }

    public function getBlockPrefix(): string
    {
        return 'form';
    }
}
