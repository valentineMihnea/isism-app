<?php

namespace App\Controller;

use App\Entity\AuditLog;
use App\Entity\Product;
use App\Form\StockAdjustmentType;
use App\Repository\AuditLogRepository;
use App\Repository\ProductRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// Prevent unauthorized users (like Suppliers or guests) from accessing this entire section
#[IsGranted('ROLE_USER')] 
#[Route('/stock')]
class StockController extends AbstractController
{
    // --- LIST PRODUCTS FOR ADJUSTMENT ---
    #[Route('/', name: 'app_stock_index')]
    public function index(ProductRepository $productRepo): Response
    {
        // Must restrict suppliers from seeing this
        if (!$this->isGranted('ROLE_STAFF') && !$this->isGranted('ROLE_MANAGER')) {
            throw $this->createAccessDeniedException('Only staff and managers can view stock adjustments.');
        }

        if ($this->isGranted('ROLE_SUPPLIER')) {
            throw $this->createAccessDeniedException('Suppliers cannot view stock adjustments.');
        }

        return $this->render('stock/index.html.twig', [
            'products' => $productRepo->findAll(), // 
        ]);
    }

    // --- ADJUST STOCK ---
    #[Route('/{id}/adjust', name: 'app_stock_adjust')]
    public function adjust(Request $request, int $id, ProductRepository $productRepo, EntityManagerInterface $em): Response
    {
        $product = $productRepo->find($id);
        if (!$product) {
            throw $this->createNotFoundException();
        }

        if ($this->isGranted('ROLE_SUPPLIER')) {
            throw $this->createAccessDeniedException();
        }

        $form = $this->createForm(StockAdjustmentType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $adjustment = $form->get('adjustmentAmount')->getData();
            $reason = $form->get('reason')->getData();

            try {
                $em->wrapInTransaction(function(EntityManagerInterface $em) use ($id, $adjustment, $reason) {
                    // Re-fetch product with pessimistic lock to prevent concurrent modification
                    $product = $em->find(Product::class, $id, LockMode::PESSIMISTIC_WRITE);
                    
                    $oldQuantity = $product->getStockCount();
                    $newQuantity = $oldQuantity + $adjustment;

                    if ($newQuantity < 0) {
                        throw new \Exception('Error: This adjustment would result in a negative stock balance.');
                    }

                    $product->setStockCount($newQuantity);
                    
                    if ($product->getMinStockThreshold() !== null && $newQuantity >= $product->getMinStockThreshold()) {
                        $product->setLowStockAlertDismissed(false);
                    }

                    $log = new AuditLog();
                    $log->setProduct($product);
                    $log->setStaff($this->getUser());
                    $log->setPreviousQuantity($oldQuantity);
                    $log->setNewQuantity($newQuantity);
                    $log->setReason($reason);
                    $log->setDate(new \DateTime());

                    $em->persist($log);
                });

                $this->addFlash('success', 'Stock updated and logged to audit trail successfully!');
                return $this->redirectToRoute('app_stock_index');
            } catch (\Exception $e) {
                $this->addFlash('error', $e->getMessage());
                return $this->redirectToRoute('app_stock_adjust', ['id' => $id]);
            }
        }

        return $this->render('stock/adjust.html.twig', [
            'form' => $form->createView(),
            'product' => $product,
        ]);
    }

    // --- VIEW AUDIT TRAIL ---
    #[Route('/audit-trail', name: 'app_audit_trail')]
    public function auditTrail(AuditLogRepository $auditRepo): Response
    {
        if ($this->isGranted('ROLE_SUPPLIER')) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('stock/audit_trail.html.twig', [
            // Show logs, newest first 
            'logs' => $auditRepo->findBy([], ['date' => 'DESC']),
        ]);
    }
}