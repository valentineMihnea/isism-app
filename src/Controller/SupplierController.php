<?php

namespace App\Controller;

use App\Entity\Supplier;
use App\Form\SupplierRegistrationType;
use App\Repository\SupplierRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin/suppliers')]
#[IsGranted('ROLE_MANAGER')]
class SupplierController extends AbstractController
{
    #[Route('/', name: 'app_supplier_index', methods: ['GET'])]
    public function index(SupplierRepository $supplierRepository): Response
    {
        return $this->render('supplier/index.html.twig', [
            'suppliers' => $supplierRepository->findAll(),
        ]);
    }

    #[Route('/create', name: 'app_supplier_create', methods: ['GET', 'POST'])]
    public function create(
        Request $request, 
        EntityManagerInterface $entityManager, 
        UserPasswordHasherInterface $passwordHasher,
        SluggerInterface $slugger
    ): Response {
        $supplier = new Supplier();
        $form = $this->createForm(SupplierRegistrationType::class, $supplier);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Hash the password
            $hashedPassword = $passwordHasher->hashPassword(
                $supplier,
                $form->get('password')->getData()
            );
            $supplier->setPassword($hashedPassword);

            // Handle file upload
            $contractFile = $form->get('contractFile')->getData();
            if ($contractFile) {
                $originalFilename = pathinfo($contractFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename.'-'.uniqid().'.'.$contractFile->guessExtension();

                try {
                    $contractFile->move(
                        $this->getParameter('contracts_directory'),
                        $newFilename
                    );
                } catch (FileException $e) {
                    $this->addFlash('error', 'Could not upload contract file.');
                }

                $supplier->setContractFilePath($newFilename);
            }

            $entityManager->persist($supplier);
            $entityManager->flush();

            $this->addFlash('success', 'Supplier created successfully!');
            return $this->redirectToRoute('app_supplier_index');
        }

        return $this->render('supplier/create.html.twig', [
            'supplier' => $supplier,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'app_supplier_show', methods: ['GET'])]
    public function show(Supplier $supplier): Response
    {
        // REQ-7: Delivery history is essentially the PurchaseOrders for this supplier
        return $this->render('supplier/show.html.twig', [
            'supplier' => $supplier,
            'purchase_orders' => $supplier->getPurchaseOrders(),
        ]);
    }

    #[Route('/{id}/delete', name: 'app_supplier_delete', methods: ['POST'])]
    public function delete(Request $request, Supplier $supplier, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$supplier->getId(), $request->request->get('_token'))) {
            $entityManager->remove($supplier);
            $entityManager->flush();
            $this->addFlash('success', 'Supplier deleted successfully!');
        }

        return $this->redirectToRoute('app_supplier_index');
    }
}
