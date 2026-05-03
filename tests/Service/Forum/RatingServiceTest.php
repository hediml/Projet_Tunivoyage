<?php

namespace App\Tests\Service\Forum;

use App\Service\Forum\RatingService;
use PHPUnit\Framework\TestCase;

class RatingServiceTest extends TestCase
{
    public function testValidRating()
    {
        $manager = new RatingService();
        $this->assertTrue($manager->validate(4));
    }

    public function testRatingBelowMinimum()
    {
        $this->expectException(\InvalidArgumentException::class);
        
        $manager = new RatingService();
        $manager->validate(0);
    }

    public function testRatingAboveMaximum()
    {
        $this->expectException(\InvalidArgumentException::class);
        
        $manager = new RatingService();
        $manager->validate(6);
    }
}
