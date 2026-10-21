<?php

namespace App\Controller;

use App\Entity\Photo;
use App\Entity\Project;
use App\Entity\User;
use App\Form\PhotoUploadType;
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
    #[Route('/chantiers', name: 'app_projects', methods: ['GET'])]
    public function index(ProjectRepository $projectRepository): Response
    {
        $user = $this->getUser();
        $this->denyAccessUnlessGranted('ROLE_USER');
        if (!$user instanceof User || null === $user->getCompany()) {
            throw $this->createAccessDeniedException();
        }

        $projects = $projectRepository->createQueryBuilder('p')
            ->join('p.client', 'c')
            ->andWhere('c.company = :company')
            ->setParameter('company', $user->getCompany())
            ->orderBy('p.id', 'DESC')
            ->getQuery()
            ->getResult();

        return $this->render('home/project_index.html.twig', ['projects' => $projects]);
    }

    #[Route('/chantiers/{id}', name: 'app_project_show', methods: ['GET'])]
    public function show(Project $project): Response
    {
        $this->assertProjectBelongsToUser($project);

        return $this->render('home/project_show.html.twig', [
            'project' => $project,
            'zoneForm' => $this->createForm(ZoneType::class)->createView(),
            'photoForm' => $this->createForm(PhotoUploadType::class)->createView(),
        ]);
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
            $entityManager->persist($project);
            $entityManager->flush();

            $this->addFlash('success', 'Le chantier a bien été créé.');

            return $this->redirectToRoute('app_projects');
        }

        return $this->render('home/project_new.html.twig', ['form' => $form]);
    }

    #[Route('/chantiers/{id}/zones/nouvelle', name: 'app_project_zone_new', methods: ['POST'])]
    public function addZone(Project $project, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->assertProjectBelongsToUser($project);
        $form = $this->createForm(ZoneType::class, null, [
            'action' => $this->generateUrl('app_project_zone_new', ['id' => $project->getId()]),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $project->addZone($form->getData());
            $entityManager->flush();
            $this->addFlash('success', 'La zone a bien été ajoutée.');
        } else {
            $this->addFlash('error', 'Impossible d’ajouter cette zone.');
        }

        return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
    }

    #[Route('/chantiers/{id}/photos', name: 'app_project_photo_upload', methods: ['POST'])]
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
