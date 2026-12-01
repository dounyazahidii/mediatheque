<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity]
#[UniqueEntity(fields: ['edition', 'contributeur', 'role'], message: 'Cette valeur existe déjà.')]
#[ORM\UniqueConstraint(name: 'uniq_contribution', fields: ['edition', 'contributeur', 'role'])]
class Contribution
{
    public const AUTEUR = 'auteur';
    public const TRADUCTEUR = 'traducteur';
    public const ILLUSTRATEUR = 'illustrateur';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Edition $edition = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Contributeur $contributeur = null;

    #[ORM\Column(length: 22)]
    private string $role = self::AUTEUR;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEdition(): ?Edition
    {
        return $this->edition;
    }

    public function setEdition(Edition $edition): self
    {
        $this->edition = $edition;

        return $this;
    }

    public function getContributeur(): ?Contributeur
    {
        return $this->contributeur;
    }

    public function setContributeur(Contributeur $contributeur): self
    {
        $this->contributeur = $contributeur;

        return $this;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function setRole(string $role): self
    {
        $this->role = $role;

        return $this;
    }

    public function __toString(): string
    {
        return ($this->contributeur?->getNom() ?? '') . ' · ' . $this->role;
    }
}
