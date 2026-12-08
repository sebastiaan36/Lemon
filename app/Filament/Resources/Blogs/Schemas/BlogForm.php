<?php

namespace App\Filament\Resources\Blogs\Schemas;

use App\Enums\BlogType;
use App\Enums\CaseStatus;
use App\Models\Blog;
use Awcodes\Curator\Components\Forms\CuratorPicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class BlogForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Type en link')
                    ->description('Met een externe link opent de kaart direct de bron (artikel of podcast) en is er geen eigen blogpagina. Laat leeg voor een eigen artikel.')
                    ->schema([
                        Select::make('type')
                            ->label('Type')
                            ->options(collect(BlogType::cases())->mapWithKeys(fn (BlogType $type): array => [$type->value => $type->label()])->all())
                            ->default(BlogType::Article->value)
                            ->required(),

                        TextInput::make('source')
                            ->label('Bron')
                            ->placeholder('Bijv. Marketing Report of Agency Runners')
                            ->helperText('Staat op de kaart naast het type.')
                            ->maxLength(80),

                        TextInput::make('external_url')
                            ->label('Externe link')
                            ->url()
                            ->maxLength(500)
                            ->placeholder('https://')
                            ->columnSpanFull(),
                    ])->columns(2),

                Section::make('Blog')
                    ->schema([
                        TextInput::make('title')
                            ->label('Titel')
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

                        TextInput::make('category')
                            ->label('Categorie')
                            ->helperText('Wordt gebruikt voor het filter op de blogpagina.')
                            ->maxLength(60)
                            ->datalist(fn (): array => Blog::query()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category')->all()),

                        TagsInput::make('tags')
                            ->label('Tags')
                            ->helperText('Extra labels naast de categorie, bijv. de branche.')
                            ->reorderable(),

                        Select::make('status')
                            ->label('Status')
                            ->options(collect(CaseStatus::cases())->mapWithKeys(fn (CaseStatus $status): array => [$status->value => $status->label()])->all())
                            ->default(CaseStatus::Concept->value)
                            ->required(),

                        DateTimePicker::make('published_at')
                            ->label('Publicatiedatum')
                            ->seconds(false),

                        CuratorPicker::make('header_photo')
                            ->label('Header foto')
                            ->acceptedFileTypes(['image/*'])
                            ->maxSize(50 * 1024)
                            ->columnSpanFull(),

                        Textarea::make('intro')
                            ->label('Intro')
                            ->helperText('Grote openingstekst boven de content. Bij een externe link: de korte introductie op het overzicht.')
                            ->rows(3)
                            ->maxLength(600)
                            ->columnSpanFull(),

                        RichEditor::make('content')
                            ->label('Content')
                            ->toolbarButtons([
                                ['bold', 'italic', 'underline', 'strike', 'link'],
                                ['h1', 'h2', 'h3', 'paragraph'],
                                ['alignStart', 'alignCenter', 'alignEnd'],
                                ['blockquote', 'bulletList', 'orderedList'],
                                ['attachFiles', 'undo', 'redo'],
                            ])
                            ->fileAttachmentsDisk('public')
                            ->fileAttachmentsDirectory('blog-content')
                            ->fileAttachmentsVisibility('public')
                            ->fileAttachmentsAcceptedFileTypes(['image/png', 'image/jpeg', 'image/webp', 'image/gif'])
                            ->helperText('Inline afbeeldingen: PNG, JPG, WebP of GIF. Gebruik de mediabibliotheek voor SVG.')
                            ->columnSpanFull(),
                    ])->columns(2),

                Section::make('Auteur')
                    ->description('Wordt naast de titel getoond en bij citaten (blockquote) in de content.')
                    ->schema([
                        TextInput::make('author_name')
                            ->label('Naam')
                            ->maxLength(120),

                        CuratorPicker::make('author_photo')
                            ->label('Foto')
                            ->acceptedFileTypes(['image/*'])
                            ->maxSize(10 * 1024),
                    ])->columns(2),

                Section::make('SEO')
                    ->collapsed()
                    ->schema([
                        TextInput::make('seo_title')
                            ->label('SEO titel')
                            ->maxLength(70),

                        Textarea::make('meta_description')
                            ->label('Meta description')
                            ->rows(3)
                            ->maxLength(160),

                        CuratorPicker::make('seo_image')
                            ->label('Social media afbeelding')
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->helperText('Beeld bij het delen op LinkedIn, WhatsApp, Facebook enz. Ideaal 1200×630 px (JPG of PNG). Leeg = de hero-afbeelding van de pagina.'),
                    ]),
            ]);
    }
}
