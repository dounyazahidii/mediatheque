<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Edition;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\UrlField;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\Range;
use Symfony\Component\Validator\Constraints\Url;

final class EditionCrudController extends CatalogueCrudController
{
    protected const ENTITY = Edition::class;
    protected const SINGULIER = 'Édition';
    protected const PLURIEL = 'Éditions';

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('oeuvre', 'Œuvre')->setRequired(true)->hideWhenUpdating()
            ->setFormTypeOption('constraints', [new NotNull()]);
        yield TextField::new('editeur', 'Éditeur')
            ->setFormTypeOption('constraints', [new Length(max: 255)]);
        yield IntegerField::new('anneePublication', 'Année')->setRequired(false)->setFormTypeOption('constraints', [new Range(min: 1, max: 9999)]);
        yield TextField::new('isbn', 'ISBN')
            ->setFormTypeOption('constraints', [new Length(max: 13)]);
        yield UrlField::new('couvertureUrl', 'Couverture (URL)')->setRequired(false)->hideOnIndex()->setFormTypeOption('constraints', [new Url(protocols: ['https']), new Length(max: 500)]);
    }
}
