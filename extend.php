<?php

use Flarum\Extend;
use Kojonos\DecoBox\Extend\DesignAssets;
use Kojonos\DecoBox\Api\Controller\ReadCssController;
use Kojonos\DecoBox\Api\Controller\SaveCssController;

return [
    new Extend\Locales(__DIR__.'/locale'),

    new DesignAssets(),

    (new Extend\Frontend('admin'))
        ->js(__DIR__.'/js/dist/admin.js')
        ->css(__DIR__.'/resources/admin.less'),

    (new Extend\Routes('api'))
        ->get('/decobox', 'decobox.read', ReadCssController::class)
        ->post('/decobox', 'decobox.save', SaveCssController::class),
];
