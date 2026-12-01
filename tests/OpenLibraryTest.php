<?php

declare(strict_types=1);

namespace App\Tests;

use App\Service\OpenLibrary;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class OpenLibraryTest extends TestCase
{
    public function testNormalisationEtDedoublonnage(): void
    {
        $service = new OpenLibrary(new MockHttpClient());

        self::assertSame(['9780140328721', '0140328726'], $service->numeros("978-0-14-032872-1\n0140328726, 9780140328721"));
    }

    public function testRefuseUnIsbnInvalide(): void
    {
        $this->expectException(\DomainException::class);
        (new OpenLibrary(new MockHttpClient()))->numeros('9780140328720');
    }

    public function testUneRequetePourLeLot(): void
    {
        $client = new MockHttpClient(static function (string $method, string $url): MockResponse {
            self::assertSame('GET', $method);
            parse_str(parse_url($url, PHP_URL_QUERY), $query);
            self::assertSame('ISBN:9780140328721,ISBN:0140328726', $query['bibkeys']);

            return new MockResponse('{"ISBN:9780140328721":{"title":"Fantastic Mr Fox"}}');
        });

        $resultat = (new OpenLibrary($client))->chercher(['9780140328721', '0140328726']);
        self::assertSame('Fantastic Mr Fox', $resultat['ISBN:9780140328721']['title']);
        self::assertSame(1, $client->getRequestsCount());
    }

    public function testReponseErreurDuFournisseur(): void
    {
        $client = new MockHttpClient(new MockResponse('Service indisponible', ['http_code' => 503]));
        $this->expectExceptionMessage('temporairement indisponible');
        (new OpenLibrary($client))->chercher(['9780140328721']);
    }
}
