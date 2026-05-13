<?php

namespace App\Controller;

use App\Entity\AuditLog;
use App\Entity\Product;
use App\Entity\PurchaseOrder;
use App\Entity\User;
use App\Repository\PurchaseOrderRepository;
use Doctrine\DBAL\LockMode;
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
    public function complete(Request $request, int $id, EntityManagerInterface $entityManager): Response
    {
        /** @var User $staff */
        $staff = $this->getUser();

        try {
            $entityManager->wrapInTransaction(function(EntityManagerInterface $em) use ($id, $staff, $request) {
                // Re-fetch PO with lock
                $purchaseOrder = $em->find(PurchaseOrder::class, $id, LockMode::PESSIMISTIC_WRITE);
                
                if (!$purchaseOrder) {
                    throw new \Exception('Purchase order not found.');
                }

                if (!$this->isCsrfTokenValid('complete'.$purchaseOrder->getId(), $request->getPayload()->getString('_token'))) {
                    throw new \Exception('Invalid CSRF token.');
                }

                if ($purchaseOrder->getStatus() !== PurchaseOrder::STATUS_ACCEPTED) {
                    throw new \Exception('Only accepted purchase orders can be marked as completed.');
                }

                // 1. Update PO status and completion info
                $purchaseOrder->setStatus(PurchaseOrder::STATUS_COMPLETED);
                $purchaseOrder->setDateCompleted(new \DateTime());
                $purchaseOrder->setReceivedBy($staff);

                // 2. Update stock levels and log audit trail entries
                foreach ($purchaseOrder->getProductOrders() as $productOrder) {
                    $product = $productOrder->getProduct();
                    
                    // Lock the product to prevent concurrent stock adjustments
                    $em->lock($product, LockMode::PESSIMISTIC_WRITE);
                    
                    $previousQuantity = $product->getStockCount();
                    $newQuantity = $previousQuantity + $productOrder->getQuantity();

                    $product->setStockCount($newQuantity);
                    
                    if ($product->getMinStockThreshold() !== null && $newQuantity >= $product->getMinStockThreshold()) {
                        $product->setLowStockAlertDismissed(false);
                    }

                    $auditLog = new AuditLog();
                    $auditLog->setProduct($product);
                    $auditLog->setStaff($staff);
                    $auditLog->setPreviousQuantity($previousQuantity);
                    $auditLog->setNewQuantity($newQuantity);
                    $auditLog->setReason('Purchase Order #' . $purchaseOrder->getId() . ' completed');
                    $auditLog->setDate(new \DateTime());

                    $em->persist($auditLog);
                }
            });

            $this->addFlash('success', 'Purchase order marked as completed. Stock levels updated.');
        } catch (\Exception $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_delivery_index');
    }
}
