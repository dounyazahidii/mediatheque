<?php

declare(strict_types=1);

namespace App\Entity;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Reservation
{
    public const ATTENTE = 'attente';
    public const TRANSFERT = 'transfert';
    public const PRETE = 'prete';
    public const HONOREE = 'honoree';
    public const EXPIREE = 'expiree';
    public const ANNULEE = 'annulee';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Adherent $adherent = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Edition $edition = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Site $siteRetrait = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?Exemplaire $exemplaire = null;

    #[ORM\Column]
    private ?DateTimeImmutable $demandeeLe = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $limiteRetrait = null;

    #[ORM\Column(length: 14)]
    private string $statut = self::ATTENTE;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAdherent(): ?Adherent
    {
        return $this->adherent;
    }

    public function setAdherent(Adherent $adherent): self
    {
        $this->adherent = $adherent;

        return $this;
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

    public function getSiteRetrait(): ?Site
    {
        return $this->siteRetrait;
    }

    public function setSiteRetrait(Site $siteRetrait): self
    {
        $this->siteRetrait = $siteRetrait;

        return $this;
    }

    public function getExemplaire(): ?Exemplaire
    {
        return $this->exemplaire;
    }

    public function setExemplaire(?Exemplaire $exemplaire): self
    {
        $this->exemplaire = $exemplaire;

        return $this;
    }

    public function getDemandeeLe(): ?DateTimeImmutable
    {
        return $this->demandeeLe;
    }

    public function setDemandeeLe(DateTimeImmutable $demandeeLe): self
    {
        $this->demandeeLe = $demandeeLe;

        return $this;
    }

    public function getLimiteRetrait(): ?DateTimeImmutable
    {
        return $this->limiteRetrait;
    }

    public function setLimiteRetrait(?DateTimeImmutable $limiteRetrait): self
    {
        $this->limiteRetrait = $limiteRetrait;

        return $this;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): self
    {
        $this->statut = $statut;

        return $this;
    }

    public function __toString(): string
    {
        return ($this->edition?->getOeuvre()?->getTitre() ?? '') . ' · ' . ($this->adherent?->getNom() ?? '');
    }
}
