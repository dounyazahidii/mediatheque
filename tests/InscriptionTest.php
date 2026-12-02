<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\Adherent;
use App\Entity\Compte;
use App\Entity\FormuleAbonnement;
use App\Service\Inscription;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class InscriptionTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private Inscription $inscription;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->inscription = self::getContainer()->get(Inscription::class);
        $this->em->getConnection()->beginTransaction();
        $this->em->persist((new FormuleAbonnement())->setNom('Découverte')->setMaximumPrets(2));
        $this->em->flush();
    }

    protected function tearDown(): void
    {
        if (isset($this->em) && $this->em->getConnection()->isTransactionActive()) {
            $this->em->getConnection()->rollBack();
        }
        parent::tearDown();
    }

    public function testLeCompteAdherentEstActifEtSonMotDePasseEstHache(): void
    {
        $compte = $this->inscription->creer(' Adhérente Démo ', ' ADHERENTE@example.test ', 'Demo-Inscription-2026', Compte::ADHERENT);

        self::assertSame(['ROLE_ADHERENT'], $compte->getRoles());
        self::assertSame('adherente@example.test', $compte->getEmail());
        self::assertSame('Adhérente Démo', $compte->getAdherent()->getNom());
        self::assertSame('Découverte', $compte->getAdherent()->getFormule()->getNom());
        self::assertTrue($compte->isAccesValide());
        self::assertNotSame('Demo-Inscription-2026', $compte->getPassword());
        self::assertTrue(self::getContainer()->get(UserPasswordHasherInterface::class)->isPasswordValid($compte, 'Demo-Inscription-2026'));
    }

    public function testSeuleUneValidationOuvreUnAccesBibliothecaire(): void
    {
        $compte = $this->inscription->creer('Bibliothécaire Démo', 'personnel@example.test', 'Demo-Inscription-2026', Compte::BIBLIOTHECAIRE);

        self::assertSame(Compte::BIBLIOTHECAIRE, $compte->getRole());
        self::assertFalse($compte->isAccesValide());
        self::assertSame([], $compte->getRoles());
        self::assertNull($compte->getAdherent());
        self::assertTrue($compte->validerDemande());
        self::assertSame([Compte::BIBLIOTHECAIRE], $compte->getRoles());
        self::assertFalse($compte->validerDemande());
    }

    public function testLeServicePublicRefuseLeRoleAdministrateur(): void
    {
        $this->expectExceptionMessage('réservé à la création de comptes');
        $this->inscription->creer('Administrateur fictif', 'admin-public@example.test', 'Demo-Inscription-2026', Compte::ADMIN);
    }

    public function testUneAncienneDemandeAdministrateurNePeutPasEtreValidee(): void
    {
        $compte = (new Compte())->setRole(Compte::BIBLIOTHECAIRE);
        $compte->soumettreDemande();
        $compte->setRole(Compte::ADMIN);

        self::assertFalse($compte->validerDemande());
        self::assertSame([], $compte->getRoles());
        self::assertSame([Compte::ADMIN], (new Compte())->setRole(Compte::ADMIN)->getRoles());
    }

    public function testUneInscriptionNePeutPasReprendreUneFicheExistante(): void
    {
        $formule = $this->em->getRepository(FormuleAbonnement::class)->findOneBy(['nom' => 'Découverte']);
        $fiche = (new Adherent())->setNom('Adhérent existant')->setEmail('existant@example.test')
            ->setFormule($formule)->setFinAbonnement(new \DateTimeImmutable('+1 year'));
        $this->em->persist($fiche);
        $this->em->flush();

        $this->expectExceptionMessage('déjà associée');
        $this->inscription->creer('Autre personne', 'existant@example.test', 'Demo-Inscription-2026', Compte::ADHERENT);
    }
}
