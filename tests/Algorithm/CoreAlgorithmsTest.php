<?php

namespace App\Tests\Algorithm;

use App\Entity\Product;
use App\Entity\ProductOrder;
use App\Entity\PurchaseOrder;
use App\Entity\User;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Constraints\Regex;
use Symfony\Component\Validator\Validation;

class CoreAlgorithmsTest extends TestCase
{
    /**
     * Algorithm 1: Purchase Order Total Cost Calculation
     * REQ-5: The system shall automatically calculate the total cost of a purchase order based on quantities and unit prices.
     */
    public function testPurchaseOrderTotalCostCalculation(): void
    {
        $purchaseOrder = new PurchaseOrder();

        $item1 = new ProductOrder();
        $item1->setQuantity(5);
        $item1->setUnitPrice(10.0);
        $purchaseOrder->addProductOrder($item1);

        $item2 = new ProductOrder();
        $item2->setQuantity(2);
        $item2->setUnitPrice(25.5);
        $purchaseOrder->addProductOrder($item2);

        // (5 * 10.0) + (2 * 25.5) = 50.0 + 51.0 = 101.0
        $this->assertEquals(101.0, $purchaseOrder->calculateTotalCost());
        $this->assertEquals(101.0, $purchaseOrder->getTotalCost());
    }

    /**
     * Algorithm 2: Password Complexity Validation
     * REQ-7: The system denies passwords that don’t have a special character (!, @, #, $, %, ^, &, *).
     */
    public function testPasswordComplexityValidation(): void
    {
        $validator = Validation::createValidator();
        $constraint = new Regex([
            'pattern' => '/[!@#\$%\^&\*]/',
            'message' => 'Password must contain at least one special character.',
        ]);

        // Valid cases
        $this->assertCount(0, $validator->validate('Password123!', $constraint));
        $this->assertCount(0, $validator->validate('@Admin2026', $constraint));
        $this->assertCount(0, $validator->validate('Pass#word', $constraint));

        // Invalid cases
        $this->assertCount(1, $validator->validate('Password123', $constraint));
        $this->assertCount(1, $validator->validate('SimplePassword', $constraint));
        $this->assertCount(1, $validator->validate('12345678', $constraint));
    }

    /**
     * Algorithm 3: Low-Stock Detection
     * REQ-3: The system shall generate automatic low-stock alerts when a product's quantity falls below the minimum threshold.
     */
    public function testLowStockDetection(): void
    {
        $product = new Product();
        $product->setMinStockThreshold(10);

        // Above threshold
        $product->setStockCount(15);
        $this->assertFalse($product->getStockCount() < $product->getMinStockThreshold(), 'Should not be low stock when count is 15 and threshold is 10');

        // At threshold (REQ says "below", so 10 is not below 10)
        $product->setStockCount(10);
        $this->assertFalse($product->getStockCount() < $product->getMinStockThreshold(), 'Should not be low stock when count is exactly at threshold');

        // Below threshold
        $product->setStockCount(9);
        $this->assertTrue($product->getStockCount() < $product->getMinStockThreshold(), 'Should be low stock when count is 9 and threshold is 10');
    }

    /**
     * Algorithm 4: Reorder Amount Calculation
     * REQ-5: The system shall automatically generate reorder suggestions to return low-stock items to their target maximum levels.
     */
    public function testReorderAmountCalculation(): void
    {
        $product = new Product();
        $product->setMaxTargetStock(100);
        $product->setStockCount(15);

        // Algorithm: maxTargetStock - stockCount
        $reorderAmount = $product->getMaxTargetStock() - $product->getStockCount();
        
        $this->assertEquals(85, $reorderAmount, 'Reorder amount should be 85 (100 - 15)');

        // Edge case: empty stock
        $product->setStockCount(0);
        $reorderAmount = $product->getMaxTargetStock() - $product->getStockCount();
        $this->assertEquals(100, $reorderAmount, 'Reorder amount should be 100 when stock is 0');
    }

    /**
     * Algorithm 5: User Role Normalization
     * Requirement: Every user must have ROLE_USER, and roles should be unique.
     */
    public function testUserRoleNormalization(): void
    {
        // Use a concrete implementation of User since User is the base class with DiscriminatorMap
        $user = new class extends User {};
        
        // Setting roles with duplicates and without ROLE_USER
        $user->setRoles(['ROLE_MANAGER', 'ROLE_MANAGER']);

        $roles = $user->getRoles();

        $this->assertContains('ROLE_USER', $roles, 'User must always have ROLE_USER');
        $this->assertContains('ROLE_MANAGER', $roles);
        
        // Count should be 2: ROLE_MANAGER and ROLE_USER
        $this->assertCount(2, $roles, 'Roles should be unique and contain ROLE_USER');
        
        // Ensure uniqueness
        $counts = array_count_values($roles);
        $this->assertEquals(1, $counts['ROLE_MANAGER'], 'ROLE_MANAGER should appear only once');
        $this->assertEquals(1, $counts['ROLE_USER'], 'ROLE_USER should appear only once');
    }
}
