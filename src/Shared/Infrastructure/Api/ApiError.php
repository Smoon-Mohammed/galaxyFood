<?php

namespace App\Shared\Infrastructure\Api;

use Symfony\Component\HttpKernel\Exception\HttpException;

/** Une requête de l'API refusée : un code pour l'application, un message pour la personne. */
final class ApiError extends HttpException
{
    /** @param array<string, string> $fields message par champ, pour un formulaire */
    public function __construct(int $status, public readonly string $errorCode, string $message, public readonly array $fields = [])
    {
        parent::__construct($status, $message);
    }
}
