<?php

namespace App\Tests\Service\Forum;

use App\Entity\Forum\Post;
use App\Service\Forum\RatingService;
use PHPUnit\Framework\TestCase;

class RatingServiceTest extends TestCase
{
    public function testSubmitRatingWithoutEntityManagerThrowsLogicException()
    {
        $this->expectException(\LogicException::class);

        $service = new RatingService();
        $post = (new Post())->setContent('Post test valide');

        $user = $this->createMock(\App\Entity\Utilisateur\User::class);
        $service->submitRating($post, $user, 5);
    }

    public function testRatingBelowMinimum()
    {
        $this->expectException(\InvalidArgumentException::class);

        $service = new RatingService();
        $method = new \ReflectionMethod(RatingService::class, 'validateRatingValue');
        $method->setAccessible(true);
        $method->invoke($service, 0);
    }

    public function testRatingAboveMaximum()
    {
        $this->expectException(\InvalidArgumentException::class);

        $service = new RatingService();
        $method = new \ReflectionMethod(RatingService::class, 'validateRatingValue');
        $method->setAccessible(true);
        $method->invoke($service, 6);
    }
}
