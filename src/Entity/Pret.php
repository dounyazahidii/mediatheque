<?php

declare(strict_types=1);

namespace App\Entity;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Pret
{
    public const RETOUR = 'retour';
    public const ABIME = 'abime';
    public const PERDU = 'perdu';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Adherent $adherent = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Exemplaire $exemplaire = null;

    #[ORM\Column]
    private ?DateTimeImmutable $datePret = null;

    #[ORM\Column]
    private ?DateTimeImmutable $dateRetourPrevue = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $dateRetourEffective = null;

    #[ORM\Column(length: 12, nullable: true)]
    private ?string $issue = null;

    #[ORM\Column]
    private int $penaliteCentimes = 0;

    #[ORM\Column]
    private int $tarifRetardCentimes = 0;

    public function getTarifRetardCentimes(): int
    {
        return $this->tarifRetardCentimes;
    }

    public function setTarifRetardCentimes(int $tarif): self
    {
        $this->tarifRetardCentimes = $tarif;

        return $this;
    }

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

    public function getExemplaire(): ?Exemplaire
    {
        return $this->exemplaire;
    }

    public function setExemplaire(Exemplaire $exemplaire): self
    {
        $this->exemplaire = $exemplaire;

        return $this;
    }

    public function getDatePret(): ?DateTimeImmutable
    {
        return $this->datePret;
    }

    public function setDatePret(DateTimeImmutable $datePret): self
    {
        $this->datePret = $datePret;

        return $this;
    }

    public function getDateRetourPrevue(): ?DateTimeImmutable
    {
        return $this->dateRetourPrevue;
    }

    public function setDateRetourPrevue(DateTimeImmutable $dateRetourPrevue): self
    {
        $this->dateRetourPrevue = $dateRetourPrevue;

        return $this;
    }

    public function getDateRetourEffective(): ?DateTimeImmutable
    {
        return $this->dateRetourEffective;
    }

    public function setDateRetourEffective(?DateTimeImmutable $dateRetourEffective): self
    {
        $this->dateRetourEffective = $dateRetourEffective;

        return $this;
    }

    public function getIssue(): ?string
    {
        return $this->issue;
    }

    public function setIssue(?string $issue): self
    {
        $this->issue = $issue;

        return $this;
    }

    public function getPenaliteCentimes(): int
    {
        return $this->penaliteCentimes;
    }

    public function setPenaliteCentimes(int $penaliteCentimes): self
    {
        $this->penaliteCentimes = $penaliteCentimes;

        return $this;
    }

    public function __toString(): string
    {
        return ($this->exemplaire?->getCodeInventaire() ?? '') . ' · ' . ($this->adherent?->getNom() ?? '');
    }
}
