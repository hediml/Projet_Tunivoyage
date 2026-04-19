<?php

namespace App\Validation\Legacy\Utilisateur;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class ProfileUpdateInput
{
    #[Assert\NotBlank(message: 'Le nom utilisateur est obligatoire.')]
    #[Assert\Length(
        min: 3,
        max: 100,
        minMessage: 'Le nom utilisateur doit contenir au moins 3 caracteres.',
        maxMessage: 'Le nom utilisateur ne doit pas depasser 100 caracteres.'
    )]
    public string $username;

    public string $password;

    public function __construct(string $username = '', string $password = '')
    {
        $this->username = trim($username);
        $this->password = $password;
    }

    #[Assert\Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        if ($this->password === '') {
            return;
        }

        $length = function_exists('mb_strlen') ? mb_strlen($this->password) : strlen($this->password);

        if ($length < 6) {
            $context->buildViolation('Le nouveau mot de passe doit contenir au moins 6 caracteres.')
                ->atPath('password')
                ->addViolation();
        }

        if ($length > 100) {
            $context->buildViolation('Le nouveau mot de passe ne doit pas depasser 100 caracteres.')
                ->atPath('password')
                ->addViolation();
        }
    }
}
