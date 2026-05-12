<?php

namespace App\Form\Validation\Utilisateur;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class RegisterInput
{
    #[Assert\NotBlank(message: 'Le nom utilisateur est obligatoire.')]
    #[Assert\Length(
        min: 3,
        max: 100,
        minMessage: 'Le nom utilisateur doit contenir au moins 3 caracteres.',
        maxMessage: 'Le nom utilisateur ne doit pas depasser 100 caracteres.'
    )]
    public string $username;

    #[Assert\NotBlank(message: 'L email est obligatoire.')]
    #[Assert\Email(message: 'Veuillez saisir une adresse email valide.')]
    #[Assert\Length(max: 100, maxMessage: 'L email ne doit pas depasser 100 caracteres.')]
    public string $email;

    #[Assert\NotBlank(message: 'Le mot de passe est obligatoire.')]
    #[Assert\Length(
        min: 6,
        max: 100,
        minMessage: 'Le mot de passe doit contenir au moins 6 caracteres.',
        maxMessage: 'Le mot de passe ne doit pas depasser 100 caracteres.'
    )]
    public string $password;

    #[Assert\NotBlank(message: 'La confirmation du mot de passe est obligatoire.')]
    #[Assert\Length(
        min: 6,
        max: 100,
        minMessage: 'La confirmation du mot de passe doit contenir au moins 6 caracteres.',
        maxMessage: 'La confirmation du mot de passe ne doit pas depasser 100 caracteres.'
    )]
    public string $confirmPassword;

    public function __construct(
        string $username = '',
        string $email = '',
        string $password = '',
        string $confirmPassword = ''
    ) {
        $this->username = trim($username);
        $this->email = strtolower(trim($email));
        $this->password = $password;
        $this->confirmPassword = $confirmPassword;
    }

    #[Assert\Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        if ($this->password !== $this->confirmPassword) {
            $context->buildViolation('Les mots de passe ne correspondent pas.')
                ->atPath('confirmPassword')
                ->addViolation();
        }

        if (!str_ends_with($this->email, '@gmail.com')) {
            $context->buildViolation("L'email doit se terminer par @gmail.com.")
                ->atPath('email')
                ->addViolation();
        }
    }
}
