<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Oeuvre;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

final class OeuvreCrudController extends CatalogueCrudController
{
    protected const ENTITY = Oeuvre::class;
    protected const SINGULIER = 'Œuvre';
    protected const PLURIEL = 'Œuvres';

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('titre', 'Titre')->setRequired(true)
            ->setFormTypeOption('constraints', [new NotBlank(), new Length(max: 255)]);
        yield ChoiceField::new('typeDocument', 'Type')->setChoices(['Livre' => 'livre', 'BD' => 'bd', 'DVD' => 'dvd']);
    }
}
