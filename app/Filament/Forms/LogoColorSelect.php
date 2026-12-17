<?php

namespace App\Filament\Forms;

use App\Enums\LogoColor;
use Filament\Forms\Components\Select;

/**
 * The "colour of the logos" choice that every block of client logos has.
 */
class LogoColorSelect
{
    public static function make(string $name, LogoColor $default): Select
    {
        return Select::make($name)
            ->label('Kleur van de logo\'s')
            ->options(LogoColor::options())
            ->default($default->value)
            ->selectablePlaceholder(false)
            ->dehydrateStateUsing(fn (LogoColor|string|null $state): string => ($state instanceof LogoColor ? $state->value : $state) ?: $default->value)
            ->helperText('Geel, wit en zwart kleuren elk logo in die kleur, ongeacht de kleur van het bestand. Gebruik bij voorkeur logo\'s met een transparante achtergrond (PNG of SVG).');
    }
}
