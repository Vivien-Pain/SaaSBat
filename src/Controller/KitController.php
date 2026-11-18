<?php

namespace App\Controller;

use App\Repository\KitRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class KitController extends AbstractController
{
    #[Route('/kits', name: 'app_kits', methods: ['GET'])]
    public function index(Request $request, KitRepository $kitRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        $search = trim($request->query->getString('q'));
        $kitsQuery = $kitRepository->createQueryBuilder('k')
            ->leftJoin('k.kitMaterials', 'km')
            ->leftJoin('km.material', 'm')
            ->addSelect('km', 'm')
            ->distinct()
            ->orderBy('k.name', 'ASC');

        if ('' !== $search) {
            $kitsQuery
                ->andWhere('LOWER(k.name) LIKE LOWER(:search) OR LOWER(m.name) LIKE LOWER(:search)')
                ->setParameter('search', '%'.$search.'%');
        }

        return $this->render('kit/index.html.twig', [
            'kits' => $kitsQuery->getQuery()->getResult(),
            'search' => $search,
        ]);
    }
}
