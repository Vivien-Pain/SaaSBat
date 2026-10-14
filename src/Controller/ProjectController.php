<?php

namespace App\Controller;

use App\Entity\Project;
use App\Entity\User;
use App\Form\ProjectType;
use App\Repository\ProjectRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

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
}
