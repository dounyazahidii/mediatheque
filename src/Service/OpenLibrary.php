<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class OpenLibrary
{
    public function __construct(private readonly HttpClientInterface $http)
    {
    }

    /** @return list<string> */
    public function numeros(string $texte): array
    {
        $valeurs = preg_split('/[\r\n,;]+/', $texte, -1, PREG_SPLIT_NO_EMPTY);
        $numeros = [];
        foreach ($valeurs as $valeur) {
            $numero = strtoupper(preg_replace('/[\s-]+/', '', $valeur));
            if ($numero === '') {
                continue;
            }
            if (!$this->isbnValide($numero)) {
                throw new \DomainException('ISBN invalide. Saisis un ISBN par ligne ou sépare-les par des virgules.');
            }
            $numeros[$numero] = $numero;
        }

        if ($numeros === [] || count($numeros) > 25) {
            throw new \DomainException('Saisis de 1 à 25 ISBN par import.');
        }

        return array_values($numeros);
    }

    /** @param list<string> $numeros */
    public function chercher(array $numeros): array
    {
        $cles = array_map(static fn (string $numero) => 'ISBN:'.$numero, $numeros);

        try {
            $reponse = $this->http->request('GET', 'https://openlibrary.org/api/books', [
                'headers' => ['User-Agent' => 'Mediatheque-PFE/1.0'],
                'query' => ['bibkeys' => implode(',', $cles), 'jscmd' => 'data', 'format' => 'json'],
                'timeout' => 5,
                'max_duration' => 10,
            ]);

            return $reponse->toArray();
        } catch (ExceptionInterface $exception) {
            throw new \DomainException('Open Library est temporairement indisponible. Le catalogue reste accessible.', 0, $exception);
        }
    }

    private function isbnValide(string $numero): bool
    {
        if (preg_match('/^\d{9}[\dX]$/D', $numero)) {
            $somme = 0;
            foreach (str_split($numero) as $position => $chiffre) {
                $somme += ($chiffre === 'X' ? 10 : (int) $chiffre) * (10 - $position);
            }

            return $somme % 11 === 0;
        }

        if (!preg_match('/^(978|979)\d{10}$/D', $numero)) {
            return false;
        }

        $somme = 0;
        foreach (str_split($numero) as $position => $chiffre) {
            $somme += (int) $chiffre * ($position % 2 === 0 ? 1 : 3);
        }

        return $somme % 10 === 0;
    }
}
