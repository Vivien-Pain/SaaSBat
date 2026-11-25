<?php

namespace App\Controller;

use App\Entity\Photo;
use App\Entity\Project;
use App\Entity\User;
use App\Entity\Measurement;
use App\Form\PhotoUploadType;
use App\Form\MeasurementType;
use App\Form\ProjectType;
use App\Form\ZoneType;
use App\Repository\ProjectRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\HttpFoundation\File\Exception\FileException;

final class ProjectController extends AbstractController
{
    private const PROJECT_STATUSES = ['draft', 'in_progress', 'sent', 'completed'];

    #[Route('/chantiers', name: 'app_projects', methods: ['GET'])]
    public function index(Request $request, ProjectRepository $projectRepository): Response
    {
        $user = $this->getUser();
        $this->denyAccessUnlessGranted('ROLE_USER');
        if (!$user instanceof User || null === $user->getCompany()) {
            throw $this->createAccessDeniedException();
        }

        $search = trim($request->query->getString('q'));
        $status = $request->query->getString('status');
        if ('' === $status) {
            $status = $request->query->getBoolean('show_completed') ? 'all' : 'active';
        }
        if (!in_array($status, ['active', 'all', ...self::PROJECT_STATUSES], true)) {
            throw $this->createNotFoundException('Cet état de chantier n’existe pas.');
        }

        $projectsQuery = $projectRepository->createQueryBuilder('p')
            ->join('p.client', 'c')
            ->andWhere('c.company = :company')
            ->setParameter('company', $user->getCompany());

        if ('active' === $status) {
            $projectsQuery
                ->andWhere('p.status != :completedStatus')
                ->setParameter('completedStatus', 'completed');
        } elseif ('all' !== $status) {
            $projectsQuery
                ->andWhere('p.status = :status')
                ->setParameter('status', $status);
        }

        if ('' !== $search) {
            $projectsQuery
                ->andWhere('LOWER(p.name) LIKE LOWER(:search) OR LOWER(c.fullName) LIKE LOWER(:search)')
                ->setParameter('search', '%'.$search.'%');
        }

        $projects = $projectsQuery
            ->orderBy('p.id', 'DESC')
            ->getQuery()
            ->getResult();

        return $this->render('home/project_index.html.twig', [
            'projects' => $projects,
            'search' => $search,
            'status' => $status,
        ]);
    }

    #[Route('/chantiers/{id}', name: 'app_project_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Project $project): Response
    {
        $this->assertProjectBelongsToUser($project);

        return $this->render('home/project_show.html.twig', [
            'project' => $project,
            'zoneForm' => $this->createForm(ZoneType::class, null, [
                'action' => $this->generateUrl('app_project_zone_new', ['id' => $project->getId()]),
            ])->createView(),
            'photoForm' => $this->createForm(PhotoUploadType::class, null, [
                'action' => $this->generateUrl('app_project_photo_upload', ['id' => $project->getId()]),
            ])->createView(),
        ]);
    }

    #[Route('/chantiers/{id}/statut', name: 'app_project_status_update', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function updateStatus(Project $project, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->assertProjectBelongsToUser($project);
        $status = $request->request->getString('status');
        $allowedStatuses = ['draft', 'in_progress', 'sent', 'completed'];

