<?php

namespace App\Command;

use App\Service\Boutique\AiStockAdvisor;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:inventory-advisor',
    description: 'Lance l\'IA de conseil sur les stocks (Ollama/Mistral)',
)]
class InventoryAdvisorCommand extends Command
{
    public function __construct(
        private readonly AiStockAdvisor $aiStockAdvisor
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('force', 'f', InputOption::VALUE_NONE, 'Forcer une nouvelle analyse en ignorant le cache temporaire')
            ->addOption('json', 'j', InputOption::VALUE_NONE, 'Afficher la reponse brute en JSON');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $force = $input->getOption('force');
        $asJson = $input->getOption('json');

        if (!$asJson) {
            $io->title('Stock Advisor - TuniVoyage');
            $io->text('Analyse de l\'inventaire et des statistiques de ventes via le moteur local... Veuillez patienter.');
        }

        // Appel au service
        $analysis = $this->aiStockAdvisor->getAnalysis($force);

        if ($asJson) {
            $output->writeln(json_encode($analysis, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            return Command::SUCCESS;
        }

        // Gestion de l'erreur LLM
        if (array_key_exists('error', $analysis)) {
            $io->error($analysis['error']);
            if (isset($analysis['details'])) {
                $io->note($analysis['details']);
            }
            return Command::FAILURE;
        }

        // Affichage console style
        $period = $analysis['analysis_period'] ?? [];
        $io->section(sprintf('Periode d\'analyse : %s au %s (Confiance: %s, Commandes analysees: %d)', 
            $period['start_date'] ?? 'N/A', 
            $period['end_date'] ?? 'N/A',
            $period['confidence_level'] ?? 'N/A',
            $period['total_orders_analyzed'] ?? 0
        ));

        // Produits en hausse
        $trending = $analysis['trending_products'] ?? [];
        if (count($trending) > 0) {
            $io->success('✅ Produits en Hausse (Trending)');
            $rows = [];
            foreach ($trending as $p) {
                $rows[] = [$p['name'] ?? '?', $p['weekly_growth'] ?? '?', $p['current_stock'] ?? '?', $p['advice'] ?? '?'];
            }
            $io->table(['Produit', 'Croissance Hebdo', 'Stock Actuel', 'Conseil IA'], $rows);
        }

        // Produits en baisse
        $declining = $analysis['declining_products'] ?? [];
        if (count($declining) > 0) {
            $io->warning('⚠️ Produits en Baisse');
            $rows = [];
            foreach ($declining as $p) {
                $rows[] = [$p['name'] ?? '?', $p['weekly_change'] ?? '?', $p['current_stock'] ?? '?', $p['advice'] ?? '?'];
            }
            $io->table(['Produit', 'Baisse Hebdo', 'Stock Actuel', 'Conseil IA'], $rows);
        }

        // Stock Mort
        $dead = $analysis['dead_stock'] ?? [];
        if (count($dead) > 0) {
            $io->error('❌ Stock Mort (Aucune Vente)');
            $rows = [];
            foreach ($dead as $p) {
                $rows[] = [$p['name'] ?? '?', $p['days_without_sale'] ?? '?', $p['current_stock'] ?? '?', $p['advice'] ?? '?'];
            }
            $io->table(['Produit', 'Jours sans vente', 'Stock Actuel', 'Conseil IA'], $rows);
        }
        
        // Nouvelles Opportunites
        $opportunities = $analysis['new_opportunities'] ?? [];
        if (count($opportunities) > 0) {
            $io->note('💡 Nouvelles Opportunites Suggerees');
            $rows = [];
            foreach ($opportunities as $p) {
                $rows[] = [$p['category'] ?? '?', $p['suggested_product'] ?? '?', $p['reason'] ?? '?'];
            }
            $io->table(['Categorie', 'Produit Suggere', 'Raison IA'], $rows);
        }

        return Command::SUCCESS;
    }
}
