<?php

namespace App\Tests\Entity;

use App\Entity\Destination\Destination;
use PHPUnit\Framework\TestCase;

final class DestinationTest extends TestCase
{
    public function testRegionStatutAndDifficulteAreNormalized(): void
    {
        $destination = new Destination();

        $destination
            ->setRegion('nord est')
            ->setStatut('active')
            ->setDifficulte('moyenne');

        self::assertSame('Nord-Est', $destination->getRegion());
        self::assertSame('Ouvert', $destination->getStatut());
        self::assertSame('Moderee', $destination->getDifficulte());
    }

    public function testEmptyStringsBecomeNullWhereExpected(): void
    {
        $destination = new Destination();

        $destination
            ->setNom("  Mon escapade  ")
            ->setDescription("  Texte utile  ")
            ->setAdresse(' ')
            ->setDuree(' ');

        self::assertSame('Mon escapade', $destination->getNom());
        self::assertSame('Texte utile', $destination->getDescription());
        self::assertNull($destination->getAdresse());
        self::assertNull($destination->getDuree());
    }
}
