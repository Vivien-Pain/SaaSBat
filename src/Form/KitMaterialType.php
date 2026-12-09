<?php

namespace App\Form;

use App\Entity\KitMaterial;
use App\Entity\Material;
use App\Entity\User;
use App\Repository\MaterialRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\LessThanOrEqual;
use Symfony\Component\Validator\Constraints\Positive;

final class KitMaterialType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var User $user */
        $user = $options['user'];

        $builder
            ->add('material', EntityType::class, [
                'class' => Material::class,
                'label' => 'Matériau',
                'choice_label' => 'name',
                'placeholder' => 'Sélectionner',
                'query_builder' => static fn (MaterialRepository $repository) => $repository->createQueryBuilder('m')
                    ->andWhere('m.user = :user')
                    ->setParameter('user', $user)
                    ->orderBy('m.name', 'ASC'),
            ])
            ->add('quantity', NumberType::class, [
                'label' => 'Quantité par m²',
                'scale' => 1,
                'attr' => ['step' => '0.1', 'min' => 0.1, 'max' => 9999.9],
                'constraints' => [
                    new Positive(message: 'La quantité par m² doit être supérieure à zéro.'),
                    new LessThanOrEqual(value: 9999.9, message: 'La quantité par m² ne peut pas dépasser 9999,9.'),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => KitMaterial::class,
            'user' => null,
        ]);
        $resolver->setAllowedTypes('user', User::class);
    }

    public function getBlockPrefix(): string
    {
        return 'form';
    }
}
