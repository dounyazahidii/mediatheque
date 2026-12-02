<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity]
#[UniqueEntity(fields: ['email'], message: 'Cette valeur existe déjà.')]
class Compte implements UserInterface, PasswordAuthenticatedUserInterface
{
    public const ADHERENT = 'ROLE_ADHERENT';
    public const BIBLIOTHECAIRE = 'ROLE_BIBLIOTHECAIRE';
    public const ADMIN = 'ROLE_ADMIN';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    private string $email = '';

    #[ORM\Column(length: 24)]
    private string $role = self::ADHERENT;

    #[ORM\Column(options: ['default' => true])]
    private bool $accesValide = true;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $nomInscription = null;

    #[ORM\Column]
    private string $password = '';

    private ?string $motDePasseClair = null;

    #[ORM\OneToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Adherent $adherent = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = mb_strtolower(trim($email));

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function setRole(string $role): self
    {
        if (!in_array($role, [self::ADHERENT, self::BIBLIOTHECAIRE, self::ADMIN], true)) {
            throw new \InvalidArgumentException('Ce rôle est inconnu.');
        }
        $this->role = $role;

        return $this;
    }

    public function getRoles(): array
    {
        return $this->accesValide ? [$this->role] : [];
    }

    /** @return array<string, string> */
    public static function libellesRoles(): array
    {
        return ['Adhérent' => self::ADHERENT, 'Bibliothécaire' => self::BIBLIOTHECAIRE, 'Administrateur' => self::ADMIN];
    }

    /** @return array<string, string> */
    public static function rolesInscriptionPublique(): array
    {
        return ['Adhérent' => self::ADHERENT, 'Bibliothécaire' => self::BIBLIOTHECAIRE];
    }

    public function getLibelleRole(): string
    {
        return array_search($this->role, self::libellesRoles(), true) ?: $this->role;
    }

    public function getNomInscription(): ?string
    {
        return $this->nomInscription;
    }

    public function setNomInscription(string $nom): self
    {
        $this->nomInscription = $nom;

        return $this;
    }

    public function isAccesValide(): bool
    {
        return $this->accesValide;
    }

    public function soumettreDemande(): void
    {
        if ($this->role !== self::BIBLIOTHECAIRE) {
            throw new \DomainException('Seul le rôle bibliothécaire peut faire l’objet d’une demande publique.');
        }

        $this->accesValide = false;
    }

    public function validerDemande(): bool
    {
        if ($this->accesValide || $this->role !== self::BIBLIOTHECAIRE) {
            return false;
        }

        $this->accesValide = true;

        return true;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): self
    {
        $this->password = $password;

        return $this;
    }

    public function getAdherent(): ?Adherent
    {
        return $this->adherent;
    }

    public function setAdherent(?Adherent $adherent): self
    {
        $this->adherent = $adherent;

        return $this;
    }

    public function getMotDePasseClair(): ?string
    {
        return $this->motDePasseClair;
    }

    public function setMotDePasseClair(?string $motDePasseClair): void
    {
        $this->motDePasseClair = $motDePasseClair;
    }

    #[Assert\Callback]
    public function verifierFiche(ExecutionContextInterface $context): void
    {
        if ($this->role === self::ADHERENT && !$this->adherent) {
            $context->buildViolation('Relie ce compte à une fiche d’adhérent.')->atPath('adherent')->addViolation();
        }
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
    }
}
