<?php

namespace App\Controller;

use App\Controller\Trait\UserContextTrait;
use App\Entity\Client;
use App\Form\ClientType;
use App\Repository\ClientRepository;
use App\Security\Voter\ClientVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class ClientController extends AbstractController
{
    use UserContextTrait;

    private const PAGE_SIZE = 20;

    #[Route('/clients', name: 'app_clients', methods: ['GET'])]
    public function index(Request $request, ClientRepository $clientRepository): Response
    {
        $user = $this->currentUserWithCompany();
        $search = trim($request->query->getString('q'));
        $page = max(1, $request->query->getInt('page', 1));
        $clients = $clientRepository->findByCompanyAndSearch($user->getCompany(), $search, $page, self::PAGE_SIZE);
        $pageCount = max(1, (int) ceil(count($clients) / self::PAGE_SIZE));
        if ($page > $pageCount) {
            $page = $pageCount;
            $clients = $clientRepository->findByCompanyAndSearch($user->getCompany(), $search, $page, self::PAGE_SIZE);
        }

        return $this->render('home/client_index.html.twig', [
            'clients' => $clients,
            'page' => $page,
            'pageCount' => $pageCount,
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
    #[IsGranted(ClientVoter::EDIT, subject: 'client')]
    public function edit(Client $client, Request $request, EntityManagerInterface $entityManager): Response
    {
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
}
