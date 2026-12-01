<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Compte;
use App\Entity\Edition;
use App\Entity\Oeuvre;
use App\Entity\Site;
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
    public function catalogue(Request $request, EntityManagerInterface $em): Response
    {
        $texte = mb_substr(trim($request->query->getString('q')), 0, 100);
        $type = $request->query->getString('type');
        $page = max(1, min(1000, $request->query->getInt('page', 1)));

        $query = $em->createQueryBuilder()->select('o')->from(Oeuvre::class, 'o');
        if ($texte !== '') {
            $query->andWhere('o.titre LIKE :texte OR EXISTS (
                SELECT e.id FROM App\Entity\Edition e
                LEFT JOIN App\Entity\Contribution c WITH c.edition = e
                LEFT JOIN c.contributeur personne
                WHERE e.oeuvre = o AND (e.isbn = :isbn OR personne.nom LIKE :texte)
            )')->setParameter('texte', '%'.$texte.'%')->setParameter('isbn', preg_replace('/[\s-]/', '', $texte));
        }
        if (in_array($type, ['livre', 'bd', 'dvd'], true)) {
            $query->andWhere('o.typeDocument = :type')->setParameter('type', $type);
        }

        $total = (int) (clone $query)->select('COUNT(o.id)')->getQuery()->getSingleScalarResult();
        $page = min($page, max(1, (int) ceil($total / 15)));
        $documents = $query->orderBy('o.titre', 'ASC')->addOrderBy('o.id', 'ASC')
            ->setFirstResult(($page - 1) * 15)->setMaxResults(15)->getQuery()->getResult();

        return $this->render('catalogue/index.html.twig', compact('documents', 'texte', 'type', 'total', 'page'));
    }

    #[Route('/catalogue/{id<\d+>}', name: 'catalogue_oeuvre', methods: ['GET'])]
    public function oeuvre(Oeuvre $oeuvre, EntityManagerInterface $em): Response
    {
        $copies = $em->getConnection()->fetchAllAssociative(
            "SELECT x.edition_id, s.nom, SUM(CASE WHEN x.etat = 'bon'
                AND NOT EXISTS (SELECT 1 FROM pret p WHERE p.exemplaire_id = x.id AND p.date_retour_effective IS NULL)
                AND NOT EXISTS (SELECT 1 FROM transfert t WHERE t.exemplaire_id = x.id AND t.recu_le IS NULL)
                AND NOT EXISTS (SELECT 1 FROM reservation r WHERE r.exemplaire_id = x.id AND
                    (r.statut = 'transfert' OR (r.statut = 'prete' AND r.limite_retrait > UTC_TIMESTAMP())))
                THEN 1 ELSE 0 END) AS disponibles
            FROM exemplaire x JOIN edition e ON e.id = x.edition_id JOIN site s ON s.id = x.site_id
            WHERE e.oeuvre_id = ? GROUP BY x.edition_id, s.id, s.nom ORDER BY s.nom",
            [$oeuvre->getId()],
        );

        return $this->render('catalogue/oeuvre.html.twig', [
            'oeuvre' => $oeuvre,
            'copies' => $copies,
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
