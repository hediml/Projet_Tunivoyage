<?php

namespace App\Service\Boutique;

use App\Entity\Boutique\Commande;
use App\Entity\Boutique\LigneCommande;
use App\Entity\Boutique\Materiel;

final class CommandeStockManager
{
    /**
     * Les statuts qui consomment/reservent le stock.
     */
    private const RESERVED_STATUSES = ['EN_ATTENTE', 'VALIDEE', 'LIVREE'];

    public function isStockReserved(?string $status): bool
    {
        $normalizedStatus = strtoupper(trim((string) ($status ?? '')));

        return in_array($normalizedStatus, self::RESERVED_STATUSES, true);
    }

    /**
     * Reserve le stock pour une commande si son statut l'exige.
     *
     * @throws \RuntimeException si le stock est insuffisant
     */
    public function reserveForOrder(Commande $commande): void
    {
        if (!$this->isStockReserved($commande->getStatut())) {
            return;
        }

        $requirements = $this->buildRequirements($commande);

        foreach ($requirements as $requirement) {
            $product = $requirement['product'];
            $requiredQuantity = $requirement['quantity'];
            $availableQuantity = (int) $product->getQuantite();

            if ($availableQuantity < $requiredQuantity) {
                throw new \RuntimeException(sprintf(
                    'Stock insuffisant pour "%s" (disponible: %d, demande: %d).',
                    (string) $product->getNom(),
                    $availableQuantity,
                    $requiredQuantity
                ));
            }
        }

        foreach ($requirements as $requirement) {
            $product = $requirement['product'];
            $requiredQuantity = $requirement['quantity'];

            $product->setQuantite(((int) $product->getQuantite()) - $requiredQuantity);
        }
    }

    /**
     * Restitue le stock precedemment reserve pour une commande.
     */
    public function releaseForOrder(Commande $commande): void
    {
        $requirements = $this->buildRequirements($commande);

        foreach ($requirements as $requirement) {
            $product = $requirement['product'];
            $quantityToRestore = $requirement['quantity'];

            $product->setQuantite(((int) $product->getQuantite()) + $quantityToRestore);
        }
    }

    /**
     * Synchronise le stock selon l'evolution du statut.
     *
     * @throws \RuntimeException si la transition exige une reservation impossible
     */
    public function syncForStatusChange(Commande $commande, ?string $previousStatus): void
    {
        $wasReserved = $this->isStockReserved($previousStatus);
        $isReserved = $this->isStockReserved($commande->getStatut());

        if (!$wasReserved && $isReserved) {
            $this->reserveForOrder($commande);

            return;
        }

        if ($wasReserved && !$isReserved) {
            $this->releaseForOrder($commande);
        }
    }

    /**
     * @return array<int, array{product: Materiel, quantity: int}>
     */
    private function buildRequirements(Commande $commande): array
    {
        $requirements = [];

        /** @var LigneCommande $line */
        foreach ($commande->getLignes() as $line) {
            $product = $line->getMateriel();
            if (!$product instanceof Materiel) {
                continue;
            }

            $lineQuantity = max(0, (int) $line->getQuantite());
            if ($lineQuantity < 1) {
                continue;
            }

            $key = $this->buildProductKey($product);
            if (!isset($requirements[$key])) {
                $requirements[$key] = [
                    'product' => $product,
                    'quantity' => 0,
                ];
            }

            $requirements[$key]['quantity'] += $lineQuantity;
        }

        return array_values($requirements);
    }

    private function buildProductKey(Materiel $product): string
    {
        $id = $product->getId();
        if (is_int($id)) {
            return 'id:'.$id;
        }

        return 'obj:'.spl_object_id($product);
    }
}
