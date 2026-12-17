<?php

namespace App\Identity\Infrastructure\Security;

use App\Identity\Application\OpenMobileSession;
use App\Identity\Domain\User;
use App\Shared\Infrastructure\Api\ApiError;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;

/** Réponses JSON à la connexion et à un jeton refusé. */
final class MobileLoginHandler implements AuthenticationSuccessHandlerInterface, AuthenticationFailureHandlerInterface
{
    public function __construct(private readonly OpenMobileSession $openMobileSession)
    {
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token): Response
    {
        $user = $token->getUser();
        if (!$user instanceof User || !$user->isCustomer()) {
            throw new ApiError(403, 'customers_only', "L'application mobile est réservée aux clients.");
        }

        return new JsonResponse(['token' => ($this->openMobileSession)($user)]);
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        throw $request->headers->has('Authorization')
            ? new ApiError(401, 'invalid_token', 'Votre connexion a expiré. Reconnectez-vous.')
            : new ApiError(401, 'invalid_credentials', 'Email ou mot de passe incorrect.');
    }
}
