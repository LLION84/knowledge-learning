<?php

namespace App\DataFixtures;

use App\Entity\Cursus;
use App\Entity\Lesson;
use App\Entity\Theme;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Fills the database with the beta catalog from the brief
 * (4 themes, 6 cursus, 12 lessons) and two test accounts.
 */
class AppFixtures extends Fixture
{
    /**
     * Placeholder text for the lesson content (the brief asks for Lorem Ipsum).
     */
    private const LOREM = 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. '
        . 'Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. '
        . 'Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. '
        . 'Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur.';

    /**
     * Beta catalog from the brief.
     * Structure: theme name => [ cursus name => [cursus price, [lesson title => lesson price]] ]
     */
    private const CATALOG = [
        'Musique' => [
            'Cursus d’initiation à la guitare' => ['50.00', [
                'Découverte de l’instrument' => '26.00',
                'Les accords et les gammes' => '26.00',
            ]],
            'Cursus d’initiation au piano' => ['50.00', [
                'Découverte de l’instrument' => '26.00',
                'Les accords et les gammes' => '26.00',
            ]],
        ],
        'Informatique' => [
            'Cursus d’initiation au développement web' => ['60.00', [
                'Les langages Html et CSS' => '32.00',
                'Dynamiser votre site avec Javascript' => '32.00',
            ]],
        ],
        'Jardinage' => [
            'Cursus d’initiation au jardinage' => ['30.00', [
                'Les outils du jardinier' => '16.00',
                'Jardiner avec la lune' => '16.00',
            ]],
        ],
        'Cuisine' => [
            'Cursus d’initiation à la cuisine' => ['44.00', [
                'Les modes de cuisson' => '23.00',
                'Les saveurs' => '23.00',
            ]],
            'Cursus d’initiation à l’art du dressage culinaire' => ['48.00', [
                'Mettre en œuvre le style dans l’assiette' => '26.00',
                'Harmoniser un repas à quatre plats' => '26.00',
            ]],
        ],
    ];

    public function __construct(private UserPasswordHasherInterface $hasher) {}

    public function load(ObjectManager $manager): void
    {
        // 1. Catalog: for each theme, create its cursus, then the lessons of each cursus
        foreach (self::CATALOG as $themeName => $cursusList) {
            $theme = (new Theme())->setName($themeName);
            $manager->persist($theme);

            foreach ($cursusList as $cursusName => [$cursusPrice, $lessons]) {
                $cursus = (new Cursus())
                    ->setName($cursusName)
                    ->setPrice($cursusPrice)
                    ->setTheme($theme);
                $manager->persist($cursus);

                foreach ($lessons as $lessonTitle => $lessonPrice) {
                    $lesson = (new Lesson())
                        ->setTitle($lessonTitle)
                        ->setPrice($lessonPrice)
                        ->setContent(self::LOREM)
                        ->setCursus($cursus);
                    $manager->persist($lesson);
                }
            }
        }

        // 2. Test accounts (already activated)
        $manager->persist($this->createUser('admin@knowledge.fr', 'Admin123!', ['ROLE_ADMIN']));
        $manager->persist($this->createUser('client@knowledge.fr', 'Client123!', ['ROLE_CLIENT']));

        // 3. Send everything to the database (INSERT queries)
        $manager->flush();
    }

    /**
     * Creates an activated user with a hashed password.
     *
     * @param list<string> $roles
     */
    private function createUser(string $email, string $plainPassword, array $roles): User
    {
        $user = new User();
        $user->setEmail($email)
            ->setRoles($roles)
            ->setIsVerified(true);
        $user->setPassword($this->hasher->hashPassword($user, $plainPassword));

        return $user;
    }
}
