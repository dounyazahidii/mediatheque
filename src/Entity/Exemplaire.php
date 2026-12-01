<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity]
#[UniqueEntity(fields: ['codeInventaire'], message: 'Cette valeur existe déjà.')]
#[ORM\UniqueConstraint(name: 'uniq_exemplaire_inventaire', fields: ['codeInventaire'])]
class Exemplaire
{
    public const BON = 'bon';
    public const ABIME = 'abime';
    public const PERDU = 'perdu';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Edition $edition = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Site $site = null;

    #[ORM\Column(length: 45)]
    private string $codeInventaire = '';

    #[ORM\Column(length: 12)]
    private string $etat = self::BON;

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

    public function getSite(): ?Site
    {
        return $this->site;
    }

    public function setSite(Site $site): self
    {
        $this->site = $site;

        return $this;
    }

    public function getCodeInventaire(): string
    {
        return $this->codeInventaire;
    }

    public function setCodeInventaire(string $codeInventaire): self
    {
        $this->codeInventaire = $codeInventaire;

        return $this;
    }

    public function getEtat(): string
    {
        return $this->etat;
    }

    public function setEtat(string $etat): self
    {
        $this->etat = $etat;

        return $this;
    }

    public function __toString(): string
    {
        return $this->codeInventaire . ' · ' . ($this->edition?->getOeuvre()?->getTitre() ?? '');
    }
}
