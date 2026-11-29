<?php

namespace App\Controller;

use App\Entity\Cursus;
use App\Entity\Lesson;
use App\Entity\Purchase;
use App\Entity\User;
use App\Repository\CursusRepository;
use App\Repository\LessonRepository;
use App\Repository\PurchaseRepository;
use App\Service\StripeService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Purchase of a cursus or a lesson with Stripe Checkout (test mode).
 * Only for clients (ROLE_CLIENT).
 */
#[IsGranted('ROLE_CLIENT')]
class PurchaseController extends AbstractController
{
    public function __construct(private StripeService $stripeService) {}

    /**
     * "Buy" button of a cursus: sends the client to the Stripe payment page.
     */
    #[Route('/buy/cursus/{id}', name: 'app_buy_cursus', methods: ['POST'])]
    public function buyCursus(Cursus $cursus, Request $request): Response
    {
        return $this->startCheckout(
            $request,
            $cursus->getName(),
            $cursus->getPrice(),
            'cursus',
            $cursus->getId(),
            $cursus->getTheme()->getId()
        );
    }

    /**
     * "Buy" button of a lesson: sends the client to the Stripe payment page.
     */
    #[Route('/buy/lesson/{id}', name: 'app_buy_lesson', methods: ['POST'])]
    public function buyLesson(Lesson $lesson, Request $request): Response
    {
        return $this->startCheckout(
            $request,
            $lesson->getTitle(),
            $lesson->getPrice(),
            'lesson',
            $lesson->getId(),
            $lesson->getCursus()->getTheme()->getId()
        );
    }

    /**
     * Page where Stripe sends the client back after payment.
     * Checks the payment with Stripe, then records the purchase (only once).
     */
    #[Route('/purchase/success', name: 'app_purchase_success')]
    public function success(
        Request $request,
        CursusRepository $cursusRepository,
        LessonRepository $lessonRepository,
        PurchaseRepository $purchaseRepository,
        EntityManagerInterface $entityManager
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        // Ask Stripe if this session was really paid (never trust the URL alone)
        try {
            $session = $this->stripeService->getPaidSession((string) $request->query->get('session_id'));
        } catch (\Exception) {
            $session = null;
        }

        // Refuse if not paid, or if the payment belongs to another user
        if (null === $session || (int) $session->metadata['user_id'] !== $user->getId()) {
            $this->addFlash('danger', 'Le paiement n’a pas pu être vérifié.');

            return $this->redirectToRoute('app_home');
        }

        // Record the purchase only once (reloading this page does not create a second one)
        if (null === $purchaseRepository->findOneBy(['stripeSessionId' => $session->id])) {
            $purchase = (new Purchase())
                ->setUser($user)
                ->setStripeSessionId($session->id)
                // Stripe gives the amount in cents: 2600 -> "26.00"
                ->setAmount(number_format($session->amount_total / 100, 2, '.', ''));

            if ('cursus' === $session->metadata['type']) {
                $purchase->setCursus($cursusRepository->find($session->metadata['item_id']));
            } else {
                $purchase->setLesson($lessonRepository->find($session->metadata['item_id']));
            }

            $entityManager->persist($purchase);
            $entityManager->flush();
        }

        $this->addFlash('success', 'Merci pour votre achat ! Vous avez maintenant accès aux leçons.');

        return $this->redirectToRoute('app_theme', ['id' => $session->metadata['theme_id']]);
    }

    /**
     * Common part of the two "Buy" buttons: security checks, then Stripe payment page.
     */
    private function startCheckout(Request $request, string $name, string $price, string $type, int $itemId, int $themeId): Response
    {
        // CSRF protection: the form must come from our own site
        if (!$this->isCsrfTokenValid('buy', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        /** @var User $user */
        $user = $this->getUser();

        // Brief: a user who has not activated the account cannot buy
        if (!$user->isVerified()) {
            $this->addFlash('danger', 'Activez votre compte (lien reçu par email) avant de faire un achat.');

            return $this->redirectToRoute('app_theme', ['id' => $themeId]);
        }

        // Where Stripe sends the client back ({CHECKOUT_SESSION_ID} is replaced by Stripe)
        $successUrl = $this->generateUrl('app_purchase_success', [], UrlGeneratorInterface::ABSOLUTE_URL)
            . '?session_id={CHECKOUT_SESSION_ID}';
        $cancelUrl = $this->generateUrl('app_theme', ['id' => $themeId], UrlGeneratorInterface::ABSOLUTE_URL);

        $session = $this->stripeService->createCheckoutSession($name, $price, $successUrl, $cancelUrl, [
            'type' => $type,
            'item_id' => (string) $itemId,
            'user_id' => (string) $user->getId(),
            'theme_id' => (string) $themeId,
        ]);

        // 303 = "go to this other page": the Stripe payment page
        return $this->redirect($session->url, 303);
    }
}
