<?php

namespace App\Controller;

use App\Entity\Client;
use App\Entity\User;
use App\Form\ClientType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ClientController extends AbstractController
{
    #[Route('/clients', name: 'app_clients', methods: ['GET'])]
    public function index(): Response
    {
        $user = $this->getUser();
        $this->denyAccessUnlessGranted('ROLE_USER');
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('home/client_index.html.twig', [
            'clients' => $user->getCompany()?->getClients() ?? [],
        ]);
    }

    #[Route('/clients/nouveau', name: 'app_client_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        $this->denyAccessUnlessGranted('ROLE_USER');
        if (!$user instanceof User || null === $user->getCompany()) {
            throw $this->createAccessDeniedException();
        }

        $client = new Client();
        $form = $this->createForm(ClientType::class, $client);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $client->setCompany($user->getCompany());
            $entityManager->persist($client);
            $entityManager->flush();

            $this->addFlash('success', 'Le client a bien été ajouté.');

            return $this->redirectToRoute('app_clients');
        }

        return $this->render('home/client_new.html.twig', ['form' => $form]);
    }
}
