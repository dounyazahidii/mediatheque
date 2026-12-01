<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Adherent;
use App\Entity\Edition;
use App\Entity\Exemplaire;
use App\Entity\Pret;
use App\Entity\Reservation;
use App\Entity\Site;
use App\Entity\Transfert;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use DomainException;

final class Circulation
{
    private const RESERVATIONS_ACTIVES = [Reservation::ATTENTE, Reservation::TRANSFERT, Reservation::PRETE];
    private const EXEMPLAIRE_BLOQUE = [Reservation::TRANSFERT, Reservation::PRETE];

    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function emprunter(Adherent $adherent, Exemplaire $exemplaire, ?DateTimeImmutable $maintenant = null): Pret
    {
        return $this->transaction($exemplaire->getEdition(), $maintenant, function (DateTimeImmutable $date) use ($adherent, $exemplaire): Pret {
            $this->em->refresh($adherent, LockMode::PESSIMISTIC_WRITE);
            $this->em->refresh($exemplaire);
            $this->verifierAbonnement($adherent, $date);
            $formule = $adherent->getFormule();
            $prets = $this->em->getRepository(Pret::class);

            if ($prets->count(['adherent' => $adherent, 'dateRetourEffective' => null]) >= $formule->getMaximumPrets()) {
                throw new DomainException('Cet adhérent a atteint sa limite de prêts.');
            }

            $this->traiterFile($exemplaire->getEdition(), $date);
            $reservation = $this->reservationAttribuee($exemplaire);
            if ($reservation && ($reservation->getStatut() !== Reservation::PRETE || $reservation->getAdherent() !== $adherent)) {
                throw new DomainException('Cet exemplaire est réservé à un autre retrait.');
            }

            if (!$this->estSurPlace($exemplaire)) {
                throw new DomainException('Cet exemplaire est indisponible.');
            }

            $pret = (new Pret())->setAdherent($adherent)->setExemplaire($exemplaire)->setDatePret($date)
                ->setDateRetourPrevue($date->modify(sprintf('+%d days', $formule->getDureePretJours())))
                ->setTarifRetardCentimes($formule->getPenaliteJournaliereCentimes());

            $reservation?->setStatut(Reservation::HONOREE);
            $this->em->persist($pret);

            return $pret;
        });
    }

    public function rendre(Pret $pret, string $issue, ?DateTimeImmutable $maintenant = null): void
    {
        if (!in_array($issue, [Pret::RETOUR, Pret::ABIME, Pret::PERDU], true)) {
            throw new DomainException('Cette issue de prêt est inconnue.');
        }

        $exemplaire = $pret->getExemplaire();
        $this->transaction($exemplaire->getEdition(), $maintenant, function (DateTimeImmutable $date) use ($pret, $exemplaire, $issue): void {
            $this->em->refresh($pret);
            $this->verifierPretEnCours($pret);
            $zone = new DateTimeZone('Africa/Casablanca');
            $due = $pret->getDateRetourPrevue()->setTimezone($zone)->setTime(0, 0);
            $jours = $date->setTimezone($zone)->setTime(0, 0);
            $retard = $jours > $due ? (int) $due->diff($jours)->days : 0;

            $pret->setDateRetourEffective($date)->setIssue($issue)->setPenaliteCentimes($retard * $pret->getTarifRetardCentimes());
            $exemplaire->setEtat(match ($issue) {
                Pret::PERDU => Exemplaire::PERDU,
                Pret::ABIME => Exemplaire::ABIME,
                default => Exemplaire::BON,
            });
            $this->em->flush();
            $this->traiterFile($exemplaire->getEdition(), $date);
        });
    }

    public function prolonger(Pret $pret, ?DateTimeImmutable $maintenant = null): void
    {
        $edition = $pret->getExemplaire()->getEdition();
        $this->transaction($edition, $maintenant, function (DateTimeImmutable $date) use ($pret, $edition): void {
            $this->em->refresh($pret);
            $this->verifierPretEnCours($pret);
            $adherent = $pret->getAdherent();
            $this->verifierAbonnement($adherent, $date);

            if ($pret->getDateRetourPrevue() < $date) {
                throw new DomainException('Un prêt en retard ne peut pas être prolongé.');
            }

            $this->traiterFile($edition, $date);
            $file = $this->em->getRepository(Reservation::class);
            if ($file->count(['edition' => $edition, 'statut' => Reservation::ATTENTE]) > 0) {
                throw new DomainException('Une personne attend cette édition.');
            }

            $pret->setDateRetourPrevue($pret->getDateRetourPrevue()->modify(sprintf('+%d days', $adherent->getFormule()->getDureePretJours())));
        });
    }

