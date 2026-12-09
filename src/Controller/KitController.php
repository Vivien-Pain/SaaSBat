<?php

namespace App\Controller;

use App\Controller\Trait\UserContextTrait;
use App\Entity\Kit;
use App\Entity\KitMaterial;
use App\Entity\Material;
use App\Entity\QuoteLine;
use App\Form\KitMaterialType;
use App\Form\KitType;
use App\Form\MaterialType;
use App\Repository\KitRepository;
use App\Repository\MaterialRepository;
use App\Security\Voter\KitVoter;
use App\Security\Voter\MaterialVoter;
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
    use UserContextTrait;

    private const PAGE_SIZE = 20;

    #[Route('/kits', name: 'app_kits', methods: ['GET'])]
    public function index(
        Request $request,
        KitRepository $kitRepository,
        MaterialRepository $materialRepository,
    ): Response {
        $user = $this->currentArtisan();
        $search = trim($request->query->getString('q'));
        $materialsPage = max(1, $request->query->getInt('materialsPage', 1));
        $kitsPage = max(1, $request->query->getInt('kitsPage', 1));

        $materials = $materialRepository->findByUserAndSearch($user, $search, $materialsPage, self::PAGE_SIZE);
        $kits = $kitRepository->findByUserAndSearch($user, $search, $kitsPage, self::PAGE_SIZE);
        $materialsPageCount = max(1, (int) ceil(count($materials) / self::PAGE_SIZE));
        $kitsPageCount = max(1, (int) ceil(count($kits) / self::PAGE_SIZE));
        if ($materialsPage > $materialsPageCount) {
            $materialsPage = $materialsPageCount;
            $materials = $materialRepository->findByUserAndSearch($user, $search, $materialsPage, self::PAGE_SIZE);
        }
        if ($kitsPage > $kitsPageCount) {
            $kitsPage = $kitsPageCount;
            $kits = $kitRepository->findByUserAndSearch($user, $search, $kitsPage, self::PAGE_SIZE);
        }
        $kitMaterials = [];
        foreach ($kits as $kit) {
            $kitMaterials[$kit->getId()] = $kit->getKitMaterials()->filter(
                static fn (KitMaterial $km): bool => $km->getMaterial()?->getUser()?->getId() === $user->getId(),
            );
        }

        $unitSystem = $user->getUnitSystem();
        $hourlyRate = $user->getCompany()?->getHourlyRate();
        $kitCosts = [];
        $invalidKits = [];
        foreach ($kits as $kit) {
            if (!$kit->hasValidMaterialOwnership()) {
                $kitCosts[$kit->getId()] = null;
                $invalidKits[] = $kit->getName();

                continue;
            }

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
            'invalidKits' => $invalidKits,
            'materials' => $materials,
            'user' => $user,
            'search' => $search,
            'materialsPage' => $materialsPage,
            'materialsPageCount' => $materialsPageCount,
            'kitsPage' => $kitsPage,
            'kitsPageCount' => $kitsPageCount,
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

    #[Route('/kits/{id}/modifier', name: 'app_kit_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    #[IsGranted(KitVoter::EDIT, subject: 'kit')]
    public function edit(Kit $kit, Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(KitType::class, $kit);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Le kit a bien été modifié.');

            return $this->redirectToRoute('app_kits');
        }

        return $this->render('kit/form.html.twig', [
            'form' => $form,
            'formTitle' => 'Modifier un kit',
            'formIntro' => 'Mettez à jour le nom et le temps de pose de votre kit.',
            'submitLabel' => 'Enregistrer',
        ]);
    }

    #[Route('/kits/{id}/supprimer', name: 'app_kit_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted(KitVoter::EDIT, subject: 'kit')]
    public function delete(Kit $kit, Request $request, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('delete_kit_'.$kit->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }

        if (null !== $entityManager->getRepository(QuoteLine::class)->findOneBy(['kit' => $kit])) {
            $this->addFlash('error', 'Ce kit est utilisé dans un devis et ne peut pas être supprimé.');

            return $this->redirectToRoute('app_kits');
        }

        $entityManager->remove($kit);
        $entityManager->flush();
        $this->addFlash('success', 'Le kit a bien été supprimé.');

        return $this->redirectToRoute('app_kits');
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
    #[IsGranted(MaterialVoter::EDIT, subject: 'material')]
    public function editMaterial(Material $material, Request $request, EntityManagerInterface $entityManager): Response
    {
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

    #[Route('/kits/materiaux/{id}/supprimer', name: 'app_kit_material_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted(MaterialVoter::EDIT, subject: 'material')]
    public function deleteMaterial(Material $material, Request $request, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('delete_material_'.$material->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }

        if (!$material->getKitMaterials()->isEmpty()) {
            $this->addFlash('error', 'Ce matériau est utilisé dans un kit et ne peut pas être supprimé.');

            return $this->redirectToRoute('app_kits');
        }

        $entityManager->remove($material);
        $entityManager->flush();
        $this->addFlash('success', 'Le matériau a bien été supprimé.');

        return $this->redirectToRoute('app_kits');
    }

    #[Route('/kits/{id}/composition/nouveau', name: 'app_kit_composition_new', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    #[IsGranted(KitVoter::EDIT, subject: 'kit')]
    public function addComposition(Kit $kit, Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->currentArtisan();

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
}
