<?php

namespace App\Controller;

use App\Entity\Lesson;
use App\Entity\Theme;
use App\Entity\User;
use App\Repository\CursusRepository;
use App\Repository\LessonRepository;
use App\Repository\PurchaseRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Catalog pages: a theme with its cursus and lessons, and the page of a lesson.
 */
class CatalogController extends AbstractController
{
    /**
     * Displays a theme, its cursus and the lessons of each cursus (with prices).
     * Symfony finds the Theme automatically from the {id} in the URL.
     */
    #[Route('/theme/{id}', name: 'app_theme')]
    public function theme(Theme $theme, CursusRepository $cursusRepository, LessonRepository $lessonRepository): Response
    {
        // Build a list: each cursus of the theme with its lessons
        $catalog = [];
        foreach ($cursusRepository->findBy(['theme' => $theme]) as $cursus) {
            $catalog[] = [
                'cursus' => $cursus,
                'lessons' => $lessonRepository->findBy(['cursus' => $cursus]),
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
    public function lesson(Lesson $lesson, PurchaseRepository $purchaseRepository): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        if (!$this->isGranted('ROLE_ADMIN') && !$purchaseRepository->hasAccessToLesson($user, $lesson)) {
            $this->addFlash('danger', 'Vous devez acheter cette leçon ou son cursus pour y accéder.');

            return $this->redirectToRoute('app_theme', [
                'id' => $lesson->getCursus()->getTheme()->getId(),
            ]);
        }

        return $this->render('catalog/lesson.html.twig', [
            'lesson' => $lesson,
        ]);
    }
}
