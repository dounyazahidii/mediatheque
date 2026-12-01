<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Adherent;
use App\Entity\Compte;
use App\Entity\Pret;
use App\Entity\Reservation;
use App\Service\Circulation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADHERENT')]
final class EspaceController extends AbstractController
{
    #[Route('/mon-espace', name: 'espace', methods: ['GET'])]
    public function espace(EntityManagerInterface $em, Circulation $circulation): Response
    {
        $adherent = $this->adherent();
        $reservations = $em->getRepository(Reservation::class);
        $editions = [];
        foreach ($reservations->findBy(['adherent' => $adherent, 'statut' => [Reservation::ATTENTE, Reservation::PRETE]]) as $reservation) {
            $edition = $reservation->getEdition();
            $editions[$edition->getId()] = $edition;
        }
        foreach ($editions as $edition) {
            $circulation->actualiser($edition);
        }

        return $this->render('espace/index.html.twig', [
            'adherent' => $adherent,
            'actifs' => $em->getRepository(Pret::class)->findBy(['adherent' => $adherent, 'dateRetourEffective' => null], ['dateRetourPrevue' => 'ASC']),
            'historique' => $em->createQueryBuilder()->select('p')->from(Pret::class, 'p')
                ->where('p.adherent = :adherent AND p.dateRetourEffective IS NOT NULL')
                ->setParameter('adherent', $adherent)->orderBy('p.dateRetourEffective', 'DESC')->getQuery()->getResult(),
            'reservations' => $reservations->findBy(['adherent' => $adherent], ['demandeeLe' => 'DESC']),
        ]);
    }

    #[Route('/mon-espace/pret/{id<\d+>}/prolonger', name: 'espace_prolonger', methods: ['POST'])]
    public function prolonger(Pret $pret, Request $request, Circulation $circulation): Response
    {
        if ($pret->getAdherent() !== $this->adherent() || !$this->isCsrfTokenValid('prolonger-'.$pret->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            $circulation->prolonger($pret);
            $this->addFlash('succes', 'Le prêt a été prolongé.');
        } catch (\DomainException $exception) {
            $this->addFlash('erreur', $exception->getMessage());
        }

        return $this->redirectToRoute('espace');
    }

    #[Route('/mon-espace/reservation/{id<\d+>}/annuler', name: 'espace_annuler', methods: ['POST'])]
    public function annuler(Reservation $reservation, Request $request, Circulation $circulation): Response
    {
        if ($reservation->getAdherent() !== $this->adherent() || !$this->isCsrfTokenValid('annuler-'.$reservation->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            $circulation->annuler($reservation);
            $this->addFlash('succes', 'La réservation a été annulée.');
        } catch (\DomainException $exception) {
            $this->addFlash('erreur', $exception->getMessage());
        }

        return $this->redirectToRoute('espace');
    }

    private function adherent(): Adherent
    {
        $compte = $this->getUser();
        if (!$compte instanceof Compte || !$compte->getAdherent()) {
            throw $this->createAccessDeniedException('Ce compte n’est pas relié à un adhérent.');
        }

        return $compte->getAdherent();
    }
}
