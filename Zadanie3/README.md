# Zadanie 3 – Gra w zgadywanie liczby (sesja)

Prosta gra w Slim Framework 4: aplikacja losuje liczbę z zakresu **1–100** i zapisuje ją w sesji użytkownika, a użytkownik zgaduje ją przez adres URL.

## Uruchomienie

```bash
composer install
php -S localhost:8080 -t public
```

Jeśli korzystasz z `Zadanie3.zip` (z katalogu głównego repozytorium), folder `vendor` jest już w środku – wystarczy rozpakować i od razu uruchomić `php -S localhost:8080 -t public` (bez `composer install`).

Grę najlepiej testować w **przeglądarce**, bo przeglądarka sama pamięta ciasteczko sesji (`PHPSESSID`).

## Struktura

| Plik | Rola |
|---|---|
| `public/index.php` | aplikacja Slim: start sesji (middleware), routing, obsługa błędów |
| `src/GameController.php` | kontroler gry: metody `start` i `check` |

## Endpointy

| Endpoint | Opis |
|---|---|
| `GET /game/start` | rozpoczyna nową grę i losuje liczbę |
| `GET /game/check?number=50` | sprawdza podaną liczbę |

## Przykłady

| Zapytanie | Kod HTTP | Odpowiedź |
|---|---|---|
| `/game/start` | 200 | `{"message": "Gra rozpoczęta"}` |
| `/game/check?number=50` | 200 | `{"message": "Za mała liczba"}` |
| `/game/check?number=80` | 200 | `{"message": "Za duża liczba"}` |
| `/game/check?number=73` | 200 | `{"message": "Gratulacje! Odgadłeś liczbę"}` (gra się kończy) |

## Obsługa błędów

| Sytuacja | Kod HTTP |
|---|---|
| brak parametru `number` (`/game/check`) | 400 |
| `number` nie jest liczbą całkowitą (`?number=abc`, `?number=5.5`) | 400 |
| liczba spoza zakresu 1–100 (`?number=0`, `?number=150`) | 400 |
| sprawdzanie bez rozpoczętej gry (lub po odgadnięciu liczby) | 400 |
| nieistniejący adres | 404 |
| zła metoda HTTP (np. `POST /game/start`) | 405 |
