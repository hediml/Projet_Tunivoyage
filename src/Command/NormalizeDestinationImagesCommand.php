<?php

namespace App\Command;

use App\Entity\Destination\Destination;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:normalize-destination-images',
    description: 'Normalizes all destination image paths in the database.',
)]
class NormalizeDestinationImagesCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $destinations = $this->entityManager->getRepository(Destination::class)->findAll();

        $count = 0;
        foreach ($destinations as $destination) {
            $image = $destination->getImage();
            if (!$image) {
                continue;
            }

            $normalized = $this->normalize($image);
            if ($normalized !== $image) {
                $destination->setImage($normalized);
                $count++;
            }
        }

        $this->entityManager->flush();

        $io->success(sprintf('Normalized %d destination images.', $count));

        return Command::SUCCESS;
    }

    private function normalize(string $path): string
    {
        $path = trim(str_replace('\\', '/', $path));

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        // Remove leading slash for consistency
        $path = ltrim($path, '/');

        // If it doesn't start with uploads or tunivoyage_uploads, assume it's in uploads/destinations/
        if (!str_starts_with($path, 'uploads/') && !str_starts_with($path, 'tunivoyage_uploads/')) {
            $path = 'uploads/destinations/' . $path;
        }

        return $path;
    }
}
