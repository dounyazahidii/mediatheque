<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Service\ImportCatalogue;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_BIBLIOTHECAIRE')]
final class ImportController extends AbstractController
{
    #[Route('/gestion/import', name: 'gestion_import', methods: ['GET', 'POST'])]
    public function importer(Request $request, ImportCatalogue $import): Response
    {
        $numeros = '';
        $resultats = [];
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('importer', $request->request->getString('_token'))) {
                throw $this->createAccessDeniedException('Formulaire expiré.');
            }

            $numeros = mb_substr($request->request->getString('numeros'), 0, 1000);
            try {
                $resultats = $import->importer($numeros);
            } catch (\DomainException $exception) {
                $this->addFlash('erreur', $exception->getMessage());
            }
        }

        return $this->render('admin/import.html.twig', compact('numeros', 'resultats'));
    }
}
