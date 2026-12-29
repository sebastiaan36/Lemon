<?php

namespace App\Filament\Resources\Cases;

use App\Enums\CaseStatus;
use App\Enums\LogoColor;
use App\Filament\Forms\LogoColorSelect;
use App\Filament\Resources\Cases\Pages\CreateCaseStudy;
use App\Filament\Resources\Cases\Pages\EditCaseStudy;
use App\Filament\Resources\Cases\Pages\ListCaseStudies;
use App\Models\CaseStudy;
use App\Support\CaseBlockSettings;
use Awcodes\Curator\Components\Forms\CuratorPicker;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class CaseStudyResource extends Resource
{
    protected static ?string $model = CaseStudy::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFilm;

    protected static ?string $navigationLabel = 'Cases';

    protected static ?string $pluralModelLabel = 'Cases';

    protected static ?string $modelLabel = 'Case';

    /**
     * Text position and image darkening for a block with text over an image.
     */
    private static function imageBlockFields(string $block): Fieldset
    {
        return Fieldset::make('Weergave')
            ->schema([
                ToggleButtons::make("block_settings.{$block}.text_position")
                    ->label('Positie van de tekst')
                    ->options(CaseBlockSettings::TEXT_POSITIONS)
                    ->default('right')
                    ->inline()
                    ->helperText('Op desktop. Op mobiel staat de tekst altijd onderin het beeld.'),
                Select::make("block_settings.{$block}.overlay")
                    ->label('Beeld donkerder maken')
                    ->options(CaseBlockSettings::overlayOptions())
                    ->default(0)
                    ->selectablePlaceholder(false)
                    ->helperText('Legt een zwarte laag over de foto of video, zodat de tekst beter leesbaar is.'),
            ])
            ->columns(2)
            ->columnSpanFull();
    }

    private static function backgroundField(string $block, string $defaultLabel = 'Standaard (kleurstelling van de case)'): Select
    {
        return Select::make("block_settings.{$block}.background")
            ->label('Achtergrondkleur van dit blok')
            ->options(CaseBlockSettings::BACKGROUNDS)
            ->placeholder($defaultLabel)
            ->helperText('De tekstkleur past zich automatisch aan, zodat de tekst leesbaar blijft.')
            ->columnSpanFull();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Basis')
                ->schema([
                    TextInput::make('name')
                        ->label('Naam')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (callable $set, ?string $state, string $operation): void {
                            if ($operation === 'create') {
                                $set('slug', Str::slug($state ?? ''));
                            }
                        }),

                    TextInput::make('slug')
                        ->label('Slug')
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true),

                    TextInput::make('client_name')
                        ->label('Klantnaam')
                        ->maxLength(255),

                    Select::make('style_variant')
                        ->label('Opmaak')
                        ->options([
                            1 => 'Kleurstelling 1 — groen',
                            2 => 'Kleurstelling 2 — geel',
                            3 => 'Kleurstelling 3 — geel op zwart',
                        ])
                        ->default(1)
                        ->required()
                        ->helperText('Bepaalt de kleuren van titels, lijnen, statistieken en de highlight-banner.'),

                    Toggle::make('is_featured')
                        ->label('Tonen op homepage')
                        ->helperText('Zet aan om deze case in de carousel op de homepage te tonen.')
                        ->default(false),

                    Toggle::make('show_in_menu')
                        ->label('Tonen in menu')
                        ->helperText('De uitgelichte case in het uitklapmenu. Er kan er maar één aan staan: zet je hem hier aan, dan gaat hij bij de andere case uit. Staat hij nergens aan, dan toont het menu een willekeurige homepage-case. Gebruikt de homepage-foto of -video van de case.')
                        ->default(false),

                    TextInput::make('sort_order')
                        ->label('Volgorde')
                        ->numeric()
                        ->default(0)
                        ->helperText('Lagere nummers worden eerst getoond. Makkelijker: sleep de cases in het overzicht via "Volgorde aanpassen".'),

                    Select::make('status')
                        ->label('Status')
                        ->options(collect(CaseStatus::cases())->mapWithKeys(fn (CaseStatus $status): array => [$status->value => $status->label()])->all())
                        ->default(CaseStatus::Concept->value)
                        ->required()
                        ->helperText('Concept-cases zijn alleen zichtbaar voor ingelogde gebruikers.'),
                ])->columns(2),

            Section::make('Hero')
                ->schema([
                    TextInput::make('hero_subtitle')
                        ->label('Subtitel boven hero'),
                    TextInput::make('hero_title_line_1')
                        ->label('Hero titel regel 1')
                        ->required()
                        ->helperText('Elke regel wordt apart onder elkaar getoond op de case detailpagina.'),
                    TextInput::make('hero_title_line_2')
                        ->label('Hero titel regel 2'),
                    TextInput::make('hero_title_line_3')
                        ->label('Hero titel regel 3'),
                    CuratorPicker::make('hero_media')
                        ->label('Hero media')
                        ->acceptedFileTypes(['image/*', 'video/*']),
                    TextInput::make('hero_duration')
                        ->label('Duur-label')
                        ->helperText('Bijvoorbeeld 0:45'),
                ])->columns(2),

            Section::make('Metadata onder hero')
                ->schema([
                    CuratorPicker::make('intro_logo')
                        ->constrained()
                        ->label('Klein klantlogo')
                        ->acceptedFileTypes(['image/*'])
                        ->maxSize(10 * 1024),
                    LogoColorSelect::make('intro_logo_color', LogoColor::Original),
                    TagsInput::make('touchpoints')
                        ->label('Services')
                        ->placeholder('Voeg service toe')
                        ->helperText('Staan op de case als "Services" en worden ook gebruikt voor het filter op de cases-pagina en voor de labels op About, CXbyEX en Industries.'),
                    TextInput::make('overview_title')
                        ->label('Linker titelblok')
                        ->helperText('Bijvoorbeeld: With great animals comes great responsibility.'),
                    Textarea::make('overview_body')
                        ->label('Rechter introductietekst')
                        ->rows(5),
                    self::backgroundField('overview'),
                ])->columns(2),

            Section::make('Galerijblok')
                ->description('Slider met afbeeldingen en/of videos. Items behouden hun originele aspect ratio.')
                ->schema([
                    CuratorPicker::make('gallery_items')
                        ->label('Galerij items (afbeelding of video)')
                        ->multiple()
                        ->acceptedFileTypes(['image/*', 'video/*']),
                ]),

            Section::make('Highlight sectie')
                ->description('Banner in de accentkleur van de gekozen opmaak.')
                ->schema([
                    TextInput::make('highlight_title')
                        ->label('Grote titel'),
                    Textarea::make('highlight_body')
                        ->label('Beschrijving')
                        ->rows(5),
                    CuratorPicker::make('highlight_media')
                        ->label('Visual')
                        ->acceptedFileTypes(['image/*', 'video/*']),
                    TextInput::make('highlight_button_text')
                        ->label('Knoptekst'),
                    self::backgroundField('highlight', 'Standaard (accentkleur van de case)'),
                ])->columns(2),

            Section::make('Campagneblok')
                ->schema([
                    TextInput::make('campaign_title')
                        ->label('Titel op dark image'),
                    Textarea::make('campaign_body')
                        ->label('Beschrijving op dark image')
                        ->rows(5),
                    CuratorPicker::make('campaign_media')
                        ->label('Grote afbeelding of video')
                        ->acceptedFileTypes(['image/*', 'video/*']),
                    self::imageBlockFields('campaign'),
                ])->columns(2),

            Section::make('Storyblok')
                ->description('Full-bleed afbeelding/video met witte tekst-overlay rechts (campagne-style).')
                ->schema([
                    CuratorPicker::make('story_media')
                        ->label('Afbeelding of video')
                        ->acceptedFileTypes(['image/*', 'video/*']),
                    TextInput::make('story_title')
                        ->label('Overlay titel'),
                    Textarea::make('story_body')
                        ->label('Overlay beschrijving')
                        ->rows(5),
                    self::imageBlockFields('story'),
                ])->columns(2),

            Section::make('Beeldcarousel boven callout')
                ->description('Tekstblok links met rechts een scrollbare reeks afbeeldingen. De pijltjes op de site bladeren door de geüploade afbeeldingen.')
                ->schema([
                    Textarea::make('pre_callout_title')
                        ->label('Titel')
                        ->rows(3)
                        ->helperText('Gebruik regel-enters als de titel op vaste regels moet afbreken.'),
                    Textarea::make('pre_callout_body')
                        ->label('Beschrijving')
                        ->rows(6),
                    CuratorPicker::make('pre_callout_gallery_items')
                        ->label('Afbeeldingen')
                        ->multiple()
                        ->acceptedFileTypes(['image/*'])
                        ->maxSize(50 * 1024)
                        ->columnSpanFull(),
                    self::backgroundField('pre_callout'),
                ])->columns(2),

            Section::make('Callout (grote tussentitel)')
                ->description('Grote tussentitel zoals "Go,Go,Go Koala!" — gebruik regel-einters voor meerdere regels.')
                ->schema([
                    Textarea::make('callout_title')
                        ->label('Titel')
                        ->rows(3)
                        ->helperText('Toon op aparte regels door enter te gebruiken.'),
                    self::backgroundField('callout'),
                ]),

            Section::make('Tweede storyblok')
                ->description('Grote afbeelding links met beschrijving en CTA-knop rechts.')
                ->schema([
                    CuratorPicker::make('secondary_story_media')
                        ->label('Afbeelding of video')
                        ->acceptedFileTypes(['image/*', 'video/*']),
                    Textarea::make('secondary_story_body')
                        ->label('Beschrijving')
                        ->rows(6),
                    TextInput::make('secondary_story_button_text')
                        ->label('CTA-knoptekst')
                        ->helperText('Bijvoorbeeld "Tell us about your project". Leeg = geen knop.'),
                    self::backgroundField('secondary_story'),
                ])->columns(2),

            Section::make('Resultaten')
                ->schema([
                    TextInput::make('results_heading')
                        ->label('Sectietitel')
                        ->default('Results'),
                    Repeater::make('results_stats')
                        ->label('Statistieken')
                        ->schema([
                            TextInput::make('prefix')
                                ->label('Prefix')
                                ->helperText('Bijvoorbeeld Top'),
                            TextInput::make('value')
                                ->label('Waarde')
                                ->required()
                                ->helperText('Bijvoorbeeld 2x, 15% of 10'),
                            TextInput::make('suffix')
                                ->label('Suffix')
                                ->helperText('Kleine eenheid achter de waarde, bijvoorbeeld k'),
                            TextInput::make('label')
                                ->label('Bijschrift')
                                ->required(),
                        ])
                        ->helperText('Maximaal 4. Bij 4 cijfers worden ze op desktop iets kleiner, zodat ze naast elkaar passen.')
                        ->defaultItems(0)
                        ->maxItems(4)
                        ->addActionLabel('Stat toevoegen')
                        ->collapsible(),
                    self::backgroundField('results'),
                ]),

            Section::make('Optioneel onderpaneel')
                ->schema([
                    TextInput::make('optional_panel_title')
                        ->label('Titel'),
                    Textarea::make('optional_panel_body')
                        ->label('Beschrijving')
                        ->rows(4),
                    TextInput::make('optional_panel_button_text')
                        ->label('Knoptekst'),
                    self::backgroundField('optional_panel'),
                ])->columns(2),

            Section::make('Homepage media')
                ->schema([
                    CuratorPicker::make('homepage_video_id')
                        ->label('Homepage video')
                        ->acceptedFileTypes(['video/mp4', 'video/webm', 'video/*']),

                    CuratorPicker::make('homepage_photo_id')
                        ->label('Homepage foto')
                        ->acceptedFileTypes(['image/*'])
                        ->maxSize(50 * 1024),

                    Toggle::make('autoplay_video')
                        ->label('Video direct afspelen (geen foto tonen)')
                        ->helperText('Aan: video speelt direct af op de overzichtspagina. Uit: foto wordt getoond, video speelt bij hover.')
                        ->default(false)
                        ->columnSpanFull(),
                ])->columns(2),

            Section::make('SEO')
                ->description('Wordt gebruikt voor zoekmachines en social-share-previews.')
                ->collapsed()
                ->schema([
                    TextInput::make('seo_title')
                        ->label('SEO titel')
                        ->maxLength(70)
                        ->helperText('Aanbevolen ~60 tekens. Leeg = de naam van de case wordt gebruikt.'),

                    Textarea::make('meta_description')
                        ->label('Meta description')
                        ->rows(3)
                        ->maxLength(160)
                        ->helperText('Aanbevolen ~155 tekens.'),

                    CuratorPicker::make('seo_image')
                        ->label('Social media afbeelding')
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->helperText('Beeld bij het delen op LinkedIn, WhatsApp, Facebook enz. Ideaal 1200×630 px (JPG of PNG). Leeg = de hero-afbeelding van de pagina.'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Naam')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('slug')
                    ->label('Slug')
                    ->searchable(),

                IconColumn::make('is_featured')
                    ->label('Op homepage')
                    ->boolean(),

                IconColumn::make('show_in_menu')
                    ->label('In menu')
                    ->boolean(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (CaseStatus $state): string => $state->label())
                    ->color(fn (CaseStatus $state): string => $state === CaseStatus::Published ? 'success' : 'warning'),

                TextColumn::make('sort_order')
                    ->label('Volgorde')
                    ->sortable(),

                TextColumn::make('updated_at')
                    ->label('Bijgewerkt')
                    ->dateTime('d-m-Y')
                    ->sortable(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->reorderRecordsTriggerAction(fn (Action $action, bool $isReordering): Action => $action
                ->button()
                ->label($isReordering ? 'Klaar met sorteren' : 'Volgorde aanpassen'))
            ->actions([
                Action::make('view')
                    ->label('Bekijken')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (CaseStudy $record): string => route('cases.show', ['caseStudy' => $record->slug]))
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCaseStudies::route('/'),
            'create' => CreateCaseStudy::route('/create'),
            'edit' => EditCaseStudy::route('/{record}/edit'),
        ];
    }
}
