<?php

namespace App\Controller;

use App\Entity\PurchaseOrder;
use App\Form\PurchaseOrderType;
use App\Repository\PurchaseOrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_MANAGER')]
#[Route('/purchase-order')]
class PurchaseOrderController extends AbstractController
{
    #[Route('/', name: 'app_purchase_order_index', methods: ['GET'])]
    public function index(PurchaseOrderRepository $purchaseOrderRepository): Response
    {
        return $this->render('purchase_order/index.html.twig', [
            'purchase_orders' => $purchaseOrderRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_purchase_order_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $purchaseOrder = new PurchaseOrder();
        $purchaseOrder->setDateCreated(new \DateTime());
        // Default status is not explicitly mentioned, but "Sent" is when it's approved.
        // Maybe we need a "Draft" status? Or it goes straight to Sent.
        // Let's use "Sent" as the initial status when "Order" is clicked.
        
        $form = $this->createForm(PurchaseOrderType::class, $purchaseOrder);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $purchaseOrder->setStatus(PurchaseOrder::STATUS_SENT);
            $purchaseOrder->calculateTotalCost();
            
            $entityManager->persist($purchaseOrder);
            $entityManager->flush();

            $this->addFlash('success', 'Purchase order created and sent to supplier.');

            return $this->redirectToRoute('app_purchase_order_index');
        }

        return $this->render('purchase_order/new.html.twig', [
            'purchase_order' => $purchaseOrder,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_purchase_order_show', methods: ['GET'])]
    public function show(PurchaseOrder $purchaseOrder): Response
    {
        return $this->render('purchase_order/show.html.twig', [
            'purchase_order' => $purchaseOrder,
        ]);
    }

    #[Route('/{id}/cancel', name: 'app_purchase_order_cancel', methods: ['POST'])]
    public function cancel(Request $request, PurchaseOrder $purchaseOrder, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('cancel'.$purchaseOrder->getId(), $request->getPayload()->getString('_token'))) {
            if ($purchaseOrder->getStatus() === PurchaseOrder::STATUS_SENT) {
                $purchaseOrder->setStatus(PurchaseOrder::STATUS_CANCELLED);
                $entityManager->flush();
                $this->addFlash('success', 'Purchase order cancelled.');
            } else {
                $this->addFlash('error', 'Only sent purchase orders can be cancelled.');
            }
        }

        return $this->redirectToRoute('app_purchase_order_index');
    }
}
