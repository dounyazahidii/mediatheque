<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Oeuvre;
use App\Entity\Edition;
use App\Entity\Exemplaire;
use App\Entity\Site;
use App\Entity\Contributeur;
use App\Entity\Contribution;
use App\Entity\Adherent;
use App\Entity\FormuleAbonnement;
use App\Entity\Compte;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
#[IsGranted('ROLE_BIBLIOTHECAIRE')]
final class DashboardController extends AbstractDashboardController
{
    public function index(): Response
    {
        return $this->render('admin/accueil.html.twig');
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()->setTitle('Médiathèques · Gestion');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToRoute('Catalogue public', 'fa fa-arrow-left', 'catalogue');
        yield MenuItem::linkToRoute('Prêts et réservations', 'fa fa-arrow-right-arrow-left', 'gestion_circulation');
        yield MenuItem::linkToRoute('Statistiques', 'fa fa-chart-bar', 'gestion_statistiques');
        yield MenuItem::linkToRoute('Inscriptions à valider', 'fa fa-user-check', 'gestion_inscriptions')->setPermission('ROLE_ADMIN');
        yield MenuItem::linkToRoute('Importer des ISBN', 'fa fa-file-import', 'gestion_import');
        yield MenuItem::section('Catalogue et abonnements');
        yield MenuItem::linkToCrud('Œuvres', 'fa fa-book', Oeuvre::class);
        yield MenuItem::linkToCrud('Éditions', 'fa fa-barcode', Edition::class);
        yield MenuItem::linkToCrud('Exemplaires', 'fa fa-copy', Exemplaire::class);
        yield MenuItem::linkToCrud('Sites', 'fa fa-building', Site::class);
        yield MenuItem::linkToCrud('Contributeurs', 'fa fa-pen', Contributeur::class);
        yield MenuItem::linkToCrud('Contributions', 'fa fa-list', Contribution::class);
        yield MenuItem::linkToCrud('Adhérents', 'fa fa-users', Adherent::class);
        yield MenuItem::linkToCrud('Formules', 'fa fa-id-card', FormuleAbonnement::class)->setPermission('ROLE_ADMIN');
        yield MenuItem::linkToCrud('Comptes et rôles', 'fa fa-user-gear', Compte::class)->setPermission('ROLE_ADMIN');
    }
}
