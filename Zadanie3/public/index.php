<?php

declare(strict_types=1);

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Slim\Exception\HttpException;
use Slim\Exception\HttpMethodNotAllowedException;
use Slim\Exception\HttpNotFoundException;
use Slim\Factory\AppFactory;

// Autoloader Composera (Slim) i nasz kontroler
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../src/GameController.php';

$app = AppFactory::create();

/**
 * Zapisuje dane jako JSON w odpowiedzi i ustawia kod HTTP.
 */
function json(Response $response, array $data, int $status = 200): Response
{
    $response->getBody()->write(
        json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)
    );

    return $response
        ->withHeader('Content-Type', 'application/json; charset=utf-8')
        ->withStatus($status);
}

// ---------------------------------------------------------------------------
// Sesja – middleware uruchamia sesję PHP przed każdym zapytaniem,
// dzięki temu w kontrolerze możemy korzystać z $_SESSION
// ---------------------------------------------------------------------------

$app->add(function (Request $request, RequestHandler $handler): Response {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    return $handler->handle($request);
});

// ---------------------------------------------------------------------------
// Routing – endpointy obsługiwane przez kontroler GameController
// (zapis "Klasa:metoda" – Slim sam tworzy obiekt kontrolera)
// ---------------------------------------------------------------------------

// Strona główna – krótka instrukcja
$app->get('/', function (Request $request, Response $response): Response {
    return json($response, [
        'name' => 'Gra w zgadywanie liczby (1–100)',
        'endpoints' => [
            'GET /game/start' => 'rozpoczyna nową grę i losuje liczbę',
            'GET /game/check?number=50' => 'sprawdza podaną liczbę',
        ],
    ]);
});

$app->get('/game/start', GameController::class . ':start');
$app->get('/game/check', GameController::class . ':check');

// ---------------------------------------------------------------------------
// Obsługa błędów – wszystkie błędy zwracane w formacie JSON
// ---------------------------------------------------------------------------

$app->addRoutingMiddleware();
$errorMiddleware = $app->addErrorMiddleware(false, true, true);

$errorMiddleware->setDefaultErrorHandler(
    function (Request $request, Throwable $exception, bool $displayErrorDetails) use ($app): Response {
        $response = $app->getResponseFactory()->createResponse();

        // Nieistniejący adres, np. /abc
        if ($exception instanceof HttpNotFoundException) {
            return json($response, [
                'error' => 'Not Found',
                'message' => 'Nie znaleziono strony: ' . $request->getUri()->getPath(),
            ], 404);
        }

        // Zła metoda HTTP, np. POST zamiast GET
        if ($exception instanceof HttpMethodNotAllowedException) {
            return json($response, [
                'error' => 'Method Not Allowed',
                'message' => 'Metoda ' . $request->getMethod() . ' nie jest obsługiwana. Dozwolone: '
                    . implode(', ', $exception->getAllowedMethods()),
            ], 405);
        }

        // Inne błędy HTTP zgłoszone przez Slim
        if ($exception instanceof HttpException) {
            return json($response, [
                'error' => $exception->getTitle(),
                'message' => $exception->getMessage(),
            ], $exception->getCode());
        }

        // Każdy inny, nieprzewidziany błąd aplikacji
        return json($response, [
            'error' => 'Internal Server Error',
            'message' => 'Wystąpił błąd serwera: ' . $exception->getMessage(),
        ], 500);
    }
);

$app->run();
