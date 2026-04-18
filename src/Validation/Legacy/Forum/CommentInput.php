<?php

namespace App\Validation\Legacy\Forum;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class CommentInput
{
    #[Assert\Positive(message: 'Post invalide.')]
    public int $postId;

    #[Assert\Positive(message: 'Utilisateur invalide.')]
    public int $userId;

    #[Assert\NotBlank(message: 'Le contenu ne peut pas etre vide.')]
    #[Assert\Length(max: 1000, maxMessage: 'Le contenu ne doit pas depasser 1000 caracteres.')]
    public string $content;

    public ?int $parentCommentId;

    public function __construct(
        int $postId = 0,
        int $userId = 0,
        string $content = '',
        mixed $parentCommentId = null
    ) {
        $this->postId = $postId;
        $this->userId = $userId;
        $this->content = trim(strip_tags($content));
        $this->parentCommentId = (null === $parentCommentId || '' === $parentCommentId) ? null : (int) $parentCommentId;
    }

    #[Assert\Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        if (null !== $this->parentCommentId && $this->parentCommentId <= 0) {
            $context->buildViolation('Commentaire parent invalide.')
                ->atPath('parentCommentId')
                ->addViolation();
        }
    }
}
