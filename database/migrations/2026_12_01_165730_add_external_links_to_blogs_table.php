<?php

use App\Models\Media;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Feedback 01-12: voorlopig geen eigen blogpagina's. Insights linken direct
     * naar een externe bron (artikel of podcast). De bestaande artikelen gaan op
     * concept, zodat ze later weer gebruikt kunnen worden.
     */
    public function up(): void
    {
        Schema::table('blogs', function (Blueprint $table): void {
            $table->string('type')->default('article')->after('slug');
            $table->string('external_url', 500)->nullable()->after('type');
            $table->string('source')->nullable()->after('external_url');
        });

        DB::table('blogs')
            ->whereNull('external_url')
            ->where('status', 'published')
            ->update(['status' => 'concept']);

        foreach ($this->items() as $item) {
            if (DB::table('blogs')->where('external_url', $item['external_url'])->exists()) {
                continue;
            }

            DB::table('blogs')->insert([
                'title' => $item['title'],
                'slug' => $this->uniqueSlug($item['title']),
                'type' => $item['type'],
                'external_url' => $item['external_url'],
                'source' => $item['source'],
                'category' => $item['type'] === 'podcast' ? 'Podcast' : 'Article',
                'intro' => $item['intro'],
                'header_photo' => $this->importImage($item['image'], $item['title']),
                'status' => 'published',
                'published_at' => $item['published_at'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('blogs')->whereNotNull('external_url')->delete();

        Schema::table('blogs', function (Blueprint $table): void {
            $table->dropColumn(['type', 'external_url', 'source']);
        });
    }

    /**
     * Lijst van Gijs (01-12). Podcast-intro's schrijft het team nog zelf.
     *
     * @return list<array{title: string, type: string, external_url: string, source: string, intro: string|null, image: string, published_at: string|null}>
     */
    private function items(): array
    {
        return [
            [
                'title' => 'Maak een held van je merk met Gijsbregt Vijn',
                'type' => 'podcast',
                'external_url' => 'https://namarama.nl/podcast/maak-een-held-van-je-merk-met-gijsbregt-vijn/',
                'source' => 'Namarama',
                'intro' => null,
                'image' => 'namarama-podcast.png',
                'published_at' => null,
            ],
            [
                'title' => 'Lemon Scented Tea & Credible Creativity Event over succesvolle merken',
                'type' => 'article',
                'external_url' => 'https://marketingreport.nl/lemon-scented-tea-and-credible-creativity-evenement',
                'source' => 'Marketing Report',
                'intro' => 'Lemon Scented Tea organiseerde op 24 september in hartje Amsterdam het Credible Creativity Event in het eigen kantoor. Marketing Report was aanwezig en doet verslag.',
                'image' => 'credible-creativity-event.webp',
                'published_at' => '2026-09-28 18:09:00',
            ],
            [
                'title' => 'Waarom AI je marketing niet gaat redden en 6 dingen die wel werken',
                'type' => 'podcast',
                'external_url' => 'https://www.youtube.com/watch?v=AxO8rRuPqxI',
                'source' => 'Daniel Kuipers Podcast',
                'intro' => null,
                'image' => 'daniel-kuipers-podcast.jpg',
                'published_at' => '2026-06-06 06:00:00',
            ],
            [
                'title' => 'The golden moments in your passenger experience are created by your employees',
                'type' => 'article',
                'external_url' => 'https://www.passengerterminaltoday.com/opinion/opinion-the-golden-moments-in-your-passenger-experience-are-created-by-your-employees.html',
                'source' => 'Passenger Terminal Today',
                'intro' => 'Passenger expectations are soaring. Modern travelers demand seamless, personalized experiences from check-in to take-off.',
                'image' => 'golden-moments.jpg',
                'published_at' => '2025-02-05 15:48:00',
            ],
            [
                'title' => 'Gijsbregt Vijn: “Let’s go is ons mantra; onverschilligheid onze tegenstander”',
                'type' => 'article',
                'external_url' => 'https://marketingreport.nl/gijsbregt-vijn-lemon-scented-tea-let-s-go-is-ons-mantra-onverschilligheid-onze-tegenstander',
                'source' => 'Marketing Report',
                'intro' => 'Gijsbregt Vijn is de eigenaar en CEO van Lemon Scented Tea. Marketing Report spreekt hem over het creatieve bureau, over Lemon CXbyEX, trends en ontwikkelingen in de markt.',
                'image' => 'interview-lets-go.webp',
                'published_at' => '2024-05-21 15:56:00',
            ],
            [
                'title' => '#15 Gijsbregt Vijn – Lemon Scented Tea',
                'type' => 'podcast',
                'external_url' => 'https://open.spotify.com/episode/46yfyERilUtKFjVSUq8eoJ',
                'source' => 'Agency Runners',
                'intro' => null,
                'image' => 'spotify-episode-15.jpg',
                'published_at' => '2023-07-19 06:45:00',
            ],
        ];
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $i = 2;

        while (DB::table('blogs')->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    private function importImage(string $file, string $title): ?string
    {
        $source = public_path('figma-assets/insights/'.$file);

        if (! is_file($source)) {
            return null;
        }

        $path = 'insights/'.$file;
        Storage::disk('public')->put($path, (string) file_get_contents($source));
        [$width, $height] = getimagesize($source) ?: [null, null];
        $ext = pathinfo($file, PATHINFO_EXTENSION);

        $media = Media::query()->firstOrCreate(['path' => $path], [
            'disk' => 'public',
            'directory' => 'insights',
            'visibility' => 'public',
            'name' => pathinfo($file, PATHINFO_FILENAME),
            'title' => $title,
            'width' => $width,
            'height' => $height,
            'size' => Storage::disk('public')->size($path),
            'type' => match ($ext) {
                'jpg', 'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'webp' => 'image/webp',
                default => 'application/octet-stream',
            },
            'ext' => $ext,
        ]);

        return (string) $media->getKey();
    }
};
