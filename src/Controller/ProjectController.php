<?php

namespace App\Controller;

use App\Controller\Trait\UserContextTrait;
use App\Entity\Measurement;
use App\Entity\Photo;
use App\Entity\Project;
use App\Form\MeasurementType;
use App\Form\PhotoUploadType;
use App\Form\ProjectType;
use App\Form\ZoneType;
use App\Repository\ProjectRepository;
use App\Repository\QuoteLineRepository;
use App\Repository\QuoteRepository;
use App\Security\Voter\ProjectVoter;
use App\Service\PhotoSanitizationException;
use App\Service\PhotoSanitizer;
use App\Service\UnitCatalog;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

#[IsGranted('ROLE_USER')]
final class ProjectController extends AbstractController
{
    use UserContextTrait;

    private const PROJECT_STATUSES = ['draft', 'in_progress', 'sent', 'completed'];
    private const PAGE_SIZE = 20;

    #[Route('/chantiers', name: 'app_projects', methods: ['GET'])]
    public function index(Request $request, ProjectRepository $projectRepository): Response
    {
        $user = $this->currentUserWithCompany();
        $search = trim($request->query->getString('q'));
        $status = $request->query->getString('status');

        if ('' === $status) {
            $status = $request->query->getBoolean('show_completed') ? 'all' : 'active';
        }
        if (!in_array($status, ['active', 'all', ...self::PROJECT_STATUSES], true)) {
            throw $this->createNotFoundException('Cet état de chantier n’existe pas.');
        }

        $page = max(1, $request->query->getInt('page', 1));
        $projects = $projectRepository->findByCompanyAndFilters($user->getCompany(), $status, $search, $page, self::PAGE_SIZE);
        $pageCount = max(1, (int) ceil(count($projects) / self::PAGE_SIZE));
        if ($page > $pageCount) {
            $page = $pageCount;
            $projects = $projectRepository->findByCompanyAndFilters($user->getCompany(), $status, $search, $page, self::PAGE_SIZE);
        }

        return $this->render('home/project_index.html.twig', [
            'projects' => $projects,
            'page' => $page,
            'pageCount' => $pageCount,
            'search' => $search,
            'status' => $status,
        ]);
    }

    #[Route('/chantiers/{id}', name: 'app_project_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[IsGranted(ProjectVoter::VIEW, subject: 'project')]
    public function show(Project $project, QuoteRepository $quoteRepository): Response
    {
        return $this->render('home/project_show.html.twig', [
            'project' => $project,
            'quotes' => $quoteRepository->findBy(['project' => $project], ['createdAt' => 'DESC']),
            'zoneForm' => $this->createForm(ZoneType::class, null, [
                'action' => $this->generateUrl('app_project_zone_new', ['id' => $project->getId()]),
            ])->createView(),
            'photoForm' => $this->createForm(PhotoUploadType::class, null, [
                'action' => $this->generateUrl('app_project_photo_upload', ['id' => $project->getId()]),
            ])->createView(),
        ]);
    }

