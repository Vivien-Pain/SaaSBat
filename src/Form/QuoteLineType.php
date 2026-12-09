<?php

namespace App\Form;

use App\Entity\Kit;
use App\Entity\Measurement;
use App\Entity\Project;
use App\Entity\QuoteLine;
use App\Entity\User;
use App\Repository\KitRepository;
use App\Repository\MeasurementRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Range;

final class QuoteLineType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('measurement', EntityType::class, [
                'class' => Measurement::class,
                'label' => 'Cote surfacique',
                'placeholder' => 'Choisir une cote',
                'query_builder' => static fn (MeasurementRepository $repository) => $repository->createQueryBuilder('measurement')
                    ->join('measurement.zone', 'zone')
                    ->andWhere('zone.project = :project')
                    ->andWhere('measurement.surfaceCategory IN (:categories)')
                    ->setParameter('project', $options['project'])
                    ->setParameter('categories', [Measurement::CATEGORY_VERTICAL, Measurement::CATEGORY_HORIZONTAL])
                    ->orderBy('zone.name', 'ASC')
                    ->addOrderBy('measurement.name', 'ASC'),
                'choice_label' => static fn (Measurement $measurement): string => sprintf(
                    '%s — %s m²',
                    $measurement->getName(),
                    number_format($measurement->getCalculatedArea(), 2, ',', ' '),
                ),
            ])
            ->add('kit', EntityType::class, [
                'class' => Kit::class,
                'label' => 'Kit',
                'placeholder' => 'Choisir un kit',
                'query_builder' => static fn (KitRepository $repository) => $repository->createQueryBuilder('kit')
                    ->andWhere('kit.user = :user')
                    ->setParameter('user', $options['user'])
                    ->orderBy('kit.name', 'ASC'),
                'choice_label' => static fn (Kit $kit): string => $kit->getName() ?? '',
            ])
            ->add('clientLabel', TextType::class, [
                'label' => 'Libellé du devis',
                'required' => false,
                'empty_data' => '',
                'constraints' => [
                    new Length(max: 255, maxMessage: 'Le libellé ne peut pas dépasser {{ limit }} caractères.'),
                ],
            ])
            ->add('vatRate', NumberType::class, [
                'label' => 'Taux de TVA (%)',
                'scale' => 2,
                'attr' => ['min' => 0, 'max' => 100, 'step' => '0.01'],
                'constraints' => [
                    new NotBlank(message: 'Veuillez saisir le taux de TVA applicable.'),
                    new Range(min: 0, max: 100, notInRangeMessage: 'Le taux de TVA doit être compris entre 0 et 100 %.'),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => QuoteLine::class,
        ]);
        $resolver->setRequired(['project', 'user']);
        $resolver->setAllowedTypes('project', Project::class);
        $resolver->setAllowedTypes('user', User::class);
    }
}
