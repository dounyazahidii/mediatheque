<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Compte;
use App\Entity\Edition;
use App\Entity\Oeuvre;
use App\Entity\Site;
use App\Repository\Catalogue;
use App\Service\Circulation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class CatalogueController extends AbstractController
{
    #[Route('/', name: 'catalogue', methods: ['GET'])]
    public function catalogue(Request $request, EntityManagerInterface $em, Catalogue $catalogue): Response
    {
        $texte = mb_substr(trim($request->query->getString('q')), 0, 100);
        $type = $request->query->getString('type');
        $type = in_array($type, ['livre', 'bd', 'dvd'], true) ? $type : '';
        $site = max(0, $request->query->getInt('site'));
        $dispo = $request->query->getBoolean('dispo');
        $page = max(1, min(1000, $request->query->getInt('page', 1)));

        return $this->render('catalogue/index.html.twig', $catalogue->chercher($texte, $type, $site, $dispo, $page) + [
            'filtres' => ['q' => $texte, 'type' => $type, 'site' => $site, 'dispo' => $dispo ? 1 : null],
            'sites' => $em->getRepository(Site::class)->findBy([], ['nom' => 'ASC']),
            'parPage' => Catalogue::PAR_PAGE,
        ]);
    }

    #[Route('/catalogue/{id<\d+>}', name: 'catalogue_oeuvre', methods: ['GET'])]
    public function oeuvre(Oeuvre $oeuvre, EntityManagerInterface $em, Catalogue $catalogue): Response
    {
        return $this->render('catalogue/oeuvre.html.twig', [
            'oeuvre' => $oeuvre,
            'copies' => $catalogue->parEdition([$oeuvre->getId()]),
            'sites' => $em->getRepository(Site::class)->findBy([], ['nom' => 'ASC']),
            'contributions' => $em->createQueryBuilder()
                ->select('c', 'p', 'e')->from(\App\Entity\Contribution::class, 'c')
                ->join('c.contributeur', 'p')->join('c.edition', 'e')->where('e.oeuvre = :oeuvre')
                ->setParameter('oeuvre', $oeuvre)->orderBy('c.role', 'ASC')->getQuery()->getResult(),
        ]);
    }

    #[Route('/catalogue/edition/{id<\d+>}/reserver', name: 'catalogue_reserver', methods: ['POST'])]
    #[IsGranted('ROLE_ADHERENT')]
    public function reserver(Edition $edition, Request $request, EntityManagerInterface $em, Circulation $circulation): Response
    {
        $oeuvreId = $edition->getOeuvre()->getId();
        if (!$this->isCsrfTokenValid('reserver-'.$edition->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Formulaire expiré.');
        }
        $compte = $this->getUser();
        if (!$compte instanceof Compte || !$compte->getAdherent()) {
            throw $this->createAccessDeniedException('Ce compte n’est pas relié à un adhérent.');
        }
        $site = $em->find(Site::class, $request->request->getInt('site'));
        if (!$site) {
            throw $this->createNotFoundException('Site de retrait introuvable.');
        }

        try {
            $circulation->reserver($compte->getAdherent(), $edition, $site);
            $this->addFlash('succes', 'Ta réservation a été enregistrée.');
        } catch (\DomainException $exception) {
            $this->addFlash('erreur', $exception->getMessage());
        }

        return $this->redirectToRoute('catalogue_oeuvre', ['id' => $oeuvreId]);
    }
}