    #[Route('/chantiers/{id}/statut', name: 'app_project_status_update', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted(ProjectVoter::EDIT, subject: 'project')]
    public function updateStatus(Project $project, Request $request, EntityManagerInterface $entityManager): Response
    {
        $status = $request->request->getString('status');

        if (!$this->isCsrfTokenValid('update_project_status_'.$project->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }

        if (!in_array($status, self::PROJECT_STATUSES, true)) {
            $this->addFlash('error', 'Cet état de chantier n’est pas valide.');

            return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
        }

        $project->setStatus($status);
        $entityManager->flush();
        $this->addFlash('success', 'L’état du chantier a bien été mis à jour.');

        return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
    }

    #[Route('/chantiers/nouveau', name: 'app_project_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->currentUserWithCompany();
        $project = new Project();
        $form = $this->createForm(ProjectType::class, $project, [
            'company' => $user->getCompany(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $project->setStatus('draft');
            $entityManager->persist($project);
            $entityManager->flush();

            $this->addFlash('success', 'Le chantier a bien été créé.');

            return $this->redirectToRoute('app_projects');
        }

        return $this->render('home/project_new.html.twig', ['form' => $form, 'isEdit' => false]);
    }

    #[Route('/chantiers/{id}/modifier', name: 'app_project_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    #[IsGranted(ProjectVoter::EDIT, subject: 'project')]
    public function edit(Project $project, Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ProjectType::class, $project, [
            'company' => $this->currentUserWithCompany()->getCompany(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Le chantier a bien été modifié.');

            return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
        }

        return $this->render('home/project_new.html.twig', [
            'form' => $form,
            'isEdit' => true,
            'project' => $project,
        ]);
    }

    #[Route('/chantiers/{id}/supprimer', name: 'app_project_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted(ProjectVoter::EDIT, subject: 'project')]
    public function delete(Project $project, Request $request, EntityManagerInterface $entityManager, QuoteRepository $quoteRepository): Response
    {
        if (!$this->isCsrfTokenValid('delete_project_'.$project->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }

        if (null !== $quoteRepository->findOneBy(['project' => $project])) {
            $this->addFlash('error', 'Ce chantier contient un devis et ne peut pas être supprimé.');

            return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
        }

        if (!$project->getPhotos()->isEmpty()) {
            $this->addFlash('error', 'Supprimez les photos du chantier avant de le supprimer.');

            return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
        }

        $entityManager->remove($project);
        $entityManager->flush();
        $this->addFlash('success', 'Le chantier a bien été supprimé.');

        return $this->redirectToRoute('app_projects');
    }

    #[Route('/chantiers/{id}/zones/nouvelle', name: 'app_project_zone_new', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted(ProjectVoter::EDIT, subject: 'project')]
    public function addZone(Project $project, Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ZoneType::class, null, [
            'action' => $this->generateUrl('app_project_zone_new', ['id' => $project->getId()]),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $zone = $form->getData();
            $project->addZone($zone);
            $entityManager->persist($zone);
            $entityManager->flush();
            $this->addFlash('success', 'La zone a bien été ajoutée.');
        } else {
            $this->addFlash('error', 'Impossible d’ajouter cette zone.');
        }

        return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
    }

    #[Route('/chantiers/{id}/zones/{zoneId}/supprimer', name: 'app_project_zone_delete', methods: ['POST'], requirements: ['id' => '\d+', 'zoneId' => '\d+'])]
    #[IsGranted(ProjectVoter::EDIT, subject: 'project')]
    public function deleteZone(
        Project $project,
        int $zoneId,
        Request $request,
        EntityManagerInterface $entityManager,
        QuoteLineRepository $quoteLineRepository,
    ): Response {
        $zone = $project->getZones()->filter(static fn ($item): bool => $item->getId() === $zoneId)->first();

        if (false === $zone || !$this->isCsrfTokenValid('delete_zone_'.$zoneId, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        if ($quoteLineRepository->hasAnyForMeasurements($zone->getMeasurements())) {
            $this->addFlash('error', 'Cette zone contient une cote utilisée dans un devis et ne peut pas être supprimée.');

            return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
        }

        $entityManager->remove($zone);
        $entityManager->flush();
        $this->addFlash('success', 'La zone et ses cotes ont bien été supprimées.');

        return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
    }

    #[Route('/chantiers/{id}/cotes', name: 'app_project_measurements', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    #[Route('/chantiers/{id}/cotes/nouvelle', name: 'app_project_measurement_add', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted(ProjectVoter::EDIT, subject: 'project')]
    public function measurements(Project $project, Request $request, EntityManagerInterface $entityManager): Response
    {
        $zoneId = $request->query->getInt('zone');
        $selectedZone = $zoneId > 0
            ? $project->getZones()->filter(static fn ($zone): bool => $zone->getId() === $zoneId)->first()
            : $project->getZones()->first();

        if (false === $selectedZone) {
            $selectedZone = null;
        }

        $measurement = new Measurement();
        if (null !== $selectedZone) {
            $measurement->setZone($selectedZone);
        }

        $user = $this->currentUserWithCompany();
        $unitSystem = $user->getUnitSystem();
        $actionParams = ['id' => $project->getId()];
        if (null !== $selectedZone) {
            $actionParams['zone'] = $selectedZone->getId();
        }

        $form = $this->createForm(MeasurementType::class, $measurement, [
            'action' => $this->generateUrl('app_project_measurement_add', $actionParams),
            'unit_system' => $unitSystem,
            'photos' => $project->getPhotos()->toArray(),
            'is_exterior' => $selectedZone?->isExterior() ?? false,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (null === $selectedZone) {
                $this->addFlash('error', 'Ajoutez une zone avant de saisir une cote.');
            } else {
                if (null !== $measurement->getPhoto() && $measurement->getPhoto()->getProject() !== $project) {
                    throw $this->createAccessDeniedException();
                }

                if ('imperial' === $unitSystem) {
                    if (null !== $measurement->getLength()) {
                        $measurement->setLength(UnitCatalog::convert($measurement->getLength(), 'length', 'imperial', 'metric'));
                    }
                    if (null !== $measurement->getWidth()) {
                        $measurement->setWidth(UnitCatalog::convert($measurement->getWidth(), 'length', 'imperial', 'metric'));
                    }
                    if (null !== $measurement->getHeight()) {
                        $measurement->setHeight(UnitCatalog::convert($measurement->getHeight(), 'length', 'imperial', 'metric'));
                    }
                }

                $measurement->setZone($selectedZone);
                $measurement->computeArea();
                $calculatedArea = $measurement->getCalculatedArea();

                if ($calculatedArea <= 0) {
                    $this->addFlash('error', 'Veuillez renseigner des dimensions valides pour le mode de calcul choisi.');

                    return $this->render('home/project_measurements.html.twig', [
                        'project' => $project,
                        'zones' => $project->getZones(),
                        'measurementForm' => $form->createView(),
                        'selectedZone' => $selectedZone,
                    ]);
                }

                if ($calculatedArea > 9999.9) {
                    $this->addFlash('error', 'La surface ou longueur calculée ne peut pas dépasser 9999,9.');

                    return $this->render('home/project_measurements.html.twig', [
                        'project' => $project,
                        'zones' => $project->getZones(),
                        'measurementForm' => $form->createView(),
                        'selectedZone' => $selectedZone,
                    ]);
                }

                $entityManager->persist($measurement);
                $entityManager->flush();
                $this->addFlash('success', 'La cote a bien été ajoutée.');

                return $this->redirectToRoute('app_project_measurements', [
                    'id' => $project->getId(),
                    'zone' => $selectedZone->getId(),
                ]);
            }
        }

        return $this->render('home/project_measurements.html.twig', [
            'project' => $project,
            'zones' => $project->getZones(),
            'selectedZone' => $selectedZone,
            'measurementForm' => $form->createView(),
        ]);
    }

    #[Route('/chantiers/{id}/cotes/{measurementId}/supprimer', name: 'app_project_measurement_delete', methods: ['POST'], requirements: ['id' => '\d+', 'measurementId' => '\d+'])]
    #[IsGranted(ProjectVoter::EDIT, subject: 'project')]
    public function deleteMeasurement(
        Project $project,
        int $measurementId,
        Request $request,
        EntityManagerInterface $entityManager,
        QuoteLineRepository $quoteLineRepository,
    ): Response {
        $measurement = null;

        foreach ($project->getZones() as $zone) {
            $candidate = $zone->getMeasurements()->filter(
                static fn (Measurement $item): bool => $item->getId() === $measurementId
            )->first();
            if (false !== $candidate) {
                $measurement = $candidate;
                break;
            }
        }

        if (!$measurement instanceof Measurement || !$this->isCsrfTokenValid('delete_measurement_'.$measurementId, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        if ($quoteLineRepository->hasAnyForMeasurements([$measurement])) {
            $this->addFlash('error', 'Cette cote est utilisée dans un devis et ne peut pas être supprimée.');

            return $this->redirectToRoute('app_project_measurements', [
                'id' => $project->getId(),
                'zone' => $measurement->getZone()?->getId(),
            ]);
        }

        $zoneId = $measurement->getZone()?->getId();
        $entityManager->remove($measurement);
        $entityManager->flush();
        $this->addFlash('success', 'La cote a bien été supprimée.');

        return $this->redirectToRoute('app_project_measurements', [
            'id' => $project->getId(),
            'zone' => $zoneId,
        ]);
    }

    #[Route('/chantiers/{id}/photos', name: 'app_project_photo_upload', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted(ProjectVoter::EDIT, subject: 'project')]
    public function uploadPhoto(
        Project $project,
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger,
        PhotoSanitizer $photoSanitizer,
        string $photosDirectory,
    ): Response {
        $form = $this->createForm(PhotoUploadType::class, null, [
            'action' => $this->generateUrl('app_project_photo_upload', ['id' => $project->getId()]),
        ]);
        $form->handleRequest($request);
        $file = $form->get('file')->getData();

        if ($form->isSubmitted() && $form->isValid() && null !== $file) {
            $safeName = $slugger->slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
            $mimeType = $file->getMimeType();
            $extension = match ($mimeType) {
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => throw new \LogicException('The validated photo has an unsupported MIME type.'),
            };
            $filename = sprintf('%s-%s.%s', $safeName, bin2hex(random_bytes(8)), $extension);
            $targetPath = rtrim($photosDirectory, '/').'/'.$filename;

            try {
                $photoSanitizer->sanitize($file, $targetPath, $mimeType);
            } catch (PhotoSanitizationException $exception) {
                if (is_file($targetPath)) {
                    @unlink($targetPath);
                }
                $this->addFlash('error', 'La photo n’a pas pu être enregistrée.');

                return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
            }

            $photo = (new Photo())->setFilePath($filename);
            $project->addPhoto($photo);
            $entityManager->persist($photo);
            $entityManager->flush();
            $this->addFlash('success', 'La photo a bien été ajoutée.');
        } else {
            $this->addFlash('error', 'Sélectionnez une image valide (JPG, PNG ou WebP, 8 Mo maximum).');
        }

        return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
    }

    #[Route('/chantiers/{id}/photos/{photoId}', name: 'app_project_photo_show', methods: ['GET'], requirements: ['id' => '\d+', 'photoId' => '\d+'])]
    #[IsGranted(ProjectVoter::VIEW, subject: 'project')]
    public function showPhoto(
        Project $project,
        int $photoId,
        string $photosDirectory,
    ): Response {
        $photo = $project->getPhotos()->filter(static fn (Photo $item): bool => $item->getId() === $photoId)->first();
        if (!$photo instanceof Photo) {
            throw $this->createNotFoundException('Photo introuvable.');
        }

        $filePath = rtrim($photosDirectory, '/').'/'.basename((string) $photo->getFilePath());
        if (!is_file($filePath)) {
            throw $this->createNotFoundException('Fichier photo introuvable.');
        }

        return new BinaryFileResponse($filePath);
    }

    #[Route('/chantiers/{id}/photos/{photoId}/supprimer', name: 'app_project_photo_delete', methods: ['POST'], requirements: ['id' => '\d+', 'photoId' => '\d+'])]
    #[IsGranted(ProjectVoter::EDIT, subject: 'project')]
    public function deletePhoto(
        Project $project,
        int $photoId,
        Request $request,
        EntityManagerInterface $entityManager,
        string $photosDirectory,
    ): Response {
        $photo = $project->getPhotos()->filter(static fn (Photo $item): bool => $item->getId() === $photoId)->first();
        if (!$photo instanceof Photo || !$this->isCsrfTokenValid('delete_photo_'.$photoId, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $filePath = rtrim($photosDirectory, '/').'/'.basename((string) $photo->getFilePath());
        $entityManager->remove($photo);
        $entityManager->flush();

        if (is_file($filePath)) {
            @unlink($filePath);
        }

        $this->addFlash('success', 'La photo a bien été supprimée.');

        return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
    }
}
