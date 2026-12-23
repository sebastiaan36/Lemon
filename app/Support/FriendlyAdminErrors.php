<?php

namespace App\Support;

use Filament\Notifications\Notification;
use Filament\Pages\BasePage;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Livewire\Component;
use Throwable;

use function Livewire\on;

/**
 * Turns database errors in the admin into messages an editor can act on,
 * instead of Livewire's generic "Error while loading page" modal. When the
 * error names a column, the message is also shown under that form field.
 * The exception is still reported, so it ends up in the log.
 */
class FriendlyAdminErrors
{
    public static function register(): void
    {
        on('exception', function (Component $component, Throwable $exception, callable $stopPropagation): void {
            if (! $component instanceof BasePage || ! $exception instanceof QueryException) {
                return;
            }

            report($exception);

            [$title, $body, $column] = self::describe($exception, fn (string $column): ?string => self::fieldLabel($component, $column));

            if ($column !== null) {
                $component->addError("data.{$column}", $body);
            }

            Notification::make()
                ->danger()
                ->title($title)
                ->body($body)
                ->persistent()
                ->send();

            $stopPropagation();
        });
    }

    /**
     * @return array{0: string, 1: string, 2: ?string} title, message and the column it is about
     */
    public static function describe(QueryException $exception, ?callable $labelFor = null): array
    {
        $message = $exception->getMessage();
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);
        $column = preg_match("/(?:Column|column) '?`?([a-z0-9_]+)`?'?/i", $message, $match) === 1 ? $match[1] : null;

        if (preg_match('/NOT NULL constraint failed: [a-z0-9_]+\.([a-z0-9_]+)/i', $message, $sqlite) === 1) {
            $column = $sqlite[1];
            $driverCode = 1048;
        }

        $label = $column !== null ? ($labelFor ? $labelFor($column) : null) ?? Str::headline($column) : null;
        $field = $label !== null ? "\"{$label}\"" : 'een van de velden';

        return match (true) {
            $driverCode === 1048 => [
                'Opslaan lukt niet: er is een veld leeg',
                "Het veld {$field} mag niet leeg blijven. Vul het in en sla opnieuw op.",
                $column,
            ],
            $driverCode === 1406 => [
                'Opslaan lukt niet: een tekst is te lang',
                "De tekst in {$field} is te lang voor dit veld. Maak hem korter en sla opnieuw op.",
                $column,
            ],
            $driverCode === 1062 || str_contains($message, 'UNIQUE constraint failed') => [
                'Opslaan lukt niet: deze waarde bestaat al',
                'Er is al een item met dezelfde waarde (bijvoorbeeld dezelfde URL). Kies een andere en sla opnieuw op.',
                null,
            ],
            $driverCode === 1451 || str_contains($message, 'FOREIGN KEY constraint failed') => [
                'Dit kan niet worden verwijderd of gewijzigd',
                'Dit item wordt nog ergens anders gebruikt. Haal het daar eerst weg en probeer het opnieuw.',
                null,
            ],
            $driverCode === 1366 || $driverCode === 1265 => [
                'Opslaan lukt niet: ongeldige waarde',
                "De waarde in {$field} past niet in dit veld. Controleer wat je hebt ingevuld en sla opnieuw op.",
                $column,
            ],
            default => [
                'Opslaan is mislukt',
                'Er ging iets mis met de database. Je wijzigingen zijn niet opgeslagen. Probeer het opnieuw; blijft het misgaan, geef dan door wat je probeerde op te slaan. De fout is gelogd.',
                null,
            ],
        };
    }

    /**
     * The label of the form field that saves to this column, as the editor sees it.
     */
    private static function fieldLabel(BasePage $page, string $column): ?string
    {
        try {
            $schema = method_exists($page, 'getSchema') ? $page->getSchema('form') : null;

            foreach ($schema?->getFlatFields(withHidden: true) ?? [] as $field) {
                if ($field->getName() === $column) {
                    return strip_tags((string) $field->getLabel()) ?: null;
                }
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }
}
