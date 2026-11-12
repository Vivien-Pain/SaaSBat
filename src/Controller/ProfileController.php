<?php

namespace App\Controller;

use App\Entity\Company;
use App\Entity\User;
use App\Form\ProfileFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ProfileController extends AbstractController
{
    #[Route('/profil', name: 'app_profile', methods: ['GET'])]
    public function edit(): Response
    {
        $user = $this->getUser();
        $this->denyAccessUnlessGranted('ROLE_USER');

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $this->renderProfile($user);
    }

    #[Route('/profil', name: 'app_profile_update', methods: ['POST'])]
    public function update(Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $form = $this->createProfileForm($user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $company = $user->getCompany();
            if (null === $company) {
                throw $this->createAccessDeniedException();
            }

            $entityManager->persist($company);
            $entityManager->flush();
            $this->addFlash('success', 'Votre profil a bien été mis à jour.');

            return $this->redirectToRoute('app_profile');
        }

        return $this->render('home/profile.html.twig', [
            'profileForm' => $form,
        ]);
    }

    private function renderProfile(User $user): Response
    {
        return $this->render('home/profile.html.twig', [
            'profileForm' => $this->createProfileForm($user),
        ]);
    }

    private function createProfileForm(User $user): FormInterface
    {
        if (null === $user->getCompany()) {
            $user->setCompany(new Company());
        }

        return $this->createForm(ProfileFormType::class, $user);
    }
}
