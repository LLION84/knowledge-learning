<?php

namespace App\Tests;

use App\DataFixtures\AppFixtures;
use Doctrine\Common\DataFixtures\Executor\ORMExecutor;
use Doctrine\Common\DataFixtures\Purger\ORMPurger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Empties the test database and loads the fixtures (4 themes, 6 cursus, 12 lessons, 2 users).
 * Used before each test so that every test starts with the same data.
 */
trait FixturesTrait
{
    protected function loadFixtures(): EntityManagerInterface
    {
        $container = static::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);

        $fixtures = new AppFixtures($container->get(UserPasswordHasherInterface::class));

        // Purge (delete all rows), then insert the fixtures
        $executor = new ORMExecutor($entityManager, new ORMPurger($entityManager));
        $executor->execute([$fixtures]);

        return $entityManager;
    }
}
