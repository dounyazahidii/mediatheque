<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\FormuleAbonnement;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Range;

#[IsGranted('ROLE_ADMIN')]
final class FormuleAbonnementCrudController extends CatalogueCrudController
{
    protected const ENTITY = FormuleAbonnement::class;
    protected const SINGULIER = 'Formule';
    protected const PLURIEL = 'Formules';

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('nom', 'Nom')->setRequired(true)
            ->setFormTypeOption('constraints', [new NotBlank(), new Length(max: 100)]);
        yield IntegerField::new('maximumPrets', 'Limite de prêts')->setFormTypeOption('constraints', [new Range(min: 1, max: 50)]);
        yield IntegerField::new('dureePretJours', 'Durée en jours')->setFormTypeOption('constraints', [new Range(min: 1, max: 365)]);
        yield IntegerField::new('penaliteJournaliereCentimes', 'Pénalité par jour en centimes')->setFormTypeOption('constraints', [new Range(min: 0, max: 100000)]);
    }
}
