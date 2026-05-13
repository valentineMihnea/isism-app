<?php

namespace App\Controller;

use App\Entity\Product;
use App\Entity\Supplier;
use App\Form\DataImportType;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use App\Repository\SupplierRepository;
use App\Service\DatabaseBackupService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\SerializerInterface;

#[IsGranted('ROLE_MANAGER')]
#[Route('/data')]
class DataController extends AbstractController
{
    #[Route('/', name: 'app_data_index')]
    public function index(Request $request, EntityManagerInterface $em, CategoryRepository $categoryRepo, DatabaseBackupService $backupService): Response
    {
        $form = $this->createForm(DataImportType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // ... (existing import logic)
            /** @var UploadedFile $file */
            $file = $form->get('importFile')->getData();

            if (($handle = fopen($file->getRealPath(), 'r')) !== false) {
                // Read header and create a mapping
                $header = fgetcsv($handle);
                $mapping = array_flip($header);

                while (($data = fgetcsv($handle, 1000, ',')) !== false) {
                    $product = new Product();
                    
                    // Map based on export names
                    $name = $data[$mapping['name'] ?? -1] ?? null;
                    if (!$name) continue;

                    $product->setName($name);
                    $product->setStockCount((int)($data[$mapping['stockCount'] ?? -1] ?? 0));
                    $product->setMinStockThreshold((int)($data[$mapping['minStockThreshold'] ?? -1] ?? 0));
                    $product->setMaxTargetStock((int)($data[$mapping['maxTargetStock'] ?? -1] ?? 0));
                    
                    $categoryName = $data[$mapping['category.name'] ?? -1] ?? null;
                    if ($categoryName) {
                        $category = $categoryRepo->findOneBy(['name' => $categoryName]);
                        if ($category) {
                            $product->setCategory($category);
                        }
                    }

                    $em->persist($product);
                }
                fclose($handle);
                $em->flush();

                $this->addFlash('success', 'Data imported successfully!');
                return $this->redirectToRoute('app_inventory_dashboard');
            }
        }

        return $this->render('data/index.html.twig', [
            'form' => $form->createView(),
            'backups' => $backupService->listBackups(),
        ]);
    }

    #[Route('/backup/create', name: 'app_data_backup_create', methods: ['POST'])]
    public function createBackup(DatabaseBackupService $backupService): Response
    {
        try {
            $filename = $backupService->createBackup();
            $this->addFlash('success', 'Database backup created: ' . $filename);
        } catch (\Exception $e) {
            $this->addFlash('error', 'Backup failed: ' . $e->getMessage());
        }

        return $this->redirectToRoute('app_data_index');
    }

    #[Route('/backup/download/{filename}', name: 'app_data_backup_download')]
    public function downloadBackup(string $filename, DatabaseBackupService $backupService): Response
    {
        $path = $backupService->getBackupPath($filename);
        
        if (!file_exists($path)) {
            throw $this->createNotFoundException('Backup file not found.');
        }

        return $this->file($path, $filename, ResponseHeaderBag::DISPOSITION_ATTACHMENT);
    }

    #[Route('/export/{type}/{format}', name: 'app_data_export')]
    public function export(string $type, string $format, ProductRepository $productRepo, SupplierRepository $supplierRepo, SerializerInterface $serializer): Response
    {
        $data = [];
        $filename = $type . '_' . date('Ymd_His') . '.' . $format;

        if ($type === 'products') {
            $data = $productRepo->findAll();
        } elseif ($type === 'suppliers') {
            $data = $supplierRepo->findAll();
        } else {
            throw $this->createNotFoundException('Invalid export type.');
        }

        if ($format === 'xls') {
            return $this->exportXls($data, $filename, $type);
        }

        $context = [
            'groups' => ['export'],
            'xml_root_node_name' => $type,
        ];

        $supportedFormats = ['csv', 'xml'];
        if (!in_array($format, $supportedFormats)) {
            throw $this->createNotFoundException('Unsupported format.');
        }

        $serializedData = $serializer->serialize($data, $format, $context);

        $response = new Response($serializedData);
        $response->headers->set('Content-Type', $format === 'csv' ? 'text/csv' : 'application/xml');
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');

        return $response;
    }

    private function exportXls(array $data, string $filename, string $type): Response
    {
        // Simple HTML table that Excel can read
        $html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
        $html .= '<head><meta http-equiv="Content-type" content="text/html;charset=utf-8" /></head><body>';
        $html .= '<table border="1">';
        
        if (!empty($data)) {
            // Header
            $html .= '<tr>';
            if ($type === 'products') {
                $html .= '<th>Name</th><th>Stock</th><th>Min Threshold</th><th>Max Target</th><th>Category</th>';
            } else {
                $html .= '<th>Username</th><th>Phone</th><th>Email</th>';
            }
            $html .= '</tr>';

            // Rows
            foreach ($data as $item) {
                $html .= '<tr>';
                if ($item instanceof Product) {
                    $html .= '<td>' . $item->getName() . '</td>';
                    $html .= '<td>' . $item->getStockCount() . '</td>';
                    $html .= '<td>' . $item->getMinStockThreshold() . '</td>';
                    $html .= '<td>' . $item->getMaxTargetStock() . '</td>';
                    $html .= '<td>' . ($item->getCategory() ? $item->getCategory()->getName() : '') . '</td>';
                } elseif ($item instanceof Supplier) {
                    $html .= '<td>' . $item->getUsername() . '</td>';
                    $html .= '<td>' . $item->getPhoneNumber() . '</td>';
                    $html .= '<td>' . $item->getEmail() . '</td>';
                }
                $html .= '</tr>';
            }
        }
        
        $html .= '</table></body></html>';

        $response = new Response($html);
        $response->headers->set('Content-Type', 'application/vnd.ms-excel');
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');

        return $response;
    }
}
