<?php

namespace App\Validation\Legacy\Utilisateur;

use Symfony\Component\Validator\Constraints as Assert;

final class VerifyInput
{
    #[Assert\NotBlank(message: 'L email est obligatoire.')]
    #[Assert\Email(message: 'Veuillez saisir une adresse email valide.')]
    #[Assert\Length(max: 100, maxMessage: 'L email ne doit pas depasser 100 caracteres.')]
    public string $email;

    #[Assert\NotBlank(message: 'Le code de verification est obligatoire.')]
    #[Assert\Regex(
        pattern: '/^\d{6}$/',
        message: 'Le code de verification doit contenir exactement 6 chiffres.'
    )]
    public string $code;

    public function __construct(string $email = '', string $code = '')
    {
        $this->email = strtolower(trim($email));
        $this->code = trim($code);
    }
}
