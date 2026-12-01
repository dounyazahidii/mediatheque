<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Contributeur;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

final class ContributeurCrudController extends CatalogueCrudController
{
    protected const ENTITY = Contributeur::class;
    protected const SINGULIER = 'Contributeur';
    protected const PLURIEL = 'Contributeurs';

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('nom', 'Nom')->setRequired(true)
            ->setFormTypeOption('constraints', [new NotBlank(), new Length(max: 180)]);
    }
}
