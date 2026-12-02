<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Compte;
use App\Service\Inscription;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints as Assert;

final class InscriptionController extends AbstractController
{
    #[Route('/inscription', name: 'inscription', methods: ['GET', 'POST'])]
    public function inscription(Request $request, Inscription $inscription): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('inscription_statut');
        }

        $form = $this->createFormBuilder(['role' => Compte::ADHERENT], [
            'csrf_token_id' => 'inscription',
            'csrf_message' => 'Le formulaire a expiré. Recharge la page et réessaie.',
        ])
            ->add('nom', TextType::class, [
                'label' => 'Nom complet',
                'attr' => ['autocomplete' => 'name', 'maxlength' => 150],
                'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 150)],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Adresse e-mail',
                'attr' => ['autocomplete' => 'email', 'maxlength' => 180],
                'constraints' => [new Assert\NotBlank(), new Assert\Email(), new Assert\Length(max: 180)],
            ])
            ->add('role', ChoiceType::class, [
                'label' => 'Type de compte',
                'choices' => Compte::rolesInscriptionPublique(),
                'expanded' => true,
                'required' => true,
                'invalid_message' => 'Choisis un type de compte disponible.',
                'constraints' => [new Assert\NotBlank(message: 'Choisis un type de compte.')],
            ])
            ->add('motDePasse', RepeatedType::class, [
                'type' => PasswordType::class,
                'invalid_message' => 'Les deux mots de passe doivent être identiques.',
                'options' => ['attr' => ['autocomplete' => 'new-password', 'minlength' => 12, 'maxlength' => 72]],
                'first_options' => ['label' => 'Mot de passe'],
                'second_options' => ['label' => 'Confirmer le mot de passe'],
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(min: 12),
                    new Assert\Length(max: 72, countUnit: Assert\Length::COUNT_BYTES, maxMessage: 'Choisis un mot de passe plus court.'),
                ],
            ])
            ->getForm()
            ->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $donnees = $form->getData();
            try {
                $compte = $inscription->creer($donnees['nom'], $donnees['email'], $donnees['motDePasse'], $donnees['role']);
                $this->addFlash('succes', $compte->isAccesValide()
                    ? 'Ton compte adhérent est prêt. Connecte-toi pour réserver.'
                    : 'Ta demande a été enregistrée. Connecte-toi pour consulter son statut.');

                return $this->redirectToRoute('connexion', [], Response::HTTP_SEE_OTHER);
            } catch (\DomainException $exception) {
                $form->addError(new FormError($exception->getMessage()));
            }
        }

        return $this->render('security/inscription.html.twig', ['inscription' => $form]);
    }

    #[Route('/mon-inscription', name: 'inscription_statut', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED_REMEMBERED')]
    public function statut(): Response
    {
        $compte = $this->getUser();
        if (!$compte instanceof Compte) {
            throw $this->createAccessDeniedException();
        }

        if ($compte->isAccesValide()) {
            return $this->redirectToRoute($compte->getRole() === Compte::ADHERENT ? 'espace' : 'gestion_circulation');
        }

        return $this->render('security/statut.html.twig', ['compte' => $compte]);
    }
}
