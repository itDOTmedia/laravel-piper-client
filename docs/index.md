# laravel-piper-client

[laravel-piper-client](https://github.com/itDOTmedia/laravel-piper-client) ruft aus einer Laravel-App Piper-Prozeduren auf: Die App schickt Daten an das System hinter Piper oder liest sie bei Bedarf. Für die Gegenrichtung (das System ruft die App auf) gibt es [laravel-piper-link](https://github.com/itDOTmedia/laravel-piper-link).

## Einbinden

Voraussetzungen: PHP ab 8.3 und Laravel 12 oder 13.

Im Starter Kit genügt beim Installieren `php artisan idm:install --piper`. In anderen Projekten:

```bash
composer config repositories.laravel-piper-client vcs https://github.com/itDOTmedia/laravel-piper-client
composer require itdotmedia/laravel-piper-client
```

In der `.env` `PIPER_BASE_URL` und `PIPER_API_KEY` (API-Key der Piper-Verbindung) setzen. Ältere Projekte mit `PIPER_CONNECTION` (Lizenz) laufen weiter, mit API-Key ist sie nicht nötig. Optional legt `PIPER_TIMEOUT` das Timeout in Sekunden fest (Standard: 30). Dann prüfen:

```bash
php artisan piper:ping
```

## Nutzung

```php
use Idm\LaravelPiperClient\Client;

$rows = app(Client::class)->procedure('IDM_APP_GET_ARTIKEL', ['I_SEARCH' => 'Schraube'], limit: 500, offset: 500);
```

Der Aufruf gibt die `Entries` der Piper-Antwort als Array zurück, ohne Einträge `[]`. `limit` und `offset` blättern durch große Ergebnisse. Mit `emptyOn404: true` liefert ein 404 (nichts gefunden) `[]` statt einer Exception.

Schlägt der Aufruf fehl, wirft der Client eine `PiperRequestException`. `isUnavailable()` sagt, ob Piper nur gerade nicht erreichbar ist (später erneut versuchen) oder die Anfrage abgelehnt wurde. Die Begründung von Piper steht in `$e->reason`. Parameter landen nie im Log, sie können Kundendaten enthalten.

## Updates

Projekte nehmen nur stabile Versionen an, das Paket braucht deshalb einen Release-Tag. Ohne Tag schlägt `composer require` fehl, und damit auch `idm:install --piper`. Projekte binden `^1.0` ein und bekommen neue v1-Versionen mit `composer update` oder als Dependabot-PR. Eine neue Hauptversion (`v2`) bringt Änderungen, die Anpassungen im Projekt brauchen, z. B. umbenannte Klassen oder Config-Keys. Sie kommt erst, wenn das Projekt die Versionsangabe anhebt.

Neue Version veröffentlichen: Tag setzen und pushen. Release-Tags werden nie verschoben.

```bash
git tag v1.0.0
git push origin v1.0.0
```

## Wenn etwas nicht klappt

| Problem | Lösung |
|---------|--------|
| Fehler „PIPER_BASE_URL and PIPER_API_KEY must be set.“ | Beide Werte in der `.env` setzen |
| `piper:ping` meldet 401 `UNAUTHORIZED` | `PIPER_API_KEY` fehlt, ist falsch oder wurde in Piper widerrufen |
| `piper:ping` meldet „Piper is not reachable“ | `PIPER_BASE_URL` prüfen und ob Piper vom Server aus erreichbar ist |
| `piper:ping` meldet „Connection is not loaded“ | Die Lizenz in `PIPER_CONNECTION` ist in Piper nicht geladen |

Technische Details stehen im [README auf GitHub](https://github.com/itDOTmedia/laravel-piper-client#readme).
