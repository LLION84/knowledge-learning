<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\CertificationRepository;
use App\Repository\PurchaseRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Personal space of the logged-in user.
 */
#[IsGranted('ROLE_USER')]
class AccountController extends AbstractController
{
    /**
     * Displays the purchases and the certifications of the user.
     */
    #[Route('/mon-espace', name: 'app_account')]
    public function index(PurchaseRepository $purchaseRepository, CertificationRepository $certificationRepository): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        return $this->render('account/index.html.twig', [
            'purchases' => $purchaseRepository->findBy(['user' => $user], ['createdAt' => 'DESC']),
            'certifications' => $certificationRepository->findBy(['user' => $user]),
        ]);
    }
}
