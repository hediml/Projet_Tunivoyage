<?php

namespace App\Service\Boutique;

use App\Entity\Boutique\Commande;
use Dompdf\Dompdf;
use Dompdf\Options;
use Twig\Environment;

final class OrderPdfGenerator
{
    public function __construct(
        private readonly Environment $twig,
    ) {
    }

    public function generate(Commande $commande): string
    {
        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $html = $this->twig->render('boutique/pdf/order.html.twig', [
            'order' => $commande,
        ]);

        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4');
        $dompdf->render();

        return $dompdf->output();
    }

    public function buildFilename(Commande $commande): string
    {
        $reference = $commande->getReference() ?: 'commande-'.$commande->getId();

        return preg_replace('/[^A-Za-z0-9_-]+/', '-', $reference).'.pdf';
    }
}
