<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Site;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

final class SiteCrudController extends CatalogueCrudController
{
    protected const ENTITY = Site::class;
    protected const SINGULIER = 'Site';
    protected const PLURIEL = 'Sites';

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('nom', 'Nom')->setRequired(true)
            ->setFormTypeOption('constraints', [new NotBlank(), new Length(max: 120)]);
        yield TextField::new('adresse', 'Adresse')->setRequired(true)
            ->setFormTypeOption('constraints', [new NotBlank(), new Length(max: 255)]);
    }
}
