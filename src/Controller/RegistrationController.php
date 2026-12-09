<?php

namespace App\Controller;

use App\Entity\Company;
use App\Entity\User;
use App\Form\RegistrationFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register')]
    public function register(
        Request $request,
        UserPasswordHasherInterface $userPasswordHasher,
        Security $security,
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator,
    ): Response {
        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $company = new Company();
            $company->setName((string) $form->get('companyName')->getData());
            $company->setSiret((string) $form->get('siret')->getData());

            $errors = $validator->validate($company);
            if (count($errors) > 0) {
                foreach ($errors as $error) {
                    $targetField = 'siret' === $error->getPropertyPath() ? 'siret' : 'companyName';
                    $form->get($targetField)->addError(new FormError($error->getMessage()));
                }

                return $this->render('registration/register.html.twig', [
                    'registrationForm' => $form,
                ]);
            }

            $plainPassword = (string) $form->get('plainPassword')->getData();
            $user->setCompany($company);
            $user->setPassword($userPasswordHasher->hashPassword($user, $plainPassword));

            $entityManager->persist($company);
            $entityManager->persist($user);
            $entityManager->flush();

            return $security->login($user, 'form_login', 'main');
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form,
        ]);
    }
}
