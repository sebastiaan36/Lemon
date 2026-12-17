<?php

namespace App\Console\Commands;

use App\Models\Media;
use App\Support\LogoContentBox;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('media:logo-boxes {--force : Ook afbeeldingen die al gemeten zijn opnieuw meten}')]
#[Description('Meet het zichtbare deel van transparante afbeeldingen, zodat logo\'s zonder lege randen even groot worden getoond')]
class MeasureLogoBoxes extends Command
{
    public function handle(): int
    {
        $images = Media::query()->whereIn('ext', ['png', 'webp', 'gif'])->get()
            ->filter(fn (Media $media): bool => $this->option('force')
                || ($media->custom_properties['content_box']['path'] ?? null) !== $media->path);

        $measured = 0;

        $this->withProgressBar($images, function (Media $media) use (&$measured): void {
            LogoContentBox::measure($media);
            $measured++;
        });

        $this->newLine(2);
        $this->info("Klaar: {$measured} afbeeldingen gemeten.");

        return self::SUCCESS;
    }
}
