<?php

namespace App\Entity;

use App\Enum\Month;
use App\Repository\AdviceRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: AdviceRepository::class)]
class Advice
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['advice:read'])]
    private ?int $id = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Groups(['advice:read'])]
    private ?string $content = null;

    /**
     * @var list<Month>
     */
    #[ORM\Column(type: Types::JSONB, enumType: Month::class)]
    #[Groups(['advice:read'])]
    private array $months = [];

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(string $content): static
    {
        $this->content = $content;

        return $this;
    }

    /**
     * @return list<Month>
     */
    public function getMonths(): array
    {
        return $this->months;
    }

    /**
     * @param list<Month> $months
     */
    public function setMonths(array $months): static
    {
        $this->months = $months;

        return $this;
    }
}
