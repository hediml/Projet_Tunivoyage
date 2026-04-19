<?php

namespace App\Validation\Legacy\Messages;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class MessageInput
{
    #[Assert\Positive(message: 'Expediteur invalide.')]
    public int $senderId;

    #[Assert\Positive(message: 'Destinataire invalide.')]
    public int $receiverId;

    #[Assert\Length(max: 1000, maxMessage: 'Le message ne doit pas depasser 1000 caracteres.')]
    public string $content;

    public bool $hasAttachment;

    public int $attachmentSize;

    public ?int $sharedPostId;

    public function __construct(
        int $senderId = 0,
        int $receiverId = 0,
        string $content = '',
        bool $hasAttachment = false,
        int $attachmentSize = 0,
        mixed $sharedPostId = null
    ) {
        $this->senderId = $senderId;
        $this->receiverId = $receiverId;
        $this->content = trim(strip_tags($content));
        $this->hasAttachment = $hasAttachment;
        $this->attachmentSize = $attachmentSize;
        $this->sharedPostId = (null === $sharedPostId || '' === $sharedPostId) ? null : (int) $sharedPostId;
    }

    #[Assert\Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        if ($this->senderId > 0 && $this->receiverId > 0 && $this->senderId === $this->receiverId) {
            $context->buildViolation('Vous ne pouvez pas vous envoyer un message a vous-meme.')
                ->atPath('receiverId')
                ->addViolation();
        }

        if ('' === $this->content && !$this->hasAttachment && null === $this->sharedPostId) {
            $context->buildViolation('Le message ne peut pas etre vide.')
                ->atPath('content')
                ->addViolation();
        }

        if ($this->hasAttachment && $this->attachmentSize > 8 * 1024 * 1024) {
            $context->buildViolation('La piece jointe ne doit pas depasser 8 Mo.')
                ->atPath('attachmentSize')
                ->addViolation();
        }

        if (null !== $this->sharedPostId && $this->sharedPostId <= 0) {
            $context->buildViolation('Publication partagee invalide.')
                ->atPath('sharedPostId')
                ->addViolation();
        }
    }
}
