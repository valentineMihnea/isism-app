<?php

namespace App\Tests\Interface;

use App\Entity\Manager;
use App\Entity\Supplier;
use App\Entity\WarehouseStaff;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ManagerAccessTest extends WebTestCase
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

    public function test1_LoginPageLoadsSuccessfully(): void
    {
        $client = static::createClient();
        
        // Ensure at least one user exists so we don't get redirected to /setup
        $this->createTestUser(Manager::class, 'base_admin', ['ROLE_MANAGER']);
        
        $client->request('GET', '/login');
        
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form');
    }

    public function test2_SetupPageRedirectsWhenDatabaseIsNotEmpty(): void
    {
        $client = static::createClient();
        // User already created in test1 or by this helper
        $this->createTestUser(Manager::class, 'setup_manager', ['ROLE_MANAGER']);
        
        $client->request('GET', '/setup');
        
        // SetupController redirects to login if any user exists
        $this->assertResponseRedirects('/login');
    }

    public function test3_ManagerCanAccessInventory(): void
    {
        $client = static::createClient();
        $user = $this->createTestUser(Manager::class, 'inv_mgr', ['ROLE_MANAGER']);
        $client->loginUser($user);
        
        $client->request('GET', '/inventory/');
        $this->assertResponseIsSuccessful();
    }

    public function test4_ManagerCanAccessReports(): void
    {
        $client = static::createClient();
        $user = $this->createTestUser(Manager::class, 'report_mgr', ['ROLE_MANAGER']);
        $client->loginUser($user);
        
        $client->request('GET', '/reports/');
        $this->assertResponseIsSuccessful();
    }

    public function test5_ManagerCanAccessAdminUserCreate(): void
    {
        $client = static::createClient();
        $user = $this->createTestUser(Manager::class, 'admin_mgr', ['ROLE_MANAGER']);
        $client->loginUser($user);
        
        $client->request('GET', '/admin/users/create');
        $this->assertResponseIsSuccessful();
    }
}
