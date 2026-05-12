<?php

namespace App\Service\Boutique;

use App\Entity\Boutique\Commande;
use App\Entity\Boutique\Materiel;

final class CommandeStockManager
{
    public function isStockReserved(?string $status): bool
    {
        return $this->normalizeStatus($status) !== 'ANNULEE';
    }

    public function reserveForOrder(Commande $commande): void
    {
        if (!$this->isStockReserved($commande->getStatut())) {
            return;
        }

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

    public function syncForStatusChange(Commande $commande, ?string $previousStatus): void
    {
        $wasReserved = $this->isStockReserved($previousStatus);
        $isReserved = $this->isStockReserved($commande->getStatut());

        if ($wasReserved === $isReserved) {
            return;
        }

        if ($isReserved) {
            $this->reserveForOrder($commande);

            return;
        }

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
                    'quantity' => 0,
                ];
            }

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
    }
}
