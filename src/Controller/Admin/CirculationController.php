<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Adherent;
use App\Entity\Exemplaire;
use App\Entity\Pret;
use App\Entity\Reservation;
use App\Entity\Site;
use App\Entity\Transfert;
use App\Service\Circulation;
use Doctrine\ORM\EntityManagerInterface;
use DateTimeImmutable;
use DateTimeZone;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/gestion')]
#[IsGranted('ROLE_BIBLIOTHECAIRE')]
final class CirculationController extends AbstractController
{
    #[Route('', name: 'gestion_circulation', methods: ['GET'])]
    public function index(Request $request, EntityManagerInterface $em): Response
    {
        $code = mb_substr(trim($request->query->getString('code')), 0, 45);
        $retard = $request->query->getBoolean('retard');
        $exemplaires = $em->getRepository(Exemplaire::class);
        $copieRecherchee = $code === '' ? null : $exemplaires->findOneBy(['codeInventaire' => $code]);
        $maintenant = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $prets = $em->getRepository(Pret::class)->findBy(['dateRetourEffective' => null], ['dateRetourPrevue' => 'ASC']);
        $transferts = $em->getRepository(Transfert::class)->findBy(['recuLe' => null], ['departLe' => 'ASC']);
        $reservations = $em->getRepository(Reservation::class)->findBy(
            ['statut' => [Reservation::ATTENTE, Reservation::TRANSFERT, Reservation::PRETE]], ['demandeeLe' => 'ASC'],
        );
        $retards = array_filter($prets, static fn (Pret $pret) => $pret->getDateRetourPrevue() < $maintenant);
        $pretes = array_filter($reservations, static fn (Reservation $reservation) =>
            $reservation->getStatut() === Reservation::PRETE && $reservation->getLimiteRetrait() > $maintenant);

        return $this->render('admin/circulation.html.twig', [
            'adherents' => $em->getRepository(Adherent::class)->findBy([], ['nom' => 'ASC']),
            'exemplaires' => $exemplaires->findBy(['etat' => Exemplaire::BON], ['codeInventaire' => 'ASC']),
            'horsService' => $exemplaires->findBy(['etat' => [Exemplaire::ABIME, Exemplaire::PERDU]], ['codeInventaire' => 'ASC']),
            'sites' => $em->getRepository(Site::class)->findBy([], ['nom' => 'ASC']),
            'prets' => array_filter($retard ? $retards : $prets, static fn (Pret $pret) =>
                $code === '' || $copieRecherchee === $pret->getExemplaire()),
            'transferts' => $transferts,
            'reservations' => $reservations,
            'code' => $code,
            'copieRecherchee' => $copieRecherchee,
            'retard' => $retard,
            'nombreRetards' => count($retards),
            'nombrePretes' => count($pretes),
            'maintenant' => $maintenant,
        ]);
    }

    #[Route('/preter', name: 'gestion_preter', methods: ['POST'])]
    public function emprunter(Request $requete, EntityManagerInterface $em, Circulation $circulation): Response
    {
        return $this->operation($requete, 'preter', function () use ($requete, $em, $circulation): void {
            $adherent = $em->find(Adherent::class, $requete->request->getInt('adherent'));
            $exemplaire = $em->find(Exemplaire::class, $requete->request->getInt('exemplaire'));
            if (!$adherent || !$exemplaire) {
                throw new \DomainException('Sélectionne un adhérent et un exemplaire.');
            }
            $circulation->emprunter($adherent, $exemplaire);
        }, 'Le prêt a été enregistré.');
    }

    #[Route('/pret/{id<\d+>}/cloturer', name: 'gestion_cloturer', methods: ['POST'])]
    public function cloturer(Pret $pret, Request $requete, Circulation $circulation): Response
    {
        return $this->operation($requete, 'cloturer-'.$pret->getId(),
            fn () => $circulation->rendre($pret, $requete->request->getString('issue')), 'Le prêt a été clôturé.');
    }

    #[Route('/pret/{id<\d+>}/prolonger', name: 'gestion_prolonger', methods: ['POST'])]
    public function prolonger(Pret $pret, Request $requete, Circulation $circulation): Response
    {
        return $this->operation($requete, 'prolonger-'.$pret->getId(),
            fn () => $circulation->prolonger($pret), 'Le prêt a été prolongé.');
    }

    #[Route('/transferer', name: 'gestion_transferer', methods: ['POST'])]
    public function transferer(Request $requete, EntityManagerInterface $em, Circulation $circulation): Response
    {
        return $this->operation($requete, 'transferer', function () use ($requete, $em, $circulation): void {
            $exemplaire = $em->find(Exemplaire::class, $requete->request->getInt('exemplaire'));
            $site = $em->find(Site::class, $requete->request->getInt('site'));
            if (!$exemplaire || !$site) {
                throw new \DomainException('Sélectionne un exemplaire et un site d’arrivée.');
            }
            $circulation->transferer($exemplaire, $site);
        }, 'Le transfert a été enregistré.');
    }

    #[Route('/transfert/{id<\d+>}/recevoir', name: 'gestion_recevoir', methods: ['POST'])]
    public function recevoir(Transfert $transfert, Request $requete, Circulation $circulation): Response
    {
        return $this->operation($requete, 'recevoir-'.$transfert->getId(),
            fn () => $circulation->recevoir($transfert), 'L’exemplaire est arrivé à destination.');
    }

    #[Route('/reservations/actualiser', name: 'gestion_actualiser', methods: ['POST'])]
    public function actualiser(Request $requete, EntityManagerInterface $em, Circulation $circulation): Response
    {
        return $this->operation($requete, 'actualiser', function () use ($em, $circulation): void {
            $reservations = $em->getRepository(Reservation::class)->findBy(['statut' => [Reservation::ATTENTE, Reservation::PRETE]]);
            $editions = [];
            foreach ($reservations as $reservation) {
                $edition = $reservation->getEdition();
                $editions[$edition->getId()] = $edition;
            }
            foreach ($editions as $edition) {
                $circulation->actualiser($edition);
            }
        }, 'Les files de réservation sont à jour.');
    }

    #[Route('/exemplaire/{id<\d+>}/remettre-en-service', name: 'gestion_remettre', methods: ['POST'])]
    public function remettre(Exemplaire $exemplaire, Request $requete, Circulation $circulation): Response
    {
        return $this->operation($requete, 'remettre-'.$exemplaire->getId(),
            fn () => $circulation->remettreEnService($exemplaire), 'L’exemplaire a été remis en service.');
    }

    private function operation(Request $requete, string $token, callable $action, string $confirmation): Response
    {
        if (!$this->isCsrfTokenValid($token, $requete->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Formulaire expiré.');
        }

        try {
            $action();
            $this->addFlash('succes', $confirmation);
        } catch (\DomainException $exception) {
            $this->addFlash('erreur', $exception->getMessage());
        }

        return $this->redirectToRoute('gestion_circulation');
    }
}
