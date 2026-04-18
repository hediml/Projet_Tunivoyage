<?php

namespace App\Entity\Forum;

use App\Repository\Forum\BadWordRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BadWordRepository::class)]
#[ORM\Table(name: 'bad_words')]
class BadWord
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    private string $word = '';

    #[ORM\Column(options: ['default' => true])]
    private bool $isActive = true;

    #[ORM\Column(length: 50, options: ['default' => 'replace'])]
    private string $action = 'replace'; // 'replace', 'block', 'moderate'

    public function getId(): ?int { return $this->id; }

    public function getWord(): string { return $this->word; }
    public function setWord(string $word): self {
        $this->word = strtolower(trim($word));
        return $this;
    }

    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $active): self { $this->isActive = $active; return $this; }

    public function getAction(): string { return $this->action; }
    public function setAction(string $action): self {
        $normalized = strtolower(trim($action));
        $this->action = in_array($normalized, ['replace', 'block', 'moderate'], true) ? $normalized : 'replace';
        return $this;
    }
}
