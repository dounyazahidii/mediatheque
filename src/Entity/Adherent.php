<?php

declare(strict_types=1);

namespace App\Entity;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity]
#[UniqueEntity(fields: ['email'], message: 'Cette valeur existe déjà.')]
#[ORM\UniqueConstraint(name: 'uniq_adherent_email', fields: ['email'])]
class Adherent
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    private string $nom = '';

    #[ORM\Column(length: 180)]
    private string $email = '';

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?FormuleAbonnement $formule = null;

    #[ORM\Column]
    private ?DateTimeImmutable $finAbonnement = null;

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

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = $email;

        return $this;
    }

    public function getFormule(): ?FormuleAbonnement
    {
        return $this->formule;
    }

    public function setFormule(FormuleAbonnement $formule): self
    {
        $this->formule = $formule;

        return $this;
    }

    public function getFinAbonnement(): ?DateTimeImmutable
    {
        return $this->finAbonnement;
    }

    public function setFinAbonnement(DateTimeImmutable $finAbonnement): self
    {
        $this->finAbonnement = $finAbonnement;

        return $this;
    }

    public function __toString(): string
    {
        return $this->nom;
    }
}
