<?php

namespace App\Validation\Legacy\Utilisateur;

use Symfony\Component\Validator\Constraints as Assert;

final class LoginInput
{
    #[Assert\NotBlank(message: 'L email est obligatoire.')]
    #[Assert\Email(message: 'Veuillez saisir une adresse email valide.')]
    #[Assert\Length(max: 100, maxMessage: 'L email ne doit pas depasser 100 caracteres.')]
    public string $email;

    #[Assert\NotBlank(message: 'Le mot de passe est obligatoire.')]
    #[Assert\Length(max: 100, maxMessage: 'Le mot de passe ne doit pas depasser 100 caracteres.')]
    public string $password;

    public function __construct(string $email = '', string $password = '')
    {
        $this->email = strtolower(trim($email));
        $this->password = $password;
    }
}
