<?php

namespace App\Controller;

use App\Entity\Lesson;
use App\Entity\Theme;
use App\Entity\User;
use App\Repository\CursusRepository;
use App\Repository\LessonRepository;
use App\Repository\PurchaseRepository;
use App\Service\ValidationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Catalog pages: a theme with its cursus and lessons, the page of a lesson and its validation.
 */
class CatalogController extends AbstractController
{
    /**
     * Displays a theme, its cursus and the lessons of each cursus (with prices).
     * Symfony finds the Theme automatically from the {id} in the URL.
     */
    #[Route('/theme/{id}', name: 'app_theme')]
    public function theme(
        Theme $theme,
        CursusRepository $cursusRepository,
        LessonRepository $lessonRepository,
        PurchaseRepository $purchaseRepository
    ): Response {
        /** @var User|null $user */
        $user = $this->getUser();
        $isAdmin = $this->isGranted('ROLE_ADMIN');

        // Build a list: each cursus of the theme with its lessons,
        // and what the current user already owns (to hide the "Buy" buttons)
        $catalog = [];
        foreach ($cursusRepository->findBy(['theme' => $theme]) as $cursus) {
            $lessons = [];
            foreach ($lessonRepository->findBy(['cursus' => $cursus]) as $lesson) {
                $lessons[] = [
                    'lesson' => $lesson,
                    'hasAccess' => $isAdmin || ($user && $purchaseRepository->hasAccessToLesson($user, $lesson)),
                ];
            }

            $catalog[] = [
                'cursus' => $cursus,
                'ownsCursus' => $user && $purchaseRepository->count(['user' => $user, 'cursus' => $cursus]) > 0,
                'lessons' => $lessons,
            ];
        }

        return $this->render('catalog/theme.html.twig', [
            'theme' => $theme,
            'catalog' => $catalog,
        ]);
    }

    /**
     * Displays the content of a lesson.
     * Only for logged-in users who bought the lesson or its cursus (admins see everything).
     */
    #[Route('/lesson/{id}', name: 'app_lesson')]
    #[IsGranted('ROLE_USER')]
    public function lesson(Lesson $lesson, PurchaseRepository $purchaseRepository, ValidationService $validationService): Response
    {
        if (!$this->canAccess($lesson, $purchaseRepository)) {
            $this->addFlash('danger', 'Vous devez acheter cette leçon ou son cursus pour y accéder.');

            return $this->redirectToRoute('app_theme', ['id' => $lesson->getCursus()->getTheme()->getId()]);
        }

        /** @var User $user */
        $user = $this->getUser();

        return $this->render('catalog/lesson.html.twig', [
            'lesson' => $lesson,
            'isValidated' => $validationService->isLessonValidated($user, $lesson),
        ]);
    }

    /**
     * "Validate the lesson" button: records the validation, then the cursus / certification if completed.
     */
    #[Route('/lesson/{id}/validate', name: 'app_lesson_validate', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function validate(Lesson $lesson, Request $request, PurchaseRepository $purchaseRepository, ValidationService $validationService): Response
    {
        // CSRF protection: the form must come from our own site
        if (!$this->isCsrfTokenValid('validate' . $lesson->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        // We can only validate a lesson we have access to
        if (!$this->canAccess($lesson, $purchaseRepository)) {
            throw $this->createAccessDeniedException();
        }

        /** @var User $user */
        $user = $this->getUser();
        $result = $validationService->validateLesson($user, $lesson);

        $this->addFlash('success', 'Leçon validée !');
        if ($result['cursusValidated']) {
            $this->addFlash('success', 'Bravo, vous avez validé le cursus « ' . $lesson->getCursus()->getName() . ' » !');
        }
        if ($result['certificationObtained']) {
            $this->addFlash('success', 'Félicitations, vous obtenez la certification « ' . $lesson->getCursus()->getTheme()->getName() . ' » !');
        }

        return $this->redirectToRoute('app_lesson', ['id' => $lesson->getId()]);
    }

    /**
     * True if the current user can see this lesson: admin, or bought the lesson / its cursus.
     */
    private function canAccess(Lesson $lesson, PurchaseRepository $purchaseRepository): bool
    {
        /** @var User $user */
        $user = $this->getUser();

        return $this->isGranted('ROLE_ADMIN') || $purchaseRepository->hasAccessToLesson($user, $lesson);
    }
}
