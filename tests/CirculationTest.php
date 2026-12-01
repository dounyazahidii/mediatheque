<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\Adherent;
use App\Entity\Edition;
use App\Entity\Exemplaire;
use App\Entity\FormuleAbonnement;
use App\Entity\Oeuvre;
use App\Entity\Pret;
use App\Entity\Reservation;
use App\Entity\Site;
use App\Entity\Transfert;
use App\Service\Circulation;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class CirculationTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private Circulation $circulation;
    private DateTimeImmutable $date;
    private Site $centre;
    private Site $annexe;
    private Exemplaire $copie;
    private Exemplaire $autreCopie;
    private Adherent $lecteur;
    private Adherent $premier;
    private Adherent $second;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->circulation = self::getContainer()->get(Circulation::class);
        $this->em->getConnection()->beginTransaction();
        $this->date = new DateTimeImmutable('2026-11-15 10:00:00+00:00');
        $this->centre = (new Site())->setNom('Centre test')->setAdresse('Agadir');
        $this->annexe = (new Site())->setNom('Annexe test')->setAdresse('Agadir');
        $formule = (new FormuleAbonnement())->setNom('Formule test')->setMaximumPrets(1)->setDureePretJours(10)
            ->setPenaliteJournaliereCentimes(250);
        $oeuvre = (new Oeuvre())->setTitre('Les chemins du Souss')->setTypeDocument('livre');
        $edition = (new Edition())->setOeuvre($oeuvre)->setEditeur('Test');
        $autreEdition = (new Edition())->setOeuvre($oeuvre)->setEditeur('Poche');
        $this->copie = (new Exemplaire())->setEdition($edition)->setSite($this->centre)->setCodeInventaire('TEST-A');
        $this->autreCopie = (new Exemplaire())->setEdition($autreEdition)->setSite($this->annexe)->setCodeInventaire('TEST-B');
        $this->lecteur = $this->adherent('lecteur', $formule);
        $this->premier = $this->adherent('premier', $formule);
        $this->second = $this->adherent('second', $formule);

        foreach ([$this->centre, $this->annexe, $formule, $oeuvre, $edition, $autreEdition, $this->copie, $this->autreCopie,
            $this->lecteur, $this->premier, $this->second] as $entite) {
            $this->em->persist($entite);
        }
        $this->em->flush();
    }

    protected function tearDown(): void
    {
        if (isset($this->em) && $this->em->getConnection()->isTransactionActive()) {
            $this->em->getConnection()->rollBack();
        }
        parent::tearDown();
    }

    public function testLaFormuleFixeLaDureeEtLimiteLesPrets(): void
    {
        $pret = $this->circulation->emprunter($this->lecteur, $this->copie, $this->date);
        self::assertEquals($this->date->modify('+10 days'), $pret->getDateRetourPrevue());

        $this->expectExceptionMessage('limite de prêts');
        $this->circulation->emprunter($this->lecteur, $this->autreCopie, $this->date);
    }

    public function testUnExemplaireDejaPreteNePeutPasEtrePreteDeNouveau(): void
    {
        $this->circulation->emprunter($this->lecteur, $this->copie, $this->date);
        $this->expectExceptionMessage('exemplaire est indisponible');
        $this->circulation->emprunter($this->premier, $this->copie, $this->date);
    }

    public function testRenouvellementRefuseSiQuelquunAttend(): void
    {
        $pret = $this->circulation->emprunter($this->lecteur, $this->copie, $this->date);
        $reservation = $this->circulation->reserver($this->premier, $this->copie->getEdition(), $this->centre, $this->date);
        self::assertSame(Reservation::ATTENTE, $reservation->getStatut());

        $this->expectExceptionMessage('attend cette édition');
        $this->circulation->prolonger($pret, $this->date->modify('+1 day'));
    }

    public function testRenouvellementSansFile(): void
    {
        $pret = $this->circulation->emprunter($this->lecteur, $this->copie, $this->date);
        $this->circulation->prolonger($pret, $this->date->modify('+1 day'));

        self::assertEquals($this->date->modify('+20 days'), $pret->getDateRetourPrevue());
    }

    public function testRetourSertLaPersonneLaPlusAnciennePuisExpire(): void
    {
        $pret = $this->circulation->emprunter($this->lecteur, $this->copie, $this->date);
        $edition = $this->copie->getEdition();
        $premiere = $this->circulation->reserver($this->premier, $edition, $this->centre, $this->date->modify('+1 hour'));
        $suivante = $this->circulation->reserver($this->second, $edition, $this->centre, $this->date->modify('+2 hours'));
        $this->circulation->rendre($pret, Pret::RETOUR, $this->date->modify('+1 day'));

        self::assertSame(Reservation::PRETE, $premiere->getStatut());
        self::assertSame(Reservation::ATTENTE, $suivante->getStatut());
        self::assertEquals($this->date->modify('+3 days'), $premiere->getLimiteRetrait());

        $this->circulation->actualiser($edition, $this->date->modify('+3 days'));
        self::assertSame(Reservation::EXPIREE, $premiere->getStatut());
        self::assertSame(Reservation::PRETE, $suivante->getStatut());
    }

    public function testLeDelaiCommenceALaReceptionAuSiteChoisi(): void
    {
        $reservation = $this->circulation->reserver($this->premier, $this->copie->getEdition(), $this->annexe, $this->date);
        self::assertSame(Reservation::TRANSFERT, $reservation->getStatut());
        self::assertNull($reservation->getLimiteRetrait());
        $transfert = $this->em->getRepository(Transfert::class)->findOneBy(['reservation' => $reservation]);
        self::assertNotNull($transfert);
        $this->circulation->recevoir($transfert, $this->date->modify('+1 day'));

        self::assertSame($this->annexe, $this->copie->getSite());
        self::assertSame(Reservation::PRETE, $reservation->getStatut());
        self::assertEquals($this->date->modify('+3 days'), $reservation->getLimiteRetrait());
    }

    public function testRetardEtPerte(): void
    {
        $pret = $this->circulation->emprunter($this->lecteur, $this->copie, $this->date);
        $this->circulation->rendre($pret, Pret::PERDU, $this->date->modify('+13 days'));
        self::assertSame(750, $pret->getPenaliteCentimes());
        self::assertSame(Exemplaire::PERDU, $this->copie->getEtat());

        $this->expectExceptionMessage('exemplaire est indisponible');
        $this->circulation->emprunter($this->premier, $this->copie, $this->date->modify('+14 days'));
    }

    public function testRetourAbimeNeSertPasUneReservation(): void
    {
        $pret = $this->circulation->emprunter($this->lecteur, $this->copie, $this->date);
        $reservation = $this->circulation->reserver($this->premier, $this->copie->getEdition(), $this->centre, $this->date);
        $this->circulation->rendre($pret, Pret::ABIME, $this->date->modify('+1 day'));

        self::assertSame(Exemplaire::ABIME, $this->copie->getEtat());
        self::assertSame(Reservation::ATTENTE, $reservation->getStatut());
        self::assertNull($reservation->getExemplaire());

        $this->circulation->remettreEnService($this->copie, $this->date->modify('+2 days'));
        self::assertSame(Exemplaire::BON, $this->copie->getEtat());
        self::assertSame(Reservation::PRETE, $reservation->getStatut());
    }

    private function adherent(string $nom, FormuleAbonnement $formule): Adherent
    {
        return (new Adherent())->setNom($nom)->setEmail($nom.'@test.invalid')->setFormule($formule)
            ->setFinAbonnement($this->date->modify('+90 days'));
    }
}
