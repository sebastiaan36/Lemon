<?php

namespace App\Console\Commands;

use App\Models\Media;
use App\Models\User;
use App\Services\BunnyStream;
use App\Support\VideoStream;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('site:check')]
#[Description('Controleert productie-instellingen, build en lokale mediastatus zonder wijzigingen of uploads')]
class CheckProduction extends Command
{
    public function handle(BunnyStream $stream): int
    {
        $path = public_path('build/manifest.json');
        $manifest = is_readable($path) ? json_decode(file_get_contents($path), true) : null;
        $assets = is_array($manifest) ? $manifest : [];
        $missing = $videos = $ready = 0;

        foreach (Media::query()->select(['id', 'disk', 'path', 'type', 'custom_properties'])->lazyById() as $media) {
            if ($media->disk === 'public' && ! Storage::disk('public')->exists($media->path)) {
                $missing++;
            }

            if (VideoStream::isStreamable($media)) {
                $videos++;
                if (VideoStream::isReady($media)) {
                    $ready++;
                }
            }
        }

        $checks = [
            'Productiemodus' => app()->isProduction(),
            'Debug uit' => ! config('app.debug'),
            'APP_KEY ingesteld' => filled(config('app.key')),
            'HTTPS in APP_URL' => parse_url(config('app.url'), PHP_URL_SCHEME) === 'https' && filled(parse_url(config('app.url'), PHP_URL_HOST)),
            'Secure sessiecookies' => (bool) config('session.secure'),
            'Geen Vite-ontwikkelserver' => ! file_exists(public_path('hot')),
            'Productiebuild compleet' => isset($assets['resources/js/app.ts'], $assets['resources/css/filament/theme.css'])
                && collect($assets)->every(fn ($asset) => filled($asset['file'] ?? null) && is_file(public_path('build/'.$asset['file']))),
            'Publieke opslag gekoppeld' => is_dir(public_path('storage'))
                && realpath(public_path('storage')) === realpath(Storage::disk('public')->path('')),
            'Beheeraccount aanwezig' => User::query()->exists(),
            'Geen standaard testaccount' => ! User::query()->where('email', 'test@example.com')->exists(),
            "Ontbrekende publieke originelen ($missing)" => $missing === 0,
            'Bunny Stream ingesteld' => $stream->isConfigured(),
            "Video’s met status gereed ($ready/$videos)" => $videos === $ready,
        ];

        foreach ($checks as $label => $ok) {
            $this->line(($ok ? '<info>OK</info> ' : '<error>LET OP</error> ').$label);
        }

        return in_array(false, $checks, true) ? self::FAILURE : self::SUCCESS;
    }
}
