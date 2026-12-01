<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Contribution;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use Symfony\Component\Validator\Constraints\NotNull;

final class ContributionCrudController extends CatalogueCrudController
{
    protected const ENTITY = Contribution::class;
    protected const SINGULIER = 'Contribution';
    protected const PLURIEL = 'Contributions';

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('edition', 'Édition')->setRequired(true)
            ->setFormTypeOption('constraints', [new NotNull()]);
        yield AssociationField::new('contributeur', 'Contributeur')->setRequired(true)
            ->setFormTypeOption('constraints', [new NotNull()]);
        yield ChoiceField::new('role', 'Rôle')->setChoices(['Auteur' => Contribution::AUTEUR, 'Traducteur' => Contribution::TRADUCTEUR, 'Illustrateur' => Contribution::ILLUSTRATEUR]);
    }
}
