<?php

namespace App\Entity;

use App\Repository\WarehouseStaffRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: WarehouseStaffRepository::class)]
class WarehouseStaff extends User
{
    public function __construct() 
    {
        $this->setRoles(['ROLE_STAFF']);
    }
}
