<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Exemplaire;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotNull;

final class ExemplaireCrudController extends CatalogueCrudController
{
    protected const ENTITY = Exemplaire::class;
    protected const SINGULIER = 'Exemplaire';
    protected const PLURIEL = 'Exemplaires';

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('codeInventaire', 'Code d’inventaire')->setRequired(true)
            ->setFormTypeOption('constraints', [new NotBlank(), new Length(max: 45)]);
        yield AssociationField::new('edition', 'Édition')->setRequired(true)->hideWhenUpdating()
            ->setFormTypeOption('constraints', [new NotNull()]);
        yield AssociationField::new('site', 'Site')->setRequired(true)->hideWhenUpdating()
            ->setFormTypeOption('constraints', [new NotNull()]);
        yield ChoiceField::new('etat', 'État')->setChoices(['Bon' => Exemplaire::BON, 'Abîmé' => Exemplaire::ABIME, 'Perdu' => Exemplaire::PERDU])->hideWhenUpdating();
    }
}
