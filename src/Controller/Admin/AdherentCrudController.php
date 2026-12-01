<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Adherent;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotNull;

final class AdherentCrudController extends CatalogueCrudController
{
    protected const ENTITY = Adherent::class;
    protected const SINGULIER = 'Adhérent';
    protected const PLURIEL = 'Adhérents';

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('nom', 'Nom')->setRequired(true)
            ->setFormTypeOption('constraints', [new NotBlank(), new Length(max: 150)]);
        yield EmailField::new('email', 'E-mail')->setRequired(true)->setFormTypeOption('constraints', [new NotBlank(), new Email(), new Length(max: 180)]);
        yield AssociationField::new('formule', 'Formule')->setRequired(true)
            ->setFormTypeOption('constraints', [new NotNull()]);
        yield DateField::new('finAbonnement', 'Fin d’abonnement')->setFormTypeOption('input', 'datetime_immutable')->setFormTypeOption('constraints', [new NotNull()]);
    }
}
