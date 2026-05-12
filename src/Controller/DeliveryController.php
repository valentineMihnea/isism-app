<?php

namespace App\Controller;

use App\Entity\AuditLog;
use App\Entity\PurchaseOrder;
use App\Entity\WarehouseStaff;
use App\Repository\PurchaseOrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
#[Route('/deliveries')]
class DeliveryController extends AbstractController
{
    #[Route('/', name: 'app_delivery_index', methods: ['GET'])]
    public function index(PurchaseOrderRepository $purchaseOrderRepository): Response
    {
        if (!$this->isGranted('ROLE_STAFF') && !$this->isGranted('ROLE_MANAGER')) {
            throw $this->createAccessDeniedException();
        }
        return $this->render('delivery/index.html.twig', [
            // List orders that are Accepted (ready to be received) or already Completed
            'pending_orders' => $purchaseOrderRepository->findBy(['status' => PurchaseOrder::STATUS_ACCEPTED]),
            'completed_orders' => $purchaseOrderRepository->findBy(['status' => PurchaseOrder::STATUS_COMPLETED], ['dateCompleted' => 'DESC']),
        ]);
    }

    #[Route('/{id}/complete', name: 'app_delivery_complete', methods: ['POST'])]
    public function complete(Request $request, PurchaseOrder $purchaseOrder, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('complete'.$purchaseOrder->getId(), $request->getPayload()->getString('_token'))) {
            if ($purchaseOrder->getStatus() !== PurchaseOrder::STATUS_ACCEPTED) {
                $this->addFlash('error', 'Only accepted purchase orders can be marked as completed.');
                return $this->redirectToRoute('app_delivery_index');
            }

            /** @var WarehouseStaff $staff */
            $staff = $this->getUser();

            // 1. Update PO status and completion info
            $purchaseOrder->setStatus(PurchaseOrder::STATUS_COMPLETED);
            $purchaseOrder->setDateCompleted(new \DateTime());
            $purchaseOrder->setReceivedBy($staff);

            // 2. Update stock levels and log audit trail entries
            foreach ($purchaseOrder->getProductOrders() as $productOrder) {
                $product = $productOrder->getProduct();
                $previousQuantity = $product->getStockCount();
                $newQuantity = $previousQuantity + $productOrder->getQuantity();

                $product->setStockCount($newQuantity);

                $auditLog = new AuditLog();
                $auditLog->setProduct($product);
                $auditLog->setStaff($staff);
                $auditLog->setPreviousQuantity($previousQuantity);
                $auditLog->setNewQuantity($newQuantity);
                $auditLog->setReason('Purchase Order #' . $purchaseOrder->getId() . ' completed');
                $auditLog->setDate(new \DateTime());

                $entityManager->persist($auditLog);
            }

            $entityManager->flush();
            $this->addFlash('success', 'Purchase order marked as completed. Stock levels updated.');
        }

        return $this->redirectToRoute('app_delivery_index');
    }
}