        if (!$this->isCsrfTokenValid('update_project_status_'.$project->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }

        if (!in_array($status, $allowedStatuses, true)) {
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
        $user = $this->getUser();
        $this->denyAccessUnlessGranted('ROLE_USER');
        if (!$user instanceof User || null === $user->getCompany()) {
            throw $this->createAccessDeniedException();
        }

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

        return $this->render('home/project_new.html.twig', ['form' => $form]);
    }

    #[Route('/chantiers/{id}/zones/nouvelle', name: 'app_project_zone_new', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function addZone(Project $project, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->assertProjectBelongsToUser($project);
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
    public function deleteZone(Project $project, int $zoneId, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->assertProjectBelongsToUser($project);
        $zone = $project->getZones()->filter(static fn ($item): bool => $item->getId() === $zoneId)->first();

        if (false === $zone || !$this->isCsrfTokenValid('delete_zone_'.$zoneId, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $entityManager->remove($zone);
        $entityManager->flush();
        $this->addFlash('success', 'La zone et ses cotes ont bien été supprimées.');

        return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
    }

    #[Route('/chantiers/{id}/cotes', name: 'app_project_measurements', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function measurements(Project $project, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->assertProjectBelongsToUser($project);
        $zoneId = $request->query->getInt('zone');
        $selectedZone = $zoneId > 0 ? $project->getZones()->filter(
            static fn ($zone): bool => $zone->getId() === $zoneId
        )->first() : $project->getZones()->first();

        if (false === $selectedZone) {
            $selectedZone = null;
        }

        $measurement = new Measurement();
        if (null !== $selectedZone) {
            $measurement->setZone($selectedZone);
        }

        $user = $this->getUser();
        $unitSystem = $user instanceof User ? $user->getUnitSystem() : 'metric';
        $actionParams = ['id' => $project->getId()];
        if (null !== $selectedZone) {
            $actionParams['zone'] = $selectedZone->getId();
        }

        $form = $this->createForm(MeasurementType::class, $measurement, [
            'action' => $this->generateUrl('app_project_measurement_add', $actionParams),
            'unit_system' => $unitSystem,
            'photos' => $project->getPhotos()->toArray(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (null === $selectedZone) {
                $this->addFlash('error', 'Ajoutez une zone avant de saisir une cote.');
            } else {
                if (null !== $measurement->getPhoto() && $measurement->getPhoto()->getProject() !== $project) {
                    throw $this->createAccessDeniedException();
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

    #[Route('/chantiers/{id}/cotes/nouvelle', name: 'app_project_measurement_add', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function addMeasurement(Project $project, Request $request, EntityManagerInterface $entityManager): Response
    {
        return $this->measurements($project, $request, $entityManager);
    }

    #[Route('/chantiers/{id}/cotes/{measurementId}/supprimer', name: 'app_project_measurement_delete', methods: ['POST'], requirements: ['id' => '\d+', 'measurementId' => '\d+'])]
    public function deleteMeasurement(Project $project, int $measurementId, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->assertProjectBelongsToUser($project);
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
    public function uploadPhoto(
        Project $project,
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger,
        string $photosDirectory,
    ): Response {
        $this->assertProjectBelongsToUser($project);
        $form = $this->createForm(PhotoUploadType::class, null, [
            'action' => $this->generateUrl('app_project_photo_upload', ['id' => $project->getId()]),
        ]);
        $form->handleRequest($request);
        $file = $form->get('file')->getData();

        if ($form->isSubmitted() && $form->isValid() && null !== $file) {
            $safeName = $slugger->slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
            $filename = sprintf('%s-%s.%s', $safeName, bin2hex(random_bytes(6)), $file->guessExtension());

            try {
                $file->move($photosDirectory, $filename);
            } catch (FileException $exception) {
                $this->addFlash('error', 'La photo n’a pas pu être enregistrée.');

                return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
            }

            $photo = (new Photo())->setFilePath('/uploads/photos/'.$filename);
            $project->addPhoto($photo);
            $entityManager->persist($photo);
            $entityManager->flush();
            $this->addFlash('success', 'La photo a bien été ajoutée.');
        } else {
            $this->addFlash('error', 'Sélectionnez une image valide (JPG, PNG ou WebP, 8 Mo maximum).');
        }

        return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
    }

    private function assertProjectBelongsToUser(Project $project): void
    {
        $user = $this->getUser();
        $this->denyAccessUnlessGranted('ROLE_USER');

        if (!$user instanceof User || $project->getClient()?->getCompany() !== $user->getCompany()) {
            throw $this->createAccessDeniedException();
        }
    }
}