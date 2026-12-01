<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Adherent;
use App\Entity\Compte;
use App\Entity\Contribution;
use App\Entity\Contributeur;
use App\Entity\Edition;
use App\Entity\Exemplaire;
use App\Entity\FormuleAbonnement;
use App\Entity\Oeuvre;
use App\Entity\Pret;
use App\Entity\Reservation;
use App\Entity\Site;
use App\Entity\Transfert;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;

abstract class CatalogueCrudController extends AbstractCrudController
{
    protected const ENTITY = '';
    protected const SINGULIER = '';
    protected const PLURIEL = '';

    public static function getEntityFqcn(): string
    {
        return static::ENTITY;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInSingular(static::SINGULIER)->setEntityLabelInPlural(static::PLURIEL);
    }

    public function configureActions(Actions $actions): Actions
    {
        $actions->disable(Action::BATCH_DELETE);
        if (static::ENTITY === Compte::class) {
            return $actions->disable(Action::DELETE);
        }

        return $actions->setPermission(Action::DELETE, 'ROLE_ADMIN');
    }

    public function deleteEntity(EntityManagerInterface $em, $entity): void
    {
        $dependances = match (static::ENTITY) {
            Site::class => [[Exemplaire::class, 'site'], [Reservation::class, 'siteRetrait'],
                [Transfert::class, 'siteDepart'], [Transfert::class, 'siteArrivee']],
            Oeuvre::class => [[Edition::class, 'oeuvre']],
            Edition::class => [[Exemplaire::class, 'edition'], [Contribution::class, 'edition'], [Reservation::class, 'edition']],
            Exemplaire::class => [[Pret::class, 'exemplaire'], [Transfert::class, 'exemplaire'], [Reservation::class, 'exemplaire']],
            Contributeur::class => [[Contribution::class, 'contributeur']],
            FormuleAbonnement::class => [[Adherent::class, 'formule']],
            Adherent::class => [[Compte::class, 'adherent'], [Pret::class, 'adherent'], [Reservation::class, 'adherent']],
            default => [],
        };
        foreach ($dependances as [$classe, $propriete]) {
            if ($em->getRepository($classe)->count([$propriete => $entity]) > 0) {
                $this->addFlash('warning', 'Cette fiche est encore utilisée dans le catalogue ou l’historique.');

                return;
            }
        }

        try {
            parent::deleteEntity($em, $entity);
        } catch (ForeignKeyConstraintViolationException) {
            $this->addFlash('warning', 'Une autre fiche utilise cette entrée.');
        }
    }
}
