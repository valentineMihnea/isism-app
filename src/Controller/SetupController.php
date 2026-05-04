<?php

namespace App\Controller;

use App\Entity\Manager;
use App\Form\UserCreationType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class SetupController extends AbstractController
{
    #[Route('/setup', name: 'app_setup')]
    public function index(Request $request, UserRepository $userRepository, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
    {
        // SECURITY: If even a single user exists, lock this route down and kick them to login
        if ($userRepository->count([]) > 0) {
            return $this->redirectToRoute('app_login');
        }

        // Reuse our existing form!
        $form = $this->createForm(UserCreationType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            // Ignore the role dropdown in the form - the first user MUST be a manager
            $user = new Manager(); 
            $user->setUsername($data['username']);

            $hashedPassword = $passwordHasher->hashPassword($user, $data['password']);
            $user->setPassword($hashedPassword);

            $entityManager->persist($user);
            $entityManager->flush();

            $this->addFlash('success', 'Initial Manager account created! Please log in.');
            return $this->redirectToRoute('app_login');
        }

        // Render the exact same form template we created in Feature 4.2
        return $this->render('admin_user/create.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}