    public function reserver(Adherent $adherent, Edition $edition, Site $site, ?DateTimeImmutable $maintenant = null): Reservation
    {
        return $this->transaction($edition, $maintenant, function (DateTimeImmutable $date) use ($adherent, $edition, $site): Reservation {
            $this->em->refresh($adherent, LockMode::PESSIMISTIC_WRITE);
            $this->verifierAbonnement($adherent, $date);
            $this->traiterFile($edition, $date);
            $criteria = ['adherent' => $adherent, 'edition' => $edition, 'statut' => self::RESERVATIONS_ACTIVES];

            if ($this->em->getRepository(Reservation::class)->count($criteria) > 0) {
                throw new DomainException('Cet adhérent a déjà une réservation active pour cette édition.');
            }

            $reservation = (new Reservation())->setAdherent($adherent)->setEdition($edition)
                ->setSiteRetrait($site)->setDemandeeLe($date);
            $this->em->persist($reservation);
            $this->em->flush();
            $this->traiterFile($edition, $date);

            return $reservation;
        });
    }

    public function annuler(Reservation $reservation, ?DateTimeImmutable $maintenant = null): void
    {
        $this->transaction($reservation->getEdition(), $maintenant, function (DateTimeImmutable $date) use ($reservation): void {
            $this->em->refresh($reservation);
            if (!in_array($reservation->getStatut(), self::RESERVATIONS_ACTIVES, true)) {
                throw new DomainException('Cette réservation est déjà terminée.');
            }

            $reservation->setStatut(Reservation::ANNULEE);
            $this->em->flush();
            $this->traiterFile($reservation->getEdition(), $date);
        });
    }

    public function transferer(Exemplaire $exemplaire, Site $site, ?DateTimeImmutable $maintenant = null): Transfert
    {
        return $this->transaction($exemplaire->getEdition(), $maintenant, function (DateTimeImmutable $date) use ($exemplaire, $site): Transfert {
            $this->em->refresh($exemplaire);
            if ($exemplaire->getSite() === $site) {
                throw new DomainException('L’exemplaire est déjà sur ce site.');
            }

            $this->traiterFile($exemplaire->getEdition(), $date);
            if (!$this->estSurPlace($exemplaire) || $this->reservationAttribuee($exemplaire)) {
                throw new DomainException('Seul un exemplaire disponible peut être transféré.');
            }

            return $this->preparerTransfert($exemplaire, $site, $date);
        });
    }

    public function recevoir(Transfert $transfert, ?DateTimeImmutable $maintenant = null): void
    {
        $exemplaire = $transfert->getExemplaire();
        $this->transaction($exemplaire->getEdition(), $maintenant, function (DateTimeImmutable $date) use ($transfert, $exemplaire): void {
            $this->em->refresh($transfert);
            if ($transfert->getRecuLe()) {
                throw new DomainException('Ce transfert est déjà reçu.');
            }

            $transfert->setRecuLe($date);
            $exemplaire->setSite($transfert->getSiteArrivee());
            $reservation = $transfert->getReservation();
            if ($reservation?->getStatut() === Reservation::TRANSFERT) {
                $this->mettreDeCote($reservation, $date);
            }

            $this->em->flush();
            $this->traiterFile($exemplaire->getEdition(), $date);
        });
    }

    public function actualiser(Edition $edition, ?DateTimeImmutable $maintenant = null): void
    {
        $this->transaction($edition, $maintenant, fn (DateTimeImmutable $date) => $this->traiterFile($edition, $date));
    }

    public function remettreEnService(Exemplaire $exemplaire, ?DateTimeImmutable $maintenant = null): void
    {
        $this->transaction($exemplaire->getEdition(), $maintenant, function (DateTimeImmutable $date) use ($exemplaire): void {
            $this->em->refresh($exemplaire);
            if ($exemplaire->getEtat() === Exemplaire::BON) {
                throw new DomainException('Cet exemplaire est déjà en service.');
            }
            $exemplaire->setEtat(Exemplaire::BON);
            $this->em->flush();
            $this->traiterFile($exemplaire->getEdition(), $date);
        });
    }

