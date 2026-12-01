<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity]
#[UniqueEntity(fields: ['nom'], message: 'Cette valeur existe déjà.')]
#[ORM\UniqueConstraint(name: 'uniq_formule_nom', fields: ['nom'])]
class FormuleAbonnement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private string $nom = '';

    #[ORM\Column]
    private int $maximumPrets = 3;

    #[ORM\Column]
    private int $dureePretJours = 21;

    #[ORM\Column]
    private int $penaliteJournaliereCentimes = 100;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(string $nom): self
    {
        $this->nom = $nom;

        return $this;
    }

    public function getMaximumPrets(): int
    {
        return $this->maximumPrets;
    }

    public function setMaximumPrets(int $maximumPrets): self
    {
        $this->maximumPrets = $maximumPrets;

        return $this;
    }

    public function getDureePretJours(): int
    {
        return $this->dureePretJours;
    }

    public function setDureePretJours(int $dureePretJours): self
    {
        $this->dureePretJours = $dureePretJours;

        return $this;
    }

    public function getPenaliteJournaliereCentimes(): int
    {
        return $this->penaliteJournaliereCentimes;
    }

    public function setPenaliteJournaliereCentimes(int $penaliteJournaliereCentimes): self
    {
        $this->penaliteJournaliereCentimes = $penaliteJournaliereCentimes;

        return $this;
    }

    public function __toString(): string
    {
        return $this->nom;
    }
}
