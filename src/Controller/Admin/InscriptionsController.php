<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Compte;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[Route('/gestion/inscriptions')]
final class InscriptionsController extends AbstractController
{
    #[Route('', name: 'gestion_inscriptions', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        return $this->render('admin/inscriptions.html.twig', [
            'demandes' => $em->getRepository(Compte::class)->findBy(
                ['accesValide' => false, 'role' => Compte::BIBLIOTHECAIRE],
                ['id' => 'ASC'],
            ),
        ]);
    }

    #[Route('/{id<\d+>}/valider', name: 'gestion_inscription_valider', methods: ['POST'])]
    public function valider(Compte $compte, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('valider-'.$compte->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Formulaire expiré.');
        }

        $validee = $em->getConnection()->transactional(static function () use ($em, $compte): bool {
            $em->refresh($compte, LockMode::PESSIMISTIC_WRITE);
            if (!$compte->validerDemande()) {
                return false;
            }
            $em->flush();

            return true;
        });
        $this->addFlash(
            $validee ? 'succes' : 'erreur',
            $validee ? 'La demande a été validée.' : 'Seules les demandes de bibliothécaire en attente peuvent être validées.',
        );

        return $this->redirectToRoute('gestion_inscriptions', [], Response::HTTP_SEE_OTHER);
    }
}
