<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'doctrine_migration_versions')]
class DoctrineMigrationVersions
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', nullable: false, length: 191)]
    private string $version;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTime $executed_at = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $execution_time = null;

    public function getVersion(): ?string
    {
        return $this->version;
    }

    public function setVersion(string $version): self
    {
        $this->version = $version;
        return $this;
    }

    public function getExecutedAt(): ?\DateTime
    {
        return $this->executed_at;
    }

    public function setExecutedAt(?\DateTime $executed_at): static
    {
        $this->executed_at = $executed_at;

        return $this;
    }

    public function getExecutionTime(): ?int
    {
        return $this->execution_time;
    }

    public function setExecutionTime(?int $execution_time): static
    {
        $this->execution_time = $execution_time;

        return $this;
    }

}
