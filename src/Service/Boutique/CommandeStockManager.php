<?php

namespace App\Service\Boutique;

use App\Entity\Boutique\Commande;
<<<<<<< HEAD
use App\Entity\Boutique\LigneCommande;
=======
>>>>>>> origin/HEDI_WEB1
use App\Entity\Boutique\Materiel;

final class CommandeStockManager
{
<<<<<<< HEAD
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
=======
    public function isStockReserved(?string $status): bool
    {
        return $this->normalizeStatus($status) !== 'ANNULEE';
    }

>>>>>>> origin/HEDI_WEB1
    public function reserveForOrder(Commande $commande): void
    {
        if (!$this->isStockReserved($commande->getStatut())) {
            return;
        }

<<<<<<< HEAD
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
=======
        $requirements = $this->collectRequirements($commande);
        $this->assertEnoughStock($requirements);

        foreach ($requirements as $requirement) {
            /** @var Materiel $materiel */
            $materiel = $requirement['materiel'];
            $materiel->setQuantite((int) $materiel->getQuantite() - (int) $requirement['quantity']);
        }
    }

    public function releaseForOrder(Commande $commande): void
    {
        foreach ($this->collectRequirements($commande) as $requirement) {
            /** @var Materiel $materiel */
            $materiel = $requirement['materiel'];
            $materiel->setQuantite((int) $materiel->getQuantite() + (int) $requirement['quantity']);
        }
    }

>>>>>>> origin/HEDI_WEB1
    public function syncForStatusChange(Commande $commande, ?string $previousStatus): void
    {
        $wasReserved = $this->isStockReserved($previousStatus);
        $isReserved = $this->isStockReserved($commande->getStatut());

<<<<<<< HEAD
        if (!$wasReserved && $isReserved) {
=======
        if ($wasReserved === $isReserved) {
            return;
        }

        if ($isReserved) {
>>>>>>> origin/HEDI_WEB1
            $this->reserveForOrder($commande);

            return;
        }

<<<<<<< HEAD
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
=======
        $this->releaseForOrder($commande);
    }

    /**
     * @return array<int, array{materiel: Materiel, quantity: int}>
     */
    private function collectRequirements(Commande $commande): array
    {
        $requirements = [];

        foreach ($commande->getLignes() as $ligne) {
            $materiel = $ligne->getMateriel();
            $quantity = max(0, (int) $ligne->getQuantite());

            if (!$materiel instanceof Materiel || $quantity < 1 || null === $materiel->getId()) {
                continue;
            }

            $id = $materiel->getId();
            if (!isset($requirements[$id])) {
                $requirements[$id] = [
                    'materiel' => $materiel,
>>>>>>> origin/HEDI_WEB1
                    'quantity' => 0,
                ];
            }

<<<<<<< HEAD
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
=======
            $requirements[$id]['quantity'] += $quantity;
        }

        return $requirements;
    }

    /**
     * @param array<int, array{materiel: Materiel, quantity: int}> $requirements
     */
    private function assertEnoughStock(array $requirements): void
    {
        foreach ($requirements as $requirement) {
            /** @var Materiel $materiel */
            $materiel = $requirement['materiel'];
            $requestedQuantity = (int) $requirement['quantity'];
            $availableQuantity = (int) $materiel->getQuantite();

            if ($requestedQuantity > $availableQuantity) {
                throw new \RuntimeException(sprintf(
                    'Stock insuffisant pour "%s" : %d disponible(s), %d demandee(s).',
                    $materiel->getNom() ?: 'Materiel',
                    $availableQuantity,
                    $requestedQuantity
                ));
            }
        }
    }

    private function normalizeStatus(?string $status): string
    {
        $normalized = strtoupper(trim((string) $status));

        return $normalized !== '' ? $normalized : 'EN_ATTENTE';
>>>>>>> origin/HEDI_WEB1
    }
}
