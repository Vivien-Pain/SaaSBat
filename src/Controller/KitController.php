<?php

namespace App\Controller;

use App\Repository\KitRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class KitController extends AbstractController
{
    #[Route('/kits', name: 'app_kits', methods: ['GET'])]
    public function index(KitRepository $kitRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        return $this->render('kit/index.html.twig', [
            'kits' => $kitRepository->findBy([], ['name' => 'ASC']),
        ]);
    }
}
