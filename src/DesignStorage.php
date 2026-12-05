<?php

namespace Kojonos\DecoBox;

use Flarum\Foundation\Paths;
use RuntimeException;
use InvalidArgumentException;

class DesignStorage
{
    public const FILES = [
        'forum.less',
        'media.less',
        'dark.less',
        'storage.less',
    ];

    private string $directory;

    public function __construct(Paths $paths)
    {
        $this->directory = $paths->storage.'/decobox';
    }

    public function initialize(): void
    {
        if (!is_dir($this->directory)) {
            if (!mkdir($this->directory, 0750, true)
                && !is_dir($this->directory)) {
                throw new RuntimeException(
                    'Unable to create DecoBox storage directory.'
                );
            }
        }

        foreach (self::FILES as $name) {
            $target = $this->path($name);

            if (file_exists($target)) {
                continue;
            }

            $legacy = dirname(__DIR__).'/resources/less/'.$name;

            $content = is_file($legacy)
                ? file_get_contents($legacy)
                : '';

            if ($content === false) {
                throw new RuntimeException(
                    'Unable to read existing DecoBox file.'
                );
            }

            $handle = @fopen($target, 'x');

            if ($handle === false) {
                if (is_file($target)) {
                    continue;
                }

                throw new RuntimeException(
                    'Unable to initialize DecoBox file.'
                );
            }

            try {
                if (fwrite($handle, $content) !== strlen($content)) {
                    throw new RuntimeException(
                        'Unable to write DecoBox file.'
                    );
                }
            } finally {
                fclose($handle);
            }
        }
    }

    public function path(string $name): string
    {
        if (!in_array($name, self::FILES, true)) {
            throw new InvalidArgumentException(
                'Invalid DecoBox filename.'
            );
        }

        return $this->directory.'/'.$name;
    }
}
