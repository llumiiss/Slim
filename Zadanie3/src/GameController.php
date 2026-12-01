<?php

declare(strict_types=1);

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Kontroler gry w zgadywanie liczby.
 *
 * Wylosowana liczba jest przechowywana w sesji użytkownika ($_SESSION),
 * dzięki temu każdy użytkownik (przeglądarka) ma swoją własną grę.
 */
final class GameController
{
    /** Klucz w sesji, pod którym trzymamy wylosowaną liczbę */
    private const SESSION_KEY = 'secret_number';

    /** Zakres losowanych liczb */
    private const MIN = 1;
    private const MAX = 100;

    /**
     * GET /game/start – rozpoczyna nową grę i losuje liczbę.
     */
    public function start(Request $request, Response $response): Response
    {
        // Losujemy liczbę 1–100 i zapisujemy ją w sesji
        // (jeśli była stara gra, zostaje nadpisana)
        $_SESSION[self::SESSION_KEY] = random_int(self::MIN, self::MAX);

        return $this->json($response, ['message' => 'Gra rozpoczęta']);
    }

    /**
     * GET /game/check?number=50 – sprawdza liczbę podaną przez użytkownika.
     */
    public function check(Request $request, Response $response): Response
    {
        // 1. Czy gra została rozpoczęta? (czy w sesji jest wylosowana liczba)
        if (!isset($_SESSION[self::SESSION_KEY])) {
            return $this->json($response, [
                'error' => 'Bad Request',
                'message' => 'Gra nie została rozpoczęta. Wejdź najpierw na /game/start',
            ], 400);
        }

        // 2. Pobieramy parametr "number" z adresu URL (?number=50)
        $params = $request->getQueryParams();

        if (!isset($params['number']) || !is_string($params['number']) || trim($params['number']) === '') {
            return $this->json($response, [
                'error' => 'Bad Request',
                'message' => "Brak parametru 'number', np. /game/check?number=50",
            ], 400);
        }

        // 3. Sprawdzamy, czy to liczba całkowita (np. "abc" albo "5.5" są błędne)
        $number = filter_var(trim($params['number']), FILTER_VALIDATE_INT);

        if ($number === false) {
            return $this->json($response, [
                'error' => 'Bad Request',
                'message' => "Parametr 'number' musi być liczbą całkowitą",
            ], 400);
        }

        // 4. Sprawdzamy, czy liczba mieści się w zakresie 1–100
        if ($number < self::MIN || $number > self::MAX) {
            return $this->json($response, [
                'error' => 'Bad Request',
                'message' => 'Liczba musi być z zakresu ' . self::MIN . '–' . self::MAX,
            ], 400);
        }

        // 5. Porównujemy z wylosowaną liczbą
        $secret = (int) $_SESSION[self::SESSION_KEY];

        if ($number < $secret) {
            return $this->json($response, ['message' => 'Za mała liczba']);
        }

        if ($number > $secret) {
            return $this->json($response, ['message' => 'Za duża liczba']);
        }

        // Trafione – kończymy grę (usuwamy liczbę z sesji).
        // Nową grę można zacząć przez /game/start.
        unset($_SESSION[self::SESSION_KEY]);

        return $this->json($response, ['message' => 'Gratulacje! Odgadłeś liczbę']);
    }

    /**
     * Zapisuje dane jako JSON w odpowiedzi i ustawia kod HTTP.
     */
    private function json(Response $response, array $data, int $status = 200): Response
    {
        $response->getBody()->write(
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)
        );

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status);
    }
}
