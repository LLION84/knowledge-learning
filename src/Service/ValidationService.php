<?php

namespace App\Service;

use App\Entity\Certification;
use App\Entity\CursusValidation;
use App\Entity\Lesson;
use App\Entity\LessonValidation;
use App\Entity\User;
use App\Repository\CertificationRepository;
use App\Repository\CursusRepository;
use App\Repository\CursusValidationRepository;
use App\Repository\LessonRepository;
use App\Repository\LessonValidationRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Validation rules of the brief:
 * lesson validated -> cursus validated when all its lessons are validated
 * -> certification when all the cursus of the theme are validated.
 */
class ValidationService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private LessonRepository $lessonRepository,
        private CursusRepository $cursusRepository,
        private LessonValidationRepository $lessonValidationRepository,
        private CursusValidationRepository $cursusValidationRepository,
        private CertificationRepository $certificationRepository,
    ) {}

    /**
     * Validates a lesson for a user, then validates the cursus and gives the certification if needed.
     *
     * @return array{cursusValidated: bool, certificationObtained: bool} what was newly obtained
     */
    public function validateLesson(User $user, Lesson $lesson): array
    {
        $result = ['cursusValidated' => false, 'certificationObtained' => false];

        // 1. Validate the lesson (only once)
        if (!$this->isLessonValidated($user, $lesson)) {
            $validation = (new LessonValidation())->setUser($user)->setLesson($lesson);
            $this->entityManager->persist($validation);
            $this->entityManager->flush();
        }

        // 2. Are all the lessons of the cursus validated?
        $cursus = $lesson->getCursus();
        $totalLessons = $this->lessonRepository->count(['cursus' => $cursus]);
        $validatedLessons = $this->lessonValidationRepository->countValidatedInCursus($user, $cursus);

        if ($validatedLessons < $totalLessons) {
            return $result; // not yet: stop here
        }

        if (null === $this->cursusValidationRepository->findOneBy(['user' => $user, 'cursus' => $cursus])) {
            $cursusValidation = (new CursusValidation())->setUser($user)->setCursus($cursus);
            $this->entityManager->persist($cursusValidation);
            $this->entityManager->flush();
            $result['cursusValidated'] = true;
        }

        // 3. Are all the cursus of the theme validated?
        $theme = $cursus->getTheme();
        $totalCursus = $this->cursusRepository->count(['theme' => $theme]);
        $validatedCursus = $this->cursusValidationRepository->countValidatedInTheme($user, $theme);

        if ($validatedCursus < $totalCursus) {
            return $result; // not yet: stop here
        }

        if (null === $this->certificationRepository->findOneBy(['user' => $user, 'theme' => $theme])) {
            $certification = (new Certification())->setUser($user)->setTheme($theme);
            $this->entityManager->persist($certification);
            $this->entityManager->flush();
            $result['certificationObtained'] = true;
        }

        return $result;
    }

    /**
     * True if the user has already validated this lesson.
     */
    public function isLessonValidated(User $user, Lesson $lesson): bool
    {
        return null !== $this->lessonValidationRepository->findOneBy(['user' => $user, 'lesson' => $lesson]);
    }
}
