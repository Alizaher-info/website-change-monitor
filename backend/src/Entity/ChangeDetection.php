<?php

namespace App\Entity;

use App\Repository\ChangeDetectionRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ChangeDetectionRepository::class)]
class ChangeDetection
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Url::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Url $url = null;

    #[ORM\ManyToOne(targetEntity: CrawlResult::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?CrawlResult $oldCrawl = null;

    #[ORM\ManyToOne(targetEntity: CrawlResult::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?CrawlResult $newCrawl = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $aiDescription = null;

    #[ORM\Column]
    private \DateTimeImmutable $detectedAt;

    #[ORM\Column(length: 50)]
    private string $status = 'completed';

    public function __construct()
    {
        $this->detectedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUrl(): ?Url
    {
        return $this->url;
    }

    public function setUrl(?Url $url): self
    {
        $this->url = $url;
        return $this;
    }

    public function getOldCrawl(): ?CrawlResult
    {
        return $this->oldCrawl;
    }

    public function setOldCrawl(?CrawlResult $oldCrawl): self
    {
        $this->oldCrawl = $oldCrawl;
        return $this;
    }

    public function getNewCrawl(): ?CrawlResult
    {
        return $this->newCrawl;
    }

    public function setNewCrawl(?CrawlResult $newCrawl): self
    {
        $this->newCrawl = $newCrawl;
        return $this;
    }

    public function getAiDescription(): ?string
    {
        return $this->aiDescription;
    }

    public function setAiDescription(string $aiDescription): self
    {
        $this->aiDescription = $aiDescription;
        return $this;
    }

    public function getDetectedAt(): \DateTimeImmutable
    {
        return $this->detectedAt;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;
        return $this;
    }
}
