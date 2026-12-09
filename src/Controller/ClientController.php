<?php

namespace App\Controller;

use App\Entity\Client;
use App\Entity\User;
use App\Form\ClientType;
use App\Repository\ClientRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class ClientController extends AbstractController
{
    #[Route('/clients', name: 'app_clients', methods: ['GET'])]
    public function index(Request $request, ClientRepository $clientRepository): Response
    {
        $user = $this->currentUserWithCompany();
        $search = trim($request->query->getString('q'));

        $clientsQuery = $clientRepository->createQueryBuilder('c')
            ->andWhere('c.company = :company')
            ->setParameter('company', $user->getCompany())
            ->orderBy('c.fullName', 'ASC');

        if ('' !== $search) {
            $clientsQuery
                ->andWhere('LOWER(c.fullName) LIKE LOWER(:search)')
                ->setParameter('search', '%'.$search.'%');
        }

        return $this->render('home/client_index.html.twig', [
            'clients' => $clientsQuery->getQuery()->getResult(),
            'search' => $search,
        ]);
    }

    #[Route('/clients/nouveau', name: 'app_client_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->currentUserWithCompany();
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

    #[Route('/clients/{id}/modifier', name: 'app_client_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(Client $client, Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->currentUserWithCompany();
        if ($client->getCompany() !== $user->getCompany()) {
            throw $this->createAccessDeniedException();
        }

        $form = $this->createForm(ClientType::class, $client);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Le client a bien été modifié.');

            return $this->redirectToRoute('app_clients');
        }

        return $this->render('home/client_new.html.twig', [
            'form' => $form,
            'client' => $client,
        ]);
    }

    private function currentUserWithCompany(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User || null === $user->getCompany()) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }
}