<?php

declare(strict_types=1);

namespace App\Repository;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;

final class Catalogue
{
    public const PAR_PAGE = 15;

    private const DISPONIBLE = "x.etat = 'bon'
        AND NOT EXISTS (SELECT 1 FROM pret p WHERE p.exemplaire_id = x.id AND p.date_retour_effective IS NULL)
        AND NOT EXISTS (SELECT 1 FROM transfert t WHERE t.exemplaire_id = x.id AND t.recu_le IS NULL)
        AND NOT EXISTS (SELECT 1 FROM reservation r WHERE r.exemplaire_id = x.id AND
            (r.statut = 'transfert' OR (r.statut = 'prete' AND r.limite_retrait > UTC_TIMESTAMP())))";

    public function __construct(private readonly Connection $db)
    {
    }

    public function chercher(string $texte, string $type, int $site, bool $dispo, int $page): array
    {
        $query = $this->db->createQueryBuilder()->from('oeuvre', 'o');

        if ($texte !== '') {
            $motif = '%'.strtr($texte, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->andWhere("o.titre LIKE :titre ESCAPE '!' OR EXISTS (
                SELECT e.id FROM edition e
                LEFT JOIN contribution c ON c.edition_id = e.id
                LEFT JOIN contributeur personne ON personne.id = c.contributeur_id
                WHERE e.oeuvre_id = o.id AND (e.isbn = :isbn OR personne.nom LIKE :nom ESCAPE '!')
            )")->setParameter('titre', $motif)->setParameter('nom', $motif)
                ->setParameter('isbn', preg_replace('/[\s-]/', '', $texte));
        }
        if ($type !== '') {
            $query->andWhere('o.type_document = :type')->setParameter('type', $type);
        }
        if ($site > 0 || $dispo) {
            $filtreCopies = 'SELECT 1 FROM exemplaire x JOIN edition e ON e.id = x.edition_id WHERE e.oeuvre_id = o.id';
            if ($site > 0) {
                $filtreCopies .= ' AND x.site_id = :site';
                $query->setParameter('site', $site);
            }
            if ($dispo) {
                $filtreCopies .= ' AND '.self::DISPONIBLE;
            }
            $query->andWhere('EXISTS ('.$filtreCopies.')');
        }

        $total = (int) (clone $query)->select('COUNT(o.id)')->fetchOne();
        $page = min($page, max(1, (int) ceil($total / self::PAR_PAGE)));
        $documents = $query->select('o.id', 'o.titre', 'o.type_document')
            ->orderBy('o.titre', 'ASC')->addOrderBy('o.id', 'ASC')
            ->setFirstResult(($page - 1) * self::PAR_PAGE)->setMaxResults(self::PAR_PAGE)->fetchAllAssociative();
        $documents = $this->enrichir($documents, $site);

        return compact('total', 'page', 'documents');
    }

    /** @param list<int> $oeuvres */
    public function parEdition(array $oeuvres): array
    {
        return $this->db->fetchAllAssociative(
            'SELECT e.oeuvre_id, x.edition_id, s.id AS site_id, s.nom, SUM(CASE WHEN '.self::DISPONIBLE.' THEN 1 ELSE 0 END) AS disponibles
            FROM exemplaire x JOIN edition e ON e.id = x.edition_id JOIN site s ON s.id = x.site_id
            WHERE e.oeuvre_id IN (?) GROUP BY e.oeuvre_id, x.edition_id, s.id, s.nom ORDER BY s.nom',
            [$oeuvres],
            [ArrayParameterType::INTEGER],
        );
    }

    private function enrichir(array $documents, int $site): array
    {
        if (!$documents) {
            return [];
        }
        $ids = array_column($documents, 'id');
        $auteurs = [];
        foreach ($this->db->fetchAllAssociative(
            "SELECT DISTINCT e.oeuvre_id, p.nom FROM edition e
             JOIN contribution c ON c.edition_id = e.id JOIN contributeur p ON p.id = c.contributeur_id
             WHERE e.oeuvre_id IN (?) AND c.role = 'auteur' ORDER BY p.nom",
            [$ids],
            [ArrayParameterType::INTEGER],
        ) as $auteur) {
            $auteurs[$auteur['oeuvre_id']][] = $auteur['nom'];
        }
        $couvertures = $this->db->fetchAllKeyValue(
            "SELECT oeuvre_id, MIN(NULLIF(couverture_url, '')) FROM edition WHERE oeuvre_id IN (?) GROUP BY oeuvre_id",
            [$ids],
            [ArrayParameterType::INTEGER],
        );
        $disponibilites = [];
        foreach ($this->parEdition($ids) as $copie) {
            if (($site === 0 || $site === (int) $copie['site_id']) && (int) $copie['disponibles'] > 0) {
                $disponibilites[$copie['oeuvre_id']][$copie['site_id']] = $copie['nom'];
            }
        }

        foreach ($documents as &$document) {
            $id = $document['id'];
            $document['couverture'] = $couvertures[$id] ?? null;
            $document['auteurs'] = array_slice($auteurs[$id] ?? [], 0, 2);
            $document['sitesDisponibles'] = array_values($disponibilites[$id] ?? []);
        }
        unset($document);

        return $documents;
    }
}
