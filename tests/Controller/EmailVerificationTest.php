<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use SymfonyCasts\Bundle\VerifyEmail\VerifyEmailHelperInterface;

final class EmailVerificationTest extends WebTestCase
{
    public function testSignedLinkActivatesAccount(): void
    {
        $client = static::createClient();
        $container = static::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $passwordHasher = $container->get(UserPasswordHasherInterface::class);
        $verifyEmailHelper = $container->get(VerifyEmailHelperInterface::class);
        $userRepository = $container->get(UserRepository::class);

        $email = 'verify-' . uniqid() . '@example.com';

        // Un utilisateur inscrit mais pas encore activé
        $user = new User();
        $user->setEmail($email);
        $user->setRoles(['ROLE_CLIENT']);
        $user->setIsVerified(false);
        $user->setPassword($passwordHasher->hashPassword($user, 'Test1234!'));
        $entityManager->persist($user);
        $entityManager->flush();

        self::assertFalse($user->isVerified());

        // On fabrique le même lien signé que celui envoyé par email
        $signature = $verifyEmailHelper->generateSignature(
            'app_verify_email',
            (string) $user->getId(),
            (string) $user->getEmail(),
            ['id' => $user->getId()]
        );

        // On clique sur le lien
        $client->request('GET', $signature->getSignedUrl());

        self::assertResponseRedirects();

        // On relit l'utilisateur depuis la base : il doit être activé
        $entityManager->clear();
        $activatedUser = $userRepository->findOneBy(['email' => $email]);
        self::assertTrue($activatedUser->isVerified());
    }
}
