<?php

namespace App\Controller;

use App\Entity\Manager;
use App\Entity\Supplier;
use App\Entity\WarehouseStaff;
use App\Form\UserCreationType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// REQ-2: This locks the entire controller down so only Managers can access it
#[IsGranted('ROLE_MANAGER')]
class AdminUserController extends AbstractController
{
    #[Route('/admin/users/create', name: 'app_admin_user_create')]
    public function create(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
    {
        $form = $this->createForm(UserCreationType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            // Instantiate the correct child class based on the selected role
            $user = match ($data['role']) {
                'manager' => new Manager(),
                'supplier' => new Supplier(),
                default => new WarehouseStaff(),
            };

            $user->setUsername($data['username']);

            // Hash the password
            $hashedPassword = $passwordHasher->hashPassword($user, $data['password']);
            $user->setPassword($hashedPassword);

            // REQ-4: Save to the database
            $entityManager->persist($user);
            $entityManager->flush();

            $this->addFlash('success', 'User successfully created!');
            return $this->redirectToRoute('app_admin_user_create');
        }

        return $this->render('admin_user/create.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}