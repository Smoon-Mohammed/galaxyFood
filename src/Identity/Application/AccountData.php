<?php

namespace App\Identity\Application;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Données saisies pour créer un compte : nom, prénom, email et mot de passe (annexe A).
 * Le formulaire remplit cet objet ; le cas d'usage le reçoit. L'entité n'est jamais
 * remplie directement par le formulaire.
 */
final class AccountData
{
    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
    #[Assert\Length(max: 100)]
    public ?string $lastName = null;

    #[Assert\NotBlank(message: 'Le prénom est obligatoire.')]
    #[Assert\Length(max: 100)]
    public ?string $firstName = null;

    #[Assert\NotBlank(message: "L'email est obligatoire.")]
    #[Assert\Email(message: "Cet email n'est pas valide.")]
    #[Assert\Length(max: 180)]
    public ?string $email = null;

    #[Assert\NotBlank(message: 'Le mot de passe est obligatoire.')]
    #[Assert\Length(min: 8, max: 4096, minMessage: 'Le mot de passe doit faire au moins {{ limit }} caractères.')]
    public ?string $plainPassword = null;
}
