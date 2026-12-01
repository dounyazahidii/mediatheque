<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_BIBLIOTHECAIRE')]
final class StatistiquesController extends AbstractController
{
    #[Route('/gestion/statistiques', name: 'gestion_statistiques', methods: ['GET'])]
    public function statistiques(Connection $db): Response
    {
        $nombrePrets = (int) $db->fetchOne('SELECT COUNT(*) FROM pret');
        $nombreCopies = (int) $db->fetchOne('SELECT COUNT(*) FROM exemplaire');
        $plusEmpruntes = $db->fetchAllAssociative(
            'SELECT o.titre, COUNT(p.id) AS nombre FROM pret p
             JOIN exemplaire x ON p.exemplaire_id = x.id JOIN edition e ON x.edition_id = e.id
             JOIN oeuvre o ON e.oeuvre_id = o.id GROUP BY o.id, o.titre ORDER BY nombre DESC, o.titre LIMIT 10',
        );
        $jamaisEmpruntes = $db->fetchFirstColumn(
            'SELECT o.titre FROM oeuvre o WHERE NOT EXISTS
                (SELECT 1 FROM edition e JOIN exemplaire x ON x.edition_id = e.id JOIN pret p ON p.exemplaire_id = x.id WHERE e.oeuvre_id = o.id)
             ORDER BY o.titre LIMIT 20',
        );

        return $this->render('admin/statistiques.html.twig', [
            'nombrePrets' => $nombrePrets,
            'nombreCopies' => $nombreCopies,
            'tauxRotation' => $nombreCopies > 0 ? $nombrePrets / $nombreCopies : 0,
            'plusEmpruntes' => $plusEmpruntes,
            'jamaisEmpruntes' => $jamaisEmpruntes,
        ]);
    }
}
