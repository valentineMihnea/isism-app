<?php

namespace App\Controller;

use App\Entity\Supplier;
use App\Form\SupplierProfileType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/supplier/dashboard')]
#[IsGranted('ROLE_SUPPLIER')]
class SupplierDashboardController extends AbstractController
{
    #[Route('/', name: 'app_supplier_dashboard', methods: ['GET'])]
    public function index(): Response
    {
        /** @var Supplier $supplier */
        $supplier = $this->getUser();

        return $this->render('supplier_dashboard/index.html.twig', [
            'supplier' => $supplier,
            'purchase_orders' => $supplier->getPurchaseOrders(),
        ]);
    }

    #[Route('/profile/edit', name: 'app_supplier_profile_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, EntityManagerInterface $entityManager): Response
    {
        /** @var Supplier $supplier */
        $supplier = $this->getUser();
        $form = $this->createForm(SupplierProfileType::class, $supplier);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Profile updated successfully!');
            return $this->redirectToRoute('app_supplier_dashboard');
        }

        return $this->render('supplier_dashboard/edit.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}
