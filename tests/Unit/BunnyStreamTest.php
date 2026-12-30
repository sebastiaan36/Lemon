<?php

use App\Services\BunnyStream;

it('requires all three Bunny Stream settings', function () {
    expect((new BunnyStream('key', '123', 'stream.test'))->isConfigured())->toBeTrue()
        ->and((new BunnyStream(null, '123', 'stream.test'))->isConfigured())->toBeFalse()
        ->and((new BunnyStream('key', '', 'stream.test'))->isConfigured())->toBeFalse()
        ->and((new BunnyStream('key', '123', ' '))->isConfigured())->toBeFalse();
});
