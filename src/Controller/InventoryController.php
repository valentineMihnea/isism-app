<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Product;
use App\Entity\PurchaseOrder;
use App\Entity\ProductOrder;
use App\Form\CategoryType;
use App\Form\ProductType;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_MANAGER')]
#[Route('/inventory')]
class InventoryController extends AbstractController
{
    // --- DASHBOARD ---
    #[Route('/', name: 'app_inventory_dashboard')]
    public function index(ProductRepository $productRepo, CategoryRepository $categoryRepo): Response
    {
        return $this->render('inventory/index.html.twig', [
            'products' => $productRepo->findAll(),
            'categories' => $categoryRepo->findAll(),
        ]);
    }

    // --- CREATE CATEGORY ---
    #[Route('/category/new', name: 'app_category_new')]
    public function newCategory(Request $request, EntityManagerInterface $em): Response
    {
        $category = new Category();
        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($category);
            $em->flush();

            $this->addFlash('success', 'Category created successfully!');
            return $this->redirectToRoute('app_inventory_dashboard');
        }

        return $this->render('inventory/category_form.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    // --- CREATE PRODUCT ---
    #[Route('/product/new', name: 'app_product_new')]
    public function newProduct(Request $request, EntityManagerInterface $em): Response
    {
        $product = new Product();
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($product);
            $em->flush();

            $this->addFlash('success', 'Product created successfully!');
            return $this->redirectToRoute('app_inventory_dashboard');
        }

        return $this->render('inventory/product_form.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    // --- EDIT CATEGORY ---
    #[Route('/category/{id}/edit', name: 'app_category_edit')]
    public function editCategory(Request $request, Category $category, EntityManagerInterface $em): Response
    {
        // We reuse the exact same form we used for creating!
        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush(); // No need to persist(), Doctrine already knows about this object
            $this->addFlash('success', 'Category updated successfully!');
            return $this->redirectToRoute('app_inventory_dashboard');
        }

        return $this->render('inventory/category_form.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    // --- DELETE CATEGORY ---
    #[Route('/category/{id}/delete', name: 'app_category_delete', methods: ['POST'])]
    public function deleteCategory(Request $request, Category $category, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete'.$category->getId(), $request->request->get('_token'))) {
            $em->remove($category);
            $em->flush();
            $this->addFlash('success', 'Category deleted successfully!');
        }
        return $this->redirectToRoute('app_inventory_dashboard');
    }

    // --- EDIT PRODUCT ---
    #[Route('/product/{id}/edit', name: 'app_product_edit')]
    public function editProduct(Request $request, Product $product, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Product updated successfully!');
            return $this->redirectToRoute('app_inventory_dashboard');
        }

        return $this->render('inventory/product_form.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    // --- DELETE PRODUCT ---
    #[Route('/product/{id}/delete', name: 'app_product_delete', methods: ['POST'])]
    public function deleteProduct(Request $request, Product $product, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete'.$product->getId(), $request->request->get('_token'))) {
            $em->remove($product);
            $em->flush();
            $this->addFlash('success', 'Product deleted successfully!');
        }
        return $this->redirectToRoute('app_inventory_dashboard');
    }

    #[Route('/product/{id}/dismiss-alert', name: 'app_product_dismiss_alert', methods: ['POST'])]
    public function dismissAlert(Request $request, Product $product, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('dismiss'.$product->getId(), $request->request->get('_token'))) {
            $product->setLowStockAlertDismissed(true);
            $em->flush();
        }
        return $this->redirectToRoute('app_inventory_dashboard');
    }

    #[Route('/product/{id}/reset-alert', name: 'app_product_reset_alert', methods: ['POST'])]
    public function resetAlert(Request $request, Product $product, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('reset'.$product->getId(), $request->request->get('_token'))) {
            $product->setLowStockAlertDismissed(false);
            $em->flush();
        }
        return $this->redirectToRoute('app_inventory_dashboard');
    }
}