<?php

namespace App\Shared\Infrastructure\Api;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Toutes les erreurs de l'API ont la même forme JSON.
 * Un refus du métier (DomainException) donne un 422 avec le même message que sur le site.
 */
#[AsEventListener(priority: -10)] // après le journal de Symfony : une erreur 500 doit rester tracée
final class ApiErrorListener
{
    private const MESSAGES = [
        400 => ['bad_request', "La requête n'est pas du JSON valide, ou un champ n'a pas le bon type."],
        401 => ['login_required', 'Connectez-vous pour continuer.'],
        403 => ['forbidden', "Vous n'avez pas accès à cette page."],
        404 => ['not_found', "Cette adresse ou cet élément n'existe pas."],
        405 => ['method_not_allowed', "Cette adresse n'accepte pas cette méthode."],
    ];

    public function __invoke(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api/')) {
            return;
        }

        $e = $event->getThrowable();
        if ($e instanceof \DomainException) {
            $name = (new \ReflectionClass($e))->getShortName();
            $e = new ApiError(422, 'DomainException' === $name ? 'refused' : strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $name)), $e->getMessage());
        }

        $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;
        [$code, $message] = $e instanceof ApiError
            ? [$e->errorCode, $e->getMessage()]
            : self::MESSAGES[$status] ?? ['error', 'Une erreur est survenue. Réessayez plus tard.'];

        $error = ['code' => $code, 'message' => $message];
        if ($e instanceof ApiError && [] !== $e->fields) {
            $error['fields'] = $e->fields;
        }
        $event->setResponse(new JsonResponse(['error' => $error], $status, $e instanceof HttpExceptionInterface ? $e->getHeaders() : []));
    }
}
