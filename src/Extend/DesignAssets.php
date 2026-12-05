<?php

namespace Kojonos\DecoBox\Extend;

use Flarum\Extend\ExtenderInterface;
use Flarum\Extend\Frontend;
use Flarum\Extension\Extension;
use Illuminate\Contracts\Container\Container;
use Kojonos\DecoBox\DesignStorage;

class DesignAssets implements ExtenderInterface
{
    public function extend(
        Container $container,
        ?Extension $extension = null
    ): void {
        $storage = $container->make(DesignStorage::class);

        $storage->initialize();

        (new Frontend('forum'))
            ->css($storage->path('forum.less'))
            ->css($storage->path('media.less'))
            ->css($storage->path('dark.less'))
            ->extend($container, $extension);
    }
}
