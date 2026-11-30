<?php

namespace App\Tests\Repository;

use App\Entity\Certification;
use App\Entity\CursusValidation;
use App\Entity\LessonValidation;
use App\Entity\Purchase;
use App\Repository\CertificationRepository;
use App\Repository\CursusRepository;
use App\Repository\CursusValidationRepository;
use App\Repository\LessonRepository;
use App\Repository\LessonValidationRepository;
use App\Repository\PurchaseRepository;
use App\Repository\ThemeRepository;
use App\Repository\UserRepository;
use App\Tests\FixturesTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Un test par composant d'accès aux données (exigence du brief).
 */
final class RepositoryTest extends KernelTestCase
{
    use FixturesTrait;

    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = $this->loadFixtures();
    }

    public function testThemeRepository(): void
    {
        $repository = static::getContainer()->get(ThemeRepository::class);

        self::assertCount(4, $repository->findAll());
        self::assertNotNull($repository->findOneBy(['name' => 'Musique']));
    }

    public function testCursusRepository(): void
    {
        $repository = static::getContainer()->get(CursusRepository::class);

        self::assertCount(6, $repository->findAll());
    }

    public function testLessonRepository(): void
    {
        $repository = static::getContainer()->get(LessonRepository::class);

        self::assertCount(12, $repository->findAll());
    }

    public function testUserRepository(): void
    {
        $repository = static::getContainer()->get(UserRepository::class);

        $user = $repository->findOneBy(['email' => 'client@knowledge.fr']);

        self::assertNotNull($user);
        self::assertTrue($user->isVerified());
    }

    /**
     * Acheter un cursus donne accès à ses leçons, et à elles seules.
     */
    public function testPurchaseRepository(): void
    {
        $container = static::getContainer();
        $purchaseRepository = $container->get(PurchaseRepository::class);
        $lessonRepository = $container->get(LessonRepository::class);
        $user = $container->get(UserRepository::class)->findOneBy(['email' => 'client@knowledge.fr']);

        $lessons = $lessonRepository->findAll();
        $lesson = $lessons[0];
        $cursus = $lesson->getCursus();

        // Une leçon d'un autre cursus, pour vérifier que l'accès est limité
        $otherLesson = null;
        foreach ($lessons as $candidate) {
            if ($candidate->getCursus()->getId() !== $cursus->getId()) {
                $otherLesson = $candidate;
                break;
            }
        }

        self::assertFalse($purchaseRepository->hasAccessToLesson($user, $lesson));

        $purchase = (new Purchase())
            ->setUser($user)
            ->setCursus($cursus)
            ->setStripeSessionId('cs_test_' . uniqid())
            ->setAmount('50.00');
        $this->entityManager->persist($purchase);
        $this->entityManager->flush();

        self::assertTrue($purchaseRepository->hasAccessToLesson($user, $lesson));
        self::assertFalse($purchaseRepository->hasAccessToLesson($user, $otherLesson));
    }

    public function testLessonValidationRepository(): void
    {
        $container = static::getContainer();
        $repository = $container->get(LessonValidationRepository::class);
        $user = $container->get(UserRepository::class)->findOneBy(['email' => 'client@knowledge.fr']);
        $lesson = $container->get(LessonRepository::class)->findAll()[0];

        self::assertSame(0, $repository->countValidatedInCursus($user, $lesson->getCursus()));

        $validation = (new LessonValidation())
            ->setUser($user)
            ->setLesson($lesson);
        $this->entityManager->persist($validation);
        $this->entityManager->flush();

        self::assertSame(1, $repository->countValidatedInCursus($user, $lesson->getCursus()));
    }

    public function testCursusValidationRepository(): void
    {
        $container = static::getContainer();
        $repository = $container->get(CursusValidationRepository::class);
        $user = $container->get(UserRepository::class)->findOneBy(['email' => 'client@knowledge.fr']);
        $cursus = $container->get(CursusRepository::class)->findAll()[0];

        self::assertSame(0, $repository->countValidatedInTheme($user, $cursus->getTheme()));

        $validation = (new CursusValidation())
            ->setUser($user)
            ->setCursus($cursus);
        $this->entityManager->persist($validation);
        $this->entityManager->flush();

        self::assertSame(1, $repository->countValidatedInTheme($user, $cursus->getTheme()));
    }

    public function testCertificationRepository(): void
    {
        $container = static::getContainer();
        $repository = $container->get(CertificationRepository::class);
        $user = $container->get(UserRepository::class)->findOneBy(['email' => 'client@knowledge.fr']);
        $theme = $container->get(ThemeRepository::class)->findOneBy(['name' => 'Musique']);

        self::assertCount(0, $repository->findAll());

        $certification = (new Certification())
            ->setUser($user)
            ->setTheme($theme);
        $this->entityManager->persist($certification);
        $this->entityManager->flush();

        self::assertNotNull($repository->findOneBy(['user' => $user, 'theme' => $theme]));
    }
}
