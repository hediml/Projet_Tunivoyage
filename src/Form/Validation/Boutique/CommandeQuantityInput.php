<?php

namespace App\Form\Validation\Boutique;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class CommandeQuantityInput
{
    #[Assert\NotNull(message: 'La quantite est obligatoire.')]
    public ?int $quantity;

    public int $maxQuantity;

    public function __construct(?int $quantity = null, int $maxQuantity = 1)
    {
        $this->quantity = $quantity;
        $this->maxQuantity = max(1, $maxQuantity);
    }

    #[Assert\Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        if (null === $this->quantity) {
            return;
        }

        if ($this->quantity < 1) {
            $context->buildViolation('La quantite doit etre superieure a zero.')
                ->atPath('quantity')
                ->addViolation();
        }

        if ($this->quantity > $this->maxQuantity) {
            $context->buildViolation('La quantite demandee depasse le stock disponible.')
                ->atPath('quantity')
                ->addViolation();
        }
    }
}
