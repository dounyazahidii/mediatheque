<?php

declare(strict_types=1);

namespace App\Entity;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Transfert
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Exemplaire $exemplaire = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Site $siteDepart = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Site $siteArrivee = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?Reservation $reservation = null;

    #[ORM\Column]
    private ?DateTimeImmutable $departLe = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $recuLe = null;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getSiteDepart(): ?Site
    {
        return $this->siteDepart;
    }

    public function setSiteDepart(Site $siteDepart): self
    {
        $this->siteDepart = $siteDepart;

        return $this;
    }

    public function getSiteArrivee(): ?Site
    {
        return $this->siteArrivee;
    }

    public function setSiteArrivee(Site $siteArrivee): self
    {
        $this->siteArrivee = $siteArrivee;

        return $this;
    }

    public function getReservation(): ?Reservation
    {
        return $this->reservation;
    }

    public function setReservation(?Reservation $reservation): self
    {
        $this->reservation = $reservation;

        return $this;
    }

    public function getDepartLe(): ?DateTimeImmutable
    {
        return $this->departLe;
    }

    public function setDepartLe(DateTimeImmutable $departLe): self
    {
        $this->departLe = $departLe;

        return $this;
    }

    public function getRecuLe(): ?DateTimeImmutable
    {
        return $this->recuLe;
    }

    public function setRecuLe(?DateTimeImmutable $recuLe): self
    {
        $this->recuLe = $recuLe;

        return $this;
    }

    public function __toString(): string
    {
        return ($this->exemplaire?->getCodeInventaire() ?? '') . ' → ' . ($this->siteArrivee?->getNom() ?? '');
    }
}
