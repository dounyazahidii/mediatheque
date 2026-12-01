<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Adherent;
use App\Entity\Compte;
use App\Entity\Contributeur;
use App\Entity\Contribution;
use App\Entity\Edition;
use App\Entity\Exemplaire;
use App\Entity\FormuleAbonnement;
use App\Entity\Oeuvre;
use App\Entity\Pret;
use App\Entity\Site;
use App\Service\Circulation;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:demo:charger', description: 'Charge un catalogue et des comptes fictifs dans une base vide.')]
final class DemoCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly Circulation $circulation,
        private readonly UserPasswordHasherInterface $hasher,
        #[Autowire(env: 'DEMO_PASSWORD')] private readonly string $motDePasse,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if ($this->em->getRepository(Site::class)->count() > 0 || $this->em->getRepository(Oeuvre::class)->count() > 0
            || $this->em->getRepository(Compte::class)->count() > 0) {
            $io->note('La base contient déjà des données. Le chargement de démonstration est ignoré.');

            return self::SUCCESS;
        }
        if (mb_strlen($this->motDePasse) < 12) {
            $io->error('Renseigne DEMO_PASSWORD avec au moins 12 caractères avant de charger la démonstration.');

            return self::INVALID;
        }

        $this->em->wrapInTransaction(fn () => $this->charger());
        $io->success('240 œuvres fictives, 2 sites et 3 comptes de démonstration chargés.');

        return self::SUCCESS;
    }

    private function charger(): void
    {
        $maintenant = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $sites = [
            (new Site())->setNom('Médiathèque du Centre')->setAdresse('Avenue Hassan II, Agadir'),
            (new Site())->setNom('Médiathèque de Talborjt')->setAdresse('Quartier Talborjt, Agadir'),
        ];
        $formules = [
            (new FormuleAbonnement())->setNom('Découverte')->setMaximumPrets(2)->setDureePretJours(14),
            (new FormuleAbonnement())->setNom('Passion')->setMaximumPrets(5)->setDureePretJours(21),
        ];
        foreach (array_merge($sites, $formules) as $entite) {
            $this->em->persist($entite);
        }

        $adherents = [];
        foreach (['Nadia Amrani', 'Yassine El Idrissi', 'Salma Naciri', 'Rachid Bennis', 'Imane Aït Ali', 'Omar Mansour',
            'Ghita Amine', 'Samir Belkadi', 'Meryem Chafik', 'Anas Sabri', 'Lina Rami', 'Amal Tazi'] as $index => $nom) {
            $email = $index === 0 ? 'lecteur@mediatheque.test' : 'lecteur'.($index + 1).'@mediatheque.test';
            $adherent = (new Adherent())->setNom($nom)->setEmail($email)->setFormule($formules[$index % 2])
                ->setFinAbonnement($maintenant->modify('+1 year'));
            $adherents[] = $adherent;
            $this->em->persist($adherent);
        }
        $this->compte('admin@mediatheque.test', Compte::ADMIN);
        $this->compte('biblio@mediatheque.test', Compte::BIBLIOTHECAIRE);
        $this->compte('lecteur@mediatheque.test', Compte::ADHERENT, $adherents[0]);

        $motifs = ['Au fil', 'Les voix', 'Secrets', 'Carnets', 'Une saison', 'La mémoire', 'Les chemins', 'Au cœur',
            'Le jardin', 'Chroniques', 'Sur la trace', 'Le temps', 'L’écho', 'Au retour', 'Les lumières'];
        $lieux = ['du Souss', 'de l’Atlantique', 'des montagnes', 'du vieux quartier', 'du désert', 'des jardins',
            'de la médina', 'du port', 'des villages', 'du littoral', 'des dunes', 'de la vallée',
            'des remparts', 'des sources', 'des oasis', 'du plateau'];
        $auteurs = [];
        foreach (['Adam Ouazzani', 'Nora Bennis', 'Leïla Mansouri', 'Youssef Amine', 'Hiba Karim', 'Rania Belkadi',
            'Tariq Aït Ali', 'Asma Idrissi', 'Jamal Ramzi', 'Sara Kadiri', 'Ilyas Rami', 'Naïma Saïdi'] as $nom) {
            $auteur = (new Contributeur())->setNom($nom);
            $auteurs[] = $auteur;
            $this->em->persist($auteur);
        }

        $copies = [];
        $numero = 0;
        foreach ($motifs as $motif) {
            foreach ($lieux as $lieu) {
                $numero++;
                $type = $numero % 8 === 0 ? 'dvd' : ($numero % 5 === 0 ? 'bd' : 'livre');
                $oeuvre = (new Oeuvre())->setTitre($motif.' '.$lieu)->setTypeDocument($type);
                $editeurs = ['Éditions L’Arganier', 'Atelier du Littoral', 'Les Cahiers du Sud', 'Maison des Passages'];
                $edition = (new Edition())->setOeuvre($oeuvre)->setEditeur($editeurs[$numero % count($editeurs)])
                    ->setAnneePublication(1989 + $numero % 36);
                $auteur = (new Contribution())->setEdition($edition)->setContributeur($auteurs[$numero % count($auteurs)]);
                $copie = $this->copie($edition, $sites[$numero % 2], $numero, 'A');
                $copies[] = $copie;
                foreach ([$oeuvre, $edition, $auteur, $copie] as $entite) {
                    $this->em->persist($entite);
                }
                if ($numero % 4 === 0) {
                    $this->em->persist($this->copie($edition, $sites[($numero + 1) % 2], $numero, 'B'));
                }
            }
        }
        $this->em->flush();

        for ($index = 0; $index < 10; $index++) {
            $pret = $this->circulation->emprunter($adherents[$index], $copies[$index], $maintenant->modify('-35 days'));
            $this->circulation->rendre($pret, Pret::RETOUR, $maintenant->modify('-14 days'));
        }
        for ($index = 0; $index < 8; $index++) {
            $this->circulation->emprunter($adherents[$index], $copies[20 + $index], $maintenant->modify('-4 days'));
        }
        $this->circulation->reserver($adherents[1], $copies[20]->getEdition(), $sites[0], $maintenant->modify('-1 day'));
        $this->circulation->reserver($adherents[0], $copies[41]->getEdition(), $sites[1], $maintenant->modify('-3 hours'));
        $this->circulation->reserver($adherents[2], $copies[42]->getEdition(), $sites[1], $maintenant->modify('-2 hours'));
    }

    private function compte(string $email, string $role, ?Adherent $adherent = null): void
    {
        $compte = (new Compte())->setEmail($email)->setRole($role)->setAdherent($adherent);
        $compte->setPassword($this->hasher->hashPassword($compte, $this->motDePasse));
        $this->em->persist($compte);
    }

    private function copie(Edition $edition, Site $site, int $numero, string $suffixe): Exemplaire
    {
        return (new Exemplaire())->setEdition($edition)->setSite($site)->setCodeInventaire(sprintf('MED-%04d-%s', $numero, $suffixe));
    }
}
