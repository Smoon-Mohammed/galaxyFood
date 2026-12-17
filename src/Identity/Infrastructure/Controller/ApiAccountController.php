<?php

namespace App\Identity\Infrastructure\Controller;

use App\Identity\Application\AccountData;
use App\Identity\Application\CloseMobileSession;
use App\Identity\Application\OpenMobileSession;
use App\Identity\Application\RegisterCustomer;
use App\Shared\Infrastructure\Api\ApiError;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/** API mobile, partie compte. Mêmes contrôles que le formulaire d'inscription du site. */
#[Route('/api/v1', stateless: true)]
final class ApiAccountController
{
    #[Route('/inscription', name: 'api_register', methods: ['POST'])]
    public function register(Request $request, ValidatorInterface $validator, RegisterCustomer $registerCustomer, OpenMobileSession $openMobileSession): Response
    {
        $payload = $request->getPayload();
        $data = new AccountData();
        $data->lastName = $payload->getString('lastName');
        $data->firstName = $payload->getString('firstName');
        $data->email = $payload->getString('email');
        $data->plainPassword = $payload->getString('password');

        $fields = [];
        foreach ($validator->validate($data) as $violation) {
            $field = 'plainPassword' === $violation->getPropertyPath() ? 'password' : $violation->getPropertyPath();
            $fields[$field] ??= (string) $violation->getMessage();
        }
        if ([] !== $fields) {
            throw new ApiError(422, 'invalid_fields', 'Certains champs sont à corriger.', $fields);
        }

        return new JsonResponse(['token' => $openMobileSession($registerCustomer($data))], Response::HTTP_CREATED);
    }

    /** Le pare-feu « api » répond avant d'arriver ici (json_login), sauf si la requête n'est pas du JSON. */
    #[Route('/connexion', name: 'api_login', methods: ['POST'])]
    public function login(): never
    {
        throw new ApiError(415, 'json_expected', 'Envoyez du JSON, avec l\'en-tête « Content-Type: application/json ».');
    }

    #[Route('/deconnexion', name: 'api_logout', methods: ['POST'])]
    public function logout(Request $request, CloseMobileSession $closeMobileSession): Response
    {
        $closeMobileSession(preg_replace('/^Bearer\s+/i', '', (string) $request->headers->get('Authorization')));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
