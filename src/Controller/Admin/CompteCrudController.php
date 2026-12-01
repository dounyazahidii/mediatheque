<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Compte;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

#[IsGranted('ROLE_ADMIN')]
final class CompteCrudController extends CatalogueCrudController
{
    protected const ENTITY = Compte::class;
    protected const SINGULIER = 'Compte';
    protected const PLURIEL = 'Comptes';

    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public function configureFields(string $pageName): iterable
    {
        yield EmailField::new('email', 'E-mail')->setFormTypeOption('constraints', [new NotBlank(), new Email(), new Length(max: 180)]);
        yield ChoiceField::new('role', 'Rôle')->setChoices([
            'Adhérent' => Compte::ADHERENT,
            'Bibliothécaire' => Compte::BIBLIOTHECAIRE,
            'Administrateur' => Compte::ADMIN,
        ]);
        yield AssociationField::new('adherent', 'Fiche d’adhérent')->setRequired(false);
        $contraintes = [new Length(min: 12, max: 128)];
        if ($pageName === Crud::PAGE_NEW) {
            $contraintes[] = new NotBlank();
        }
        yield TextField::new('motDePasseClair', 'Mot de passe')
            ->setFormType(PasswordType::class)->onlyOnForms()->setRequired($pageName === Crud::PAGE_NEW)
            ->setFormTypeOption('constraints', $contraintes);
    }

    public function persistEntity(EntityManagerInterface $em, $entity): void
    {
        $this->appliquerMotDePasse($entity);
        parent::persistEntity($em, $entity);
    }

    public function updateEntity(EntityManagerInterface $em, $entity): void
    {
        $this->appliquerMotDePasse($entity);
        parent::updateEntity($em, $entity);
    }

    private function appliquerMotDePasse(Compte $compte): void
    {
        if ($compte->getMotDePasseClair() !== null) {
            $compte->setPassword($this->hasher->hashPassword($compte, $compte->getMotDePasseClair()));
            $compte->setMotDePasseClair(null);
        }
    }
}
