<?php

namespace App\Tests\Interface;

use App\Entity\Manager;
use App\Entity\Supplier;
use App\Entity\WarehouseStaff;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class RoleAccessTest extends WebTestCase
{
    private function createTestUser(string $class, string $username, array $roles): \App\Entity\User
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $repo = static::getContainer()->get(UserRepository::class);
        
        $existing = $repo->findOneBy(['username' => $username]);
        if ($existing) {
            return $existing;
        }

        /** @var \App\Entity\User $user */
        $user = new $class();
        $user->setUsername($username);
        $user->setPassword('dummy_password');
        $user->setRoles($roles);

        $em->persist($user);
        $em->flush();

        return $user;
    }

    public function test6_WarehouseStaffCannotAccessAdminUserCreate(): void
    {
        $client = static::createClient();
        $user = $this->createTestUser(WarehouseStaff::class, 'staff_admin', ['ROLE_STAFF']);
        $client->loginUser($user);
        
        $client->request('GET', '/admin/users/create');
        $this->assertResponseStatusCodeSame(403);
    }

    public function test7_WarehouseStaffCannotAccessReports(): void
    {
        $client = static::createClient();
        $user = $this->createTestUser(WarehouseStaff::class, 'staff_reports', ['ROLE_STAFF']);
        $client->loginUser($user);
        
        $client->request('GET', '/reports/');
        $this->assertResponseStatusCodeSame(403);
    }

    public function test8_WarehouseStaffCanAccessDeliveries(): void
    {
        $client = static::createClient();
        $user = $this->createTestUser(WarehouseStaff::class, 'staff_delivery', ['ROLE_STAFF']);
        $client->loginUser($user);
        
        $client->request('GET', '/deliveries/');
        $this->assertResponseIsSuccessful();
    }

    public function test9_SupplierCanAccessSupplierDashboard(): void
    {
        $client = static::createClient();
        $user = $this->createTestUser(Supplier::class, 'supplier_dash', ['ROLE_SUPPLIER']);
        $client->loginUser($user);
        
        $client->request('GET', '/supplier/dashboard/');
        $this->assertResponseIsSuccessful();
    }

    public function test10_SupplierCannotAccessDeliveries(): void
    {
        $client = static::createClient();
        $user = $this->createTestUser(Supplier::class, 'supplier_delivery', ['ROLE_SUPPLIER']);
        $client->loginUser($user);
        
        $client->request('GET', '/deliveries/');
        $this->assertResponseStatusCodeSame(403);
    }
}
