<?php

namespace App\Controller;

use App\Entity\Kit;
use App\Entity\KitMaterial;
use App\Entity\Material;
use App\Entity\User;
use App\Repository\KitRepository;
use App\Repository\MaterialRepository;
use App\Service\UnitCatalog;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints\LessThanOrEqual;
use Symfony\Component\Validator\Constraints\Positive;
use Symfony\Component\Validator\Constraints\PositiveOrZero;

final class KitController extends AbstractController
{
    #[Route('/kits', name: 'app_kits', methods: ['GET'])]
    public function index(
        Request $request,
        KitRepository $kitRepository,
        MaterialRepository $materialRepository,
    ): Response {
        $user = $this->currentArtisan();
        $search = trim($request->query->getString('q'));
        $materialsQuery = $materialRepository->createQueryBuilder('m')
            ->andWhere('m.user = :user')
            ->setParameter('user', $user)
            ->orderBy('m.name', 'ASC');
        $kitsQuery = $kitRepository->createQueryBuilder('k')
            ->leftJoin('k.kitMaterials', 'km')
            ->leftJoin('km.material', 'm')
            ->addSelect('km', 'm')
            ->distinct()
            ->andWhere('k.user = :user')
            ->setParameter('user', $user)
            ->orderBy('k.name', 'ASC');

        if ('' !== $search) {
            $materialsQuery
                ->andWhere('LOWER(m.name) LIKE LOWER(:search)')
                ->setParameter('search', '%'.$search.'%');
            $kitsQuery
                ->andWhere('(LOWER(k.name) LIKE LOWER(:search) OR (m.user = :user AND LOWER(m.name) LIKE LOWER(:search)))')
                ->setParameter('search', '%'.$search.'%');
        }

        $kits = $kitsQuery->getQuery()->getResult();
        $kitMaterials = [];
        foreach ($kits as $kit) {
            $kitMaterials[$kit->getId()] = $kit->getKitMaterials()->filter(
                static fn (KitMaterial $kitMaterial): bool => $kitMaterial->getMaterial()?->getUser()?->getId() === $user->getId(),
            );
        }

        return $this->render('kit/index.html.twig', [
            'kits' => $kits,
            'kitMaterials' => $kitMaterials,
            'materials' => $materialsQuery->getQuery()->getResult(),
            'user' => $user,
            'search' => $search,
        ]);
    }

    #[Route('/kits/nouveau', name: 'app_kit_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->currentArtisan();
        $kit = (new Kit())->setUser($user);
        $form = $this->createFormBuilder($kit)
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
            ])
            ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($kit);
            $entityManager->flush();
            $this->addFlash('success', 'Le kit a bien été créé.');

            return $this->redirectToRoute('app_kits');
        }

        return $this->render('kit/form.html.twig', [
            'form' => $form,
            'formTitle' => 'Créer un kit',
            'formIntro' => 'Définissez le nom et le temps de pose de votre kit.',
            'submitLabel' => 'Créer le kit',
        ]);
    }

    #[Route('/kits/materiaux/nouveau', name: 'app_kit_material_new', methods: ['GET', 'POST'])]
    public function newMaterial(
        Request $request,
        EntityManagerInterface $entityManager,
        UnitCatalog $unitCatalog,
    ): Response {
        $user = $this->currentArtisan();
        $material = (new Material())->setUser($user);
        $form = $this->createFormBuilder($material)
            ->add('name', TextType::class, [
                'label' => 'Nom du matériau',
            ])
            ->add('unit', ChoiceType::class, [
                'label' => 'Unité',
                'choices' => $unitCatalog->choices($request->getLocale()),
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
            ])
            ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($material);
            $entityManager->flush();
            $this->addFlash('success', 'Le matériau a bien été créé.');

            return $this->redirectToRoute('app_kits');
        }

        return $this->render('kit/form.html.twig', [
            'form' => $form,
            'formTitle' => 'Créer un matériau',
            'formIntro' => 'Ajoutez un matériau à votre catalogue personnel.',
            'submitLabel' => 'Créer le matériau',
        ]);
    }

    #[Route('/kits/{id}/composition/nouveau', name: 'app_kit_composition_new', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function addComposition(
        Kit $kit,
        Request $request,
        EntityManagerInterface $entityManager,
        MaterialRepository $materialRepository,
    ): Response {
        $user = $this->currentArtisan();
        if ($kit->getUser()?->getId() !== $user->getId()) {
            throw $this->createNotFoundException();
        }

        $kitMaterial = (new KitMaterial())->setKit($kit);
        $form = $this->createFormBuilder($kitMaterial)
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
            ])
            ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $kit->addKitMaterial($kitMaterial);
            $entityManager->persist($kitMaterial);
            $entityManager->flush();
            $this->addFlash('success', 'Le matériau a bien été ajouté au kit.');

            return $this->redirectToRoute('app_kits');
        }

        return $this->render('kit/form.html.twig', [
            'form' => $form,
            'formTitle' => 'Ajouter un matériau au kit',
            'formIntro' => $kit->getName(),
            'submitLabel' => 'Ajouter au kit',
            'relatedPath' => $this->generateUrl('app_kit_material_new'),
            'relatedLabel' => 'Créer un matériau',
        ]);
    }

    private function currentArtisan(): User
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }
}
