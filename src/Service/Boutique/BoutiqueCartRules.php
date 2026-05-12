<?php

declare(strict_types=1);

namespace App\Service\Boutique;

use App\Entity\Boutique\Materiel;

/**
 * Règles métier pures pour l'ajout d'un matériel au panier (hors CSRF / session).
 */
final class BoutiqueCartRules
{
    private function __construct()
    {
    }

    /**
     * @param int $resolvedQuantity quantité demandée déjà normalisée (>= 1)
     * @param int $currentInCart    quantité déjà présente dans le panier pour ce produit
     */
    public static function canAddMaterielToCart(Materiel $materiel, int $resolvedQuantity, int $currentInCart): bool
    {
        if (!$materiel->isDisponible()) {
            return false;
        }

        $available = max(0, (int) $materiel->getQuantite());
        if ($resolvedQuantity > $available) {
            return false;
        }

        return $currentInCart + $resolvedQuantity <= $available;
    }
}
