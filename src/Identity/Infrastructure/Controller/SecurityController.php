<?php

namespace App\Identity\Infrastructure\Controller;

use App\Identity\Domain\User;
use App\Ordering\Domain\CartRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class SecurityController extends AbstractController
{
    #[Route('/connexion', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_after_login');
        }

        return $this->render('security/login.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),
            'error' => $authenticationUtils->getLastAuthenticationError(),
        ]);
    }

    /** Chaque acteur arrive sur son propre espace ; un client qui a déjà rempli son panier le retrouve. */
    #[Route('/apres-connexion', name: 'app_after_login', methods: ['GET'])]
    public function afterLogin(CartRepository $carts): Response
    {
        $user = $this->getUser();

        return match (true) {
            !$user instanceof User => $this->redirectToRoute('app_login'),
            $this->isGranted(User::ROLE_OPERATIONS) => $this->redirectToRoute('admin_restaurants'),
            $user->isRestaurateur() => $this->redirectToRoute('restaurateur_dashboard'),
            $user->isCourier() => $this->redirectToRoute('courier_dashboard'),
            !$carts->get()->isEmpty() => $this->redirectToRoute('app_cart'),
            default => $this->redirectToRoute('app_home'),
        };
    }

    #[Route('/deconnexion', name: 'app_logout')]
    public function logout(): never
    {
        throw new \LogicException('Intercepté par le pare-feu.');
    }
}
