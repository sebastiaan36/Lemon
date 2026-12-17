<?php

namespace App\Filament\Resources\CasesPageContents;

use App\Filament\Resources\CasesPageContents\Pages\ManageCasesPageContents;
use App\Models\CasesPageContent;
use Awcodes\Curator\Components\Forms\CuratorPicker;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CasesPageContentResource extends Resource
{
    protected static ?string $model = CasesPageContent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Cases pagina';

    protected static \UnitEnum|string|null $navigationGroup = "Pagina's";

    protected static ?int $navigationSort = 7;

    protected static ?string $title = 'Cases pagina beheren';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            Section::make('Geel tekstblok')
                ->description('Het gele blok tussen de cases op de overzichtspagina (na de 4e case).')
                ->schema([
                    Textarea::make('editorial_text')
                        ->label('Tekst')
                        ->rows(4)
                        ->columnSpanFull(),

                    TextInput::make('primary_button_text')
                        ->label('Linker knop: tekst')
                        ->helperText('Leeg = geen knop.')
                        ->maxLength(60),

                    TextInput::make('primary_button_url')
                        ->label('Linker knop: link')
                        ->helperText('Bijvoorbeeld / of /about')
                        ->maxLength(255),

                    TextInput::make('contact_button_text')
                        ->label('Contactknop: tekst')
                        ->helperText('Leeg = geen knop.')
                        ->maxLength(60),

                    TextInput::make('contact_button_url')
                        ->label('Contactknop: link')
                        ->helperText('Bijvoorbeeld /contact')
                        ->maxLength(255),

                    CuratorPicker::make('contact_avatar')
                        ->label('Foto in de contactknop')
                        ->acceptedFileTypes(['image/*'])
                        ->helperText('Wordt rond uitgesneden. Leeg = knop zonder foto.')
                        ->columnSpanFull(),
                ])->columns(2),

        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCasesPageContents::route('/'),
        ];
    }
}
