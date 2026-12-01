<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\Contribution;
use App\Entity\Edition;
use App\Service\ImportCatalogue;
use App\Service\OpenLibrary;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class ImportCatalogueTest extends KernelTestCase
{
    public function testImportEnLotConserveUneOeuvreEtLesFichesLocales(): void
    {
        self::bootKernel();
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $db = $em->getConnection();
        $db->beginTransaction();
        try {
            $donnees = [
                'ISBN:9780140328721' => [
                    'title' => 'Les passagers du test',
                    'authors' => [['name' => 'Auteur du test']],
                    'publishers' => [['name' => 'Maison locale']],
                    'publish_date' => '1988',
                    'cover' => ['large' => 'http://covers.openlibrary.org/b/id/215-L.jpg'],
                ],
                'ISBN:9780061120084' => [
                    'title' => 'Les passagers du test',
                    'authors' => [['name' => 'Auteur du test']],
                ],
            ];
            $client = new MockHttpClient(new MockResponse(json_encode($donnees, JSON_THROW_ON_ERROR)));
            $import = new ImportCatalogue($em, new OpenLibrary($client));
            $resultats = $import->importer("9780140328721\n9780061120084\n9780306406157");
            self::assertStringContainsString('Notice introuvable', $resultats['9780306406157']);

            $repository = $em->getRepository(Edition::class);
            $premiere = $repository->findOneBy(['isbn' => '9780140328721']);
            $seconde = $repository->findOneBy(['isbn' => '9780061120084']);
            self::assertNotNull($premiere);
            self::assertNotNull($seconde);
            self::assertSame($premiere->getOeuvre()->getId(), $seconde->getOeuvre()->getId());
            self::assertNull($seconde->getEditeur());
            self::assertSame('https://covers.openlibrary.org/b/id/215-L.jpg', $premiere->getCouvertureUrl());
            self::assertSame(2, $em->getRepository(Contribution::class)->count());
            $repetition = $import->importer('9780140328721');
            self::assertStringContainsString('Fiche conservée.', $repetition['9780140328721']);
            self::assertSame(1, $client->getRequestsCount());
        } finally {
            $db->rollBack();
        }
    }
}