    private function traiterFile(Edition $edition, DateTimeImmutable $date): void
    {
        $repository = $this->em->getRepository(Reservation::class);
        foreach ($repository->findBy(['edition' => $edition, 'statut' => Reservation::PRETE]) as $reservation) {
            if ($reservation->getLimiteRetrait() <= $date) {
                $reservation->setStatut(Reservation::EXPIREE);
            }
        }
        $this->em->flush();

        $copies = $this->em->getRepository(Exemplaire::class)->findBy(['edition' => $edition], ['id' => 'ASC']);
        $file = $repository->findBy(['edition' => $edition, 'statut' => Reservation::ATTENTE], ['demandeeLe' => 'ASC', 'id' => 'ASC']);

        foreach ($file as $reservation) {
            if (!$this->abonnementActif($reservation->getAdherent(), $date)) {
                $reservation->setStatut(Reservation::ANNULEE);
                continue;
            }

            $disponibles = array_filter($copies, fn (Exemplaire $copie) => $this->estSurPlace($copie) && !$this->reservationAttribuee($copie));
            if (!$disponibles) {
                break;
            }

            $locales = array_filter($disponibles, fn (Exemplaire $copie) => $copie->getSite() === $reservation->getSiteRetrait());
            $copie = reset($locales) ?: reset($disponibles);
            $reservation->setExemplaire($copie);

            if ($copie->getSite() === $reservation->getSiteRetrait()) {
                $this->mettreDeCote($reservation, $date);
            } else {
                $reservation->setStatut(Reservation::TRANSFERT);
                $this->preparerTransfert($copie, $reservation->getSiteRetrait(), $date)->setReservation($reservation);
            }
            $this->em->flush();
        }
    }

    private function mettreDeCote(Reservation $reservation, DateTimeImmutable $date): void
    {
        $reservation->setStatut(Reservation::PRETE)->setLimiteRetrait($date->modify('+48 hours'));
    }

    private function preparerTransfert(Exemplaire $exemplaire, Site $site, DateTimeImmutable $date): Transfert
    {
        $transfert = (new Transfert())->setExemplaire($exemplaire)->setSiteDepart($exemplaire->getSite())
            ->setSiteArrivee($site)->setDepartLe($date);
        $this->em->persist($transfert);

        return $transfert;
    }

    private function reservationAttribuee(Exemplaire $exemplaire): ?Reservation
    {
        return $this->em->getRepository(Reservation::class)->findOneBy(['exemplaire' => $exemplaire, 'statut' => self::EXEMPLAIRE_BLOQUE]);
    }

    private function estSurPlace(Exemplaire $exemplaire): bool
    {
        return $exemplaire->getEtat() === Exemplaire::BON
            && !$this->em->getRepository(Pret::class)->count(['exemplaire' => $exemplaire, 'dateRetourEffective' => null])
            && !$this->em->getRepository(Transfert::class)->count(['exemplaire' => $exemplaire, 'recuLe' => null]);
    }

    private function abonnementActif(Adherent $adherent, DateTimeImmutable $date): bool
    {
        return $adherent->getFormule() !== null && $adherent->getFinAbonnement()?->setTime(23, 59, 59) >= $date;
    }

    private function verifierAbonnement(Adherent $adherent, DateTimeImmutable $date): void
    {
        if (!$this->abonnementActif($adherent, $date)) {
            throw new DomainException('L’abonnement doit être actif.');
        }
    }

    private function verifierPretEnCours(Pret $pret): void
    {
        if ($pret->getDateRetourEffective()) {
            throw new DomainException('Ce prêt est déjà clôturé.');
        }
    }

    private function transaction(Edition $edition, ?DateTimeImmutable $date, callable $operations): mixed
    {
        $date ??= new DateTimeImmutable('now', new DateTimeZone('UTC'));

        try {
            return $this->em->getConnection()->transactional(function () use ($edition, $date, $operations): mixed {
                $this->em->refresh($edition, LockMode::PESSIMISTIC_WRITE);
                $resultat = $operations($date);
                $this->em->flush();

                return $resultat;
            });
        } catch (\Throwable $exception) {
            $this->em->clear();
            throw $exception;
        }
    }
}
