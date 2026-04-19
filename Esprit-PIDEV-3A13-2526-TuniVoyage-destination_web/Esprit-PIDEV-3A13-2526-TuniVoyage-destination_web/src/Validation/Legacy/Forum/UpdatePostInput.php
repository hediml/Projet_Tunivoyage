<?php

namespace App\Validation\Legacy\Forum;

use Symfony\Component\Validator\Constraints as Assert;

final class UpdatePostInput
{
    #[Assert\NotBlank(message: 'Le contenu ne peut pas etre vide.')]
    #[Assert\Length(
        min: 5,
        max: 500,
        minMessage: 'Le contenu doit contenir au moins 5 caracteres.',
        maxMessage: 'Le contenu ne doit pas depasser 500 caracteres.'
    )]
    public string $content;

    #[Assert\Choice(
        choices: ['positive', 'negative', 'neutral'],
        message: 'Le sentiment selectionne est invalide.'
    )]
    public string $sentiment;

    public function __construct(string $content = '', string $sentiment = 'neutral')
    {
        $this->content = trim(strip_tags($content));
        $this->sentiment = strtolower(trim($sentiment)) ?: 'neutral';
    }
}
