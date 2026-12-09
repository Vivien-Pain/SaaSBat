<?php

namespace App\Controller;

use App\Entity\Kit;
use App\Entity\KitMaterial;
use App\Entity\Material;
use App\Entity\User;
use App\Form\KitMaterialType;
use App\Form\KitType;
use App\Form\MaterialType;
use App\Repository\KitRepository;
use App\Repository\MaterialRepository;
use App\Service\UnitCatalog;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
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
                static fn (KitMaterial $km): bool => $km->getMaterial()?->getUser()?->getId() === $user->getId(),
            );
        }

        $unitSystem = $user->getUnitSystem();
        $hourlyRate = $user->getCompany()?->getHourlyRate();
        $kitCosts = [];
        foreach ($kits as $kit) {
            $materialsCost = UnitCatalog::convertUnitPrice(
                $kit->getMaterialCostPerArea(),
                'area',
                'metric',
                $unitSystem,
            );
            $laborCost = null === $hourlyRate
                ? null
                : UnitCatalog::convertUnitPrice(
                    $kit->getLaborCostPerArea($hourlyRate),
                    'area',
                    'metric',
                    $unitSystem,
                );

            $kitCosts[$kit->getId()] = [
                'materials' => $materialsCost,
                'labor' => $laborCost,
                'total' => null === $laborCost ? null : round($materialsCost + $laborCost, 2),
            ];
        }

        return $this->render('kit/index.html.twig', [
            'kits' => $kits,
            'kitMaterials' => $kitMaterials,
            'kitCosts' => $kitCosts,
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
        $form = $this->createForm(KitType::class, $kit);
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
    public function newMaterial(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->currentArtisan();
        $material = (new Material())->setUser($user);
        $form = $this->createForm(MaterialType::class, $material, [
            'locale' => $request->getLocale(),
        ]);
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

    #[Route('/kits/materiaux/{id}/modifier', name: 'app_kit_material_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function editMaterial(Material $material, Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->currentArtisan();
        if ($material->getUser() !== $user) {
            throw $this->createAccessDeniedException();
        }

        $form = $this->createForm(MaterialType::class, $material, [
            'locale' => $request->getLocale(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Le matériau a bien été modifié.');

            return $this->redirectToRoute('app_kits');
        }

        return $this->render('kit/form.html.twig', [
            'form' => $form,
            'formTitle' => 'Modifier le matériau',
            'formIntro' => 'Mettez à jour les informations et le tarif de ce matériau.',
            'submitLabel' => 'Enregistrer',
        ]);
    }

    #[Route('/kits/{id}/composition/nouveau', name: 'app_kit_composition_new', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function addComposition(Kit $kit, Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->currentArtisan();
        if ($kit->getUser()?->getId() !== $user->getId()) {
            throw $this->createNotFoundException();
        }

        $kitMaterial = (new KitMaterial())->setKit($kit);
        $form = $this->createForm(KitMaterialType::class, $kitMaterial, ['user' => $user]);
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
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }
}