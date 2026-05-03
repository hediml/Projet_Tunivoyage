<?php

namespace App\Tests\Service\Forum;

use App\Entity\Forum\Post;
use App\Service\Forum\ForumService;
use PHPUnit\Framework\TestCase;

class ForumServiceTest extends TestCase
{
    public function testValidPost()
    {
        $post = new Post();
        $post->setContent('Victor Hugo'); // Comme dans l'exemple
        
        $manager = new ForumService();
        $this->assertTrue($manager->validate($post));
    }

    public function testPostWithoutContent()
    {
        $this->expectException(\InvalidArgumentException::class);
        
        $post = new Post();
        $post->setContent('');
        
        $manager = new ForumService();
        $manager->validate($post);
    }

    public function testPostTooShort()
    {
        $this->expectException(\InvalidArgumentException::class);
        
        $post = new Post();
        $post->setContent('abc');
        
        $manager = new ForumService();
        $manager->validate($post);
    }
}
