<?php

namespace App\Filament\Resources\Industries;

use App\Enums\CaseStatus;
use App\Enums\LogoColor;
use App\Filament\Forms\LogoColorSelect;
use App\Filament\Resources\Industries\Pages\CreateIndustry;
use App\Filament\Resources\Industries\Pages\EditIndustry;
use App\Filament\Resources\Industries\Pages\ListIndustries;
use App\Models\Blog;
use App\Models\CaseStudy;
use App\Models\Industry;
use Awcodes\Curator\Components\Forms\CuratorPicker;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class IndustryResource extends Resource
{
    protected static ?string $model = Industry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?string $navigationLabel = 'Industries';

    protected static ?string $pluralModelLabel = 'Industries';

    protected static ?string $modelLabel = 'Industry';

    public static function form(Schema $schema): Schema
    {
        return $schema->components(self::industryFields());
    }

    /**
     * Alle velden van één branche. Ook gebruikt in de repeater op de
     * Industries-pagina, waar de volgorde via slepen gaat ($withSortOrder = false).
     *
     * @return array<int, mixed>
     */
    public static function industryFields(bool $withSortOrder = true): array
    {
        return [
            Section::make('Algemeen')
                ->schema([
                    TextInput::make('name')
                        ->label('Naam (titel links en in de navigatie)')
                        ->required()
                        ->maxLength(80),

                    TextInput::make('slug')
                        ->label('Slug (anker, bijv. /industries#aviation)')
                        ->maxLength(80)
                        ->helperText('Leeg laten = automatisch op basis van de naam.'),

                    Select::make('status')
                        ->label('Status')
                        ->options([
                            CaseStatus::Concept->value => 'Concept',
                            CaseStatus::Published->value => 'Gepubliceerd',
                        ])
                        ->default(CaseStatus::Concept->value)
                        ->required(),

                    TextInput::make('sort_order')
                        ->label('Volgorde')
                        ->numeric()
                        ->default(0)
                        ->visible($withSortOrder),

                    Textarea::make('headline')
                        ->label('Kop (groot, wit)')
                        ->rows(2)
                        ->columnSpanFull(),
                ])->columns(2),

            Section::make('Why …')
                ->schema([
                    TextInput::make('why_title')
                        ->label('Titel (geel)')
                        ->maxLength(160),

                    Textarea::make('why_lead')
                        ->label('Intro (vet-cursief)')
                        ->rows(2),

                    Textarea::make('why_body')
                        ->label('Tekst')
                        ->rows(6),
                ]),

            Section::make('Our approach (eigen pagina)')
                ->description('Met stappen ingevuld krijgt de branche een eigen approach-pagina (/industries/{slug}/approach) en een knop ernaartoe op de Industries-pagina.')
                ->schema([
                    TextInput::make('approach_title')
                        ->label('Titel (geel)')
                        ->maxLength(80),

                    Textarea::make('approach_intro')
                        ->label('Intro')
                        ->rows(2),

                    TextInput::make('approach_button_text')
                        ->label('Knoptekst op de Industries-pagina')
                        ->placeholder('Discover our approach')
                        ->maxLength(40),

                    Repeater::make('approach_items')
                        ->label('Stappen (worden automatisch genummerd)')
                        ->schema([
                            TextInput::make('title')
                                ->label('Titel')
                                ->required()
                                ->maxLength(120),

                            TextInput::make('subtitle')
                                ->label('Subtitel (geel)')
                                ->maxLength(200),

                            Textarea::make('body')
                                ->label('Tekst')
                                ->rows(3)
                                ->columnSpanFull(),

                            TagsInput::make('bullets')
                                ->label('Opsommingspunten (Enter na elk punt)')
                                ->columnSpanFull(),
                        ])
                        ->columns(2)
                        ->reorderable()
                        ->collapsible()
                        ->itemLabel(fn (array $state): ?string => $state['title'] ?? null),
                ]),

            Section::make('What we believe')
                ->schema([
                    TextInput::make('belief_title')
                        ->label('Titel (geel)')
                        ->maxLength(80),

                    Textarea::make('belief_body')
                        ->label('Tekst (groot, cursief)')
                        ->rows(3),

                    TextInput::make('belief_highlight')
                        ->label('Slotzin (groot, geel)')
                        ->maxLength(160),
                ]),

            Section::make('Geel CTA-blok')
                ->schema([
                    Textarea::make('cta_text')
                        ->label('Tekst')
                        ->rows(4)
                        ->columnSpanFull(),

                    TextInput::make('cta_primary_text')
                        ->label('Zwarte knop: tekst'),

                    TextInput::make('cta_primary_href')
                        ->label('Zwarte knop: link'),

                    TextInput::make('cta_secondary_text')
                        ->label('Rand-knop: tekst'),

                    TextInput::make('cta_secondary_href')
                        ->label('Rand-knop: link'),
                ])->columns(2),

            Section::make('Proof: case en cijfers')
                ->description('Onder de "Proof"-titel: eerst de case (beeld dat doorklikt naar de case, met titel en tekst), daarna de cijfers.')
                ->schema([
                    TextInput::make('proof_title')
                        ->label('Proof-titel (geel)')
                        ->placeholder('Proof that counts')
                        ->maxLength(80),

                    Select::make('impact_case_id')
                        ->label('Case')
                        ->searchable()
                        ->options(fn (): array => CaseStudy::query()->orderBy('name')->pluck('name', 'id')->all())
                        ->helperText('Het beeld linkt naar deze case. Conceptcases worden niet getoond.'),

                    CuratorPicker::make('impact_media')
                        ->label('Beeld')
                        ->acceptedFileTypes(['image/*', 'video/*'])
                        ->helperText('Leeg = de homepage-foto of -video van de case.'),

                    TextInput::make('impact_title')
                        ->label('Titel')
                        ->placeholder('HCOB | Trust Through Every Touchpoint')
                        ->maxLength(120),

                    Textarea::make('impact_body')
                        ->label('Tekst')
                        ->rows(4)
                        ->helperText('Enter = nieuwe regel.'),

                    Repeater::make('impact_stats')
                        ->label('Cijfers')
                        ->schema([
                            TextInput::make('value')
                                ->label('Waarde')
                                ->required()
                                ->maxLength(12)
                                ->helperText('Bijvoorbeeld +23%'),
                            TextInput::make('label')
                                ->label('Bijschrift')
                                ->required()
                                ->maxLength(60),
                        ])
                        ->columns(2)
                        ->defaultItems(0)
                        ->maxItems(4)
                        ->reorderable()
                        ->addActionLabel('Cijfer toevoegen')
                        ->itemLabel(fn (array $state): string => trim(($state['value'] ?? '').' '.($state['label'] ?? '')) ?: 'Cijfer'),
                ]),

            Section::make('Insights (blogs bij deze industrie)')
                ->description('Kies hier welke blogs onder deze industrie staan.')
                ->schema([
                    TextInput::make('insights_title')
                        ->label('Titel')
                        ->default('Insights')
                        ->maxLength(80),

                    Select::make('insights_blogs')
                        ->label('Blogs die hier getoond worden')
                        ->multiple()
                        ->searchable()
                        ->maxItems(3)
                        ->options(fn (): array => Blog::query()->published()->latest('published_at')->pluck('title', 'id')->all())
                        ->helperText('Maximaal 3, in de volgorde waarin je ze kiest. Alleen gepubliceerde blogs. Leeg laten = geen Insights-blok en geen knop "View insights".'),
                ]),

            Section::make('Klantlogo\'s')
                ->schema([
                    LogoColorSelect::make('proof_logos_color', LogoColor::Yellow),

                    Repeater::make('proof_logos')
                        ->label('Logo\'s')
                        ->schema([
                            CuratorPicker::make('logo')
                                ->constrained()
                                ->label('Logo')
                                ->acceptedFileTypes(['image/*'])
                                ->required(),

                            TextInput::make('name')
                                ->label('Merknaam (alt tekst)')
                                ->maxLength(80),
                        ])
                        ->columns(2)
                        ->reorderable()
                        ->collapsible()
                        ->itemLabel(fn (array $state): string => $state['name'] ?? 'Logo'),
                ]),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sort_order')
                    ->label('#')
                    ->sortable()
                    ->width(50),

                TextColumn::make('name')
                    ->label('Naam')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (CaseStatus $state): string => $state === CaseStatus::Published ? 'success' : 'warning')
                    ->formatStateUsing(fn (CaseStatus $state): string => $state->label()),

                TextColumn::make('updated_at')
                    ->label('Bijgewerkt')
                    ->dateTime('d M Y')
                    ->sortable(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->reorderRecordsTriggerAction(fn (Action $action, bool $isReordering): Action => $action
                ->button()
                ->label($isReordering ? 'Klaar met sorteren' : 'Volgorde aanpassen'))
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListIndustries::route('/'),
            'create' => CreateIndustry::route('/create'),
            'edit' => EditIndustry::route('/{record}/edit'),
        ];
    }
}
