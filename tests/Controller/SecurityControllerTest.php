<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class SecurityControllerTest extends WebTestCase
{
    public function testLoginWithActivatedAccountRedirects(): void
    {
        $client = static::createClient();
        $container = static::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $passwordHasher = $container->get(UserPasswordHasherInterface::class);

        $email = 'login-' . uniqid() . '@example.com';

        $user = new User();
        $user->setEmail($email);
        $user->setRoles(['ROLE_CLIENT']);
        $user->setIsVerified(true);
        $user->setPassword($passwordHasher->hashPassword($user, 'Test1234!'));
        $entityManager->persist($user);
        $entityManager->flush();

        $crawler = $client->request('GET', '/login');
        $form = $crawler->selectButton('Se connecter')->form([
            'email' => $email,
            'password' => 'Test1234!',
        ]);
        $client->submit($form);

        self::assertResponseRedirects();
    }
}
