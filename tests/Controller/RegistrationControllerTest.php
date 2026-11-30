<?php

namespace App\Tests\Controller;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Test\MailerAssertionsTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class RegistrationControllerTest extends WebTestCase
{
    // Adds assertions on the emails sent during the test (assertEmailCount, etc.)
    use MailerAssertionsTrait;

    public function testRegistrationCreatesInactiveClientAndSendsEmail(): void
    {
        // Starts a fake browser that can visit the site
        $client = static::createClient();

        // Unique email for each run, because the test database is not emptied between runs
        $email = 'test' . uniqid() . '@test.fr';

        // Opens the registration page, fills the form and clicks the button
        $client->request('GET', '/register');
        $client->submitForm('Créer mon compte', [
            'registration_form[email]' => $email,
            'registration_form[plainPassword]' => 'Test1234!',
            'registration_form[agreeTerms]' => true,
        ]);

        // A successful registration redirects to the login page
        self::assertResponseRedirects('/login');

        // Looks for the user that was just saved in the test database
        $user = static::getContainer()->get(UserRepository::class)->findOneBy(['email' => $email]);
        self::assertNotNull($user);

        // New users are clients, and their account is not activated yet
        self::assertContains('ROLE_CLIENT', $user->getRoles());
        self::assertFalse($user->isVerified());

        // The password is hashed: the clear text is not stored, but the hash checks out
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        self::assertNotSame('Test1234!', $user->getPassword());
        self::assertTrue($hasher->isPasswordValid($user, 'Test1234!'));

        // Exactly one activation email was sent
        self::assertEmailCount(1);
    }
}
