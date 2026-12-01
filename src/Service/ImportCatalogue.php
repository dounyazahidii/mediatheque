<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Contributeur;
use App\Entity\Contribution;
use App\Entity\Edition;
use App\Entity\Oeuvre;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;

final class ImportCatalogue
{
    public function __construct(private readonly EntityManagerInterface $em, private readonly OpenLibrary $openLibrary)
    {
    }

    /** @return array<string, string> */
    public function importer(string $texte): array
    {
        $numeros = $this->openLibrary->numeros($texte);
        $resultats = [];
        $nouveaux = [];

        foreach ($numeros as $numero) {
            if ($this->em->getRepository(Edition::class)->count(['isbn' => $numero]) > 0) {
                $resultats[$numero] = 'Déjà dans le catalogue. Fiche conservée.';
            } else {
                $nouveaux[] = $numero;
            }
        }

        if (!$nouveaux) {
            return $resultats;
        }

        $notices = $this->openLibrary->chercher($nouveaux);

        try {
            return $this->em->getConnection()->transactional(function () use ($nouveaux, $notices, $resultats): array {
                foreach ($nouveaux as $numero) {
                    $notice = $notices['ISBN:'.$numero] ?? [];
                    $notice = is_array($notice) ? $notice : [];
                    $titre = $this->texte($notice['title'] ?? null, 255);
                    if ($titre === null) {
                        $resultats[$numero] = 'Notice introuvable ou titre manquant.';
                        continue;
                    }

                    $this->ajouterNotice($numero, $titre, $notice);
                    $this->em->flush();
                    $resultats[$numero] = 'Édition ajoutée au catalogue.';
                }

                return $resultats;
            });
        } catch (UniqueConstraintViolationException $exception) {
            $this->em->clear();
            throw new \DomainException('Un ISBN a été ajouté entre-temps. Relance l’import pour les autres notices.', 0, $exception);
        }
    }

    private function ajouterNotice(string $numero, string $titre, array $notice): void
    {
        $auteurs = [];
        $personnes = $notice['authors'] ?? [];
        foreach (array_slice(is_array($personnes) ? $personnes : [], 0, 25) as $auteur) {
            $nom = $this->texte($auteur['name'] ?? null, 180);
            if ($nom !== null) {
                $auteurs[$nom] = $nom;
            }
        }

        $oeuvre = $this->trouverOeuvre($titre, reset($auteurs) ?: null);
        if (!$oeuvre) {
            $oeuvre = (new Oeuvre())->setTitre($titre)->setTypeDocument('livre');
            $this->em->persist($oeuvre);
        }

        $annee = null;
        $date = $this->texte($notice['publish_date'] ?? null, 100);
        if ($date && preg_match('/\b(1[0-9]{3}|20[0-9]{2})\b/', $date, $match)) {
            $annee = (int) $match[1];
        }

        $couverture = $this->texte($notice['cover']['large'] ?? $notice['cover']['medium'] ?? null, 500);
        if ($couverture && preg_match('~^https?://covers\.openlibrary\.org/~i', $couverture)) {
            $couverture = preg_replace('~^http:~i', 'https:', $couverture);
        } else {
            $couverture = null;
        }

        $edition = (new Edition())->setOeuvre($oeuvre)->setIsbn($numero)
            ->setEditeur($this->texte($notice['publishers'][0]['name'] ?? null, 255))
            ->setAnneePublication($annee)->setCouvertureUrl($couverture);
        $this->em->persist($edition);

        foreach ($auteurs as $nom) {
            $personne = $this->em->getRepository(Contributeur::class)->findOneBy(['nom' => $nom]);
            if (!$personne) {
                $personne = (new Contributeur())->setNom($nom);
                $this->em->persist($personne);
            }
            $this->em->persist((new Contribution())->setEdition($edition)->setContributeur($personne));
        }
    }

    private function trouverOeuvre(string $titre, ?string $premierAuteur): ?Oeuvre
    {
        if ($premierAuteur === null) {
            return null;
        }

        $correspondances = $this->em->createQueryBuilder()->select('DISTINCT o')->from(Oeuvre::class, 'o')
            ->join('o.editions', 'e')->join(Contribution::class, 'c', 'WITH', 'c.edition = e')
            ->join('c.contributeur', 'p')->where('o.titre = :titre AND o.typeDocument = :type AND p.nom = :auteur AND c.role = :role')
            ->setParameter('titre', $titre)->setParameter('type', 'livre')
            ->setParameter('auteur', $premierAuteur)->setParameter('role', Contribution::AUTEUR)
            ->setMaxResults(2)->getQuery()->getResult();

        return count($correspondances) === 1 ? $correspondances[0] : null;
    }

    private function texte(mixed $valeur, int $longueur): ?string
    {
        return is_string($valeur) && trim($valeur) !== '' ? mb_substr(trim($valeur), 0, $longueur) : null;
    }
}
