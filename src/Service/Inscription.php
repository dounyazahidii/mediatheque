<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Adherent;
use App\Entity\Compte;
use App\Entity\FormuleAbonnement;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class Inscription
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
    }

    public function creer(string $nom, string $email, string $motDePasse, string $role): Compte
    {
        if (!in_array($role, Compte::rolesInscriptionPublique(), true)) {
            throw new \DomainException('Ce rôle est réservé à la création de comptes dans l’administration.');
        }

        $compte = (new Compte())->setEmail($email)->setRole($role)->setNomInscription(trim($nom));
        $email = $compte->getEmail();

        if ($this->em->getRepository(Compte::class)->count(['email' => $email])
            || $this->em->getRepository(Adherent::class)->count(['email' => $email])) {
            throw new \DomainException('Cette adresse est déjà associée à une inscription. Connecte-toi ou contacte la médiathèque.');
        }

        if ($role === Compte::ADHERENT) {
            $formules = $this->em->getRepository(FormuleAbonnement::class);
            $formule = $formules->findOneBy(['nom' => 'Découverte']) ?? $formules->findOneBy([], ['maximumPrets' => 'ASC', 'id' => 'ASC']);
            if (!$formule) {
                throw new \DomainException('Les inscriptions adhérent seront ouvertes dès qu’une formule sera configurée.');
            }

            $adherent = (new Adherent())->setNom($compte->getNomInscription())->setEmail($email)->setFormule($formule)
                ->setFinAbonnement(new DateTimeImmutable('+1 year', new DateTimeZone('UTC')));
            $compte->setAdherent($adherent);
            $this->em->persist($adherent);
        } else {
            $compte->soumettreDemande();
        }

        $compte->setPassword($this->hasher->hashPassword($compte, $motDePasse));
        $this->em->persist($compte);

        try {
            $this->em->flush();
        } catch (UniqueConstraintViolationException $exception) {
            throw new \DomainException('Cette adresse est déjà associée à une inscription. Connecte-toi ou contacte la médiathèque.', 0, $exception);
        }

        return $compte;
    }
}
