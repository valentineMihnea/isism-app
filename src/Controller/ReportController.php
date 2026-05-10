<?php

namespace App\Controller;

use App\Form\ReportFilterType;
use App\Repository\AuditLogRepository;
use App\Repository\PurchaseOrderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_MANAGER')]
#[Route('/reports')]
class ReportController extends AbstractController
{
    #[Route('/', name: 'app_report_index')]
    public function index(): Response
    {
        return $this->render('report/index.html.twig');
    }

    #[Route('/stock-movement', name: 'app_report_stock_movement')]
    public function stockMovement(Request $request, AuditLogRepository $auditLogRepository): Response
    {
        $form = $this->createForm(ReportFilterType::class);
        $form->handleRequest($request);

        $results = [];
        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $results = $auditLogRepository->findMovementReport(
                $data['startDate'],
                $data['endDate'],
                $data['product']
            );
        }

        return $this->render('report/stock_movement.html.twig', [
            'form' => $form->createView(),
            'results' => $results,
        ]);
    }

    #[Route('/supplier-performance', name: 'app_report_supplier_performance')]
    public function supplierPerformance(Request $request, PurchaseOrderRepository $poRepository): Response
    {
        $form = $this->createForm(ReportFilterType::class);
        $form->handleRequest($request);

        $results = [];
        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $results = $poRepository->findSupplierPerformance(
                $data['startDate'],
                $data['endDate']
            );
        }

        return $this->render('report/supplier_performance.html.twig', [
            'form' => $form->createView(),
            'results' => $results,
        ]);
    }

    #[Route('/monthly-consumption', name: 'app_report_monthly_consumption')]
    public function monthlyConsumption(Request $request, PurchaseOrderRepository $poRepository): Response
    {
        $form = $this->createForm(ReportFilterType::class);
        $form->handleRequest($request);

        $results = [];
        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $results = $poRepository->findMonthlyConsumption(
                $data['startDate'],
                $data['endDate'],
                $data['product']
            );
        }

        return $this->render('report/monthly_consumption.html.twig', [
            'form' => $form->createView(),
            'results' => $results,
        ]);
    }
}
