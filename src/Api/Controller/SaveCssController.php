<?php

namespace Kojonos\DecoBox\Api\Controller;

use Flarum\Http\RequestUtil;
use Kojonos\DecoBox\DesignStorage;
use Flarum\Frontend\RecompileFrontendAssets;
use Flarum\Locale\LocaleManager;
use Flarum\Settings\SettingsRepositoryInterface;
use Illuminate\Contracts\Container\Container;
use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Server\RequestHandlerInterface;

class SaveCssController implements RequestHandlerInterface
{
    public function __construct(
        protected Container $container,
        protected DesignStorage $storage
    ) {}

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        RequestUtil::getActor($request)->assertAdmin();

        $body = $request->getParsedBody();
        $css = $body['css'] ?? null;
        $original = $body['original'] ?? null;

        $name = $body['file'] ?? 'forum.less';

        if (!in_array($name, ['forum.less', 'media.less', 'dark.less', 'storage.less'], true)) {
            return $this->error('decobox.admin.errors.invalid_file');
        }

        $this->storage->initialize();
        $file = $this->storage->path($name);

        if (!is_string($css) || strlen($css) > 5000000) {
            return $this->error('decobox.admin.errors.invalid_css');
        }

        if (preg_match('/data-uri\s*\(/i', $css)) {
            return $this->error('decobox.admin.errors.data_uri');
        }

        $lock = fopen(dirname($file).'/forum.less.lock', 'c');

        if (!$lock) {
            return $this->error('decobox.admin.errors.lock_failed');
        }

        if (!flock($lock, LOCK_EX)) {
            fclose($lock);
            return $this->error('decobox.admin.errors.lock_failed');
        }

        $temp = null;

        try {
            $current = file_get_contents($file);

            if ($current === false || $current !== $original) {
                return $this->error(
                    'decobox.admin.errors.file_changed'
                );
            }

            $temp = tempnam(dirname($file), 'css-check-');

            if ($temp === false ||
                file_put_contents($temp, $css) !== strlen($css)) {
                throw new \RuntimeException('decobox.admin.errors.temp_failed');
            }

            if ($name === 'storage.less') {
                if (!copy($file, $file.'.bak')) {
                    throw new \RuntimeException('decobox.admin.errors.backup_failed');
                }

                chmod($temp, fileperms($file) & 0777);

                if (!rename($temp, $file)) {
                    throw new \RuntimeException('decobox.admin.errors.write_failed');
                }

                $temp = null;

                return new JsonResponse(['success' => true]);
            }

            $assets = $this->container->make('flarum.assets.forum');

            $compiler = $assets->makeCss();

            $compiler->setFileSourceOverrides([
                [
                    'file' => $name,
                    'extensionId' => 'kojonos-kj-decobox',
                    'newFilePath' => $temp
                ]
            ]);

            $getSources = new \ReflectionMethod($compiler, 'getSources');
            $render = new \ReflectionMethod($compiler, 'renderOutput');

            $sources = $getSources->invoke($compiler);

            $found = false;

            foreach ($sources as $source) {
                if ($source instanceof \Flarum\Frontend\Compiler\Source\FileSource &&
                    $source->getExtensionId() === 'kojonos-kj-decobox' &&
                    basename($source->getPath()) === $name) {
                    $found = true;
                }
            }

            if (!$found) {
                throw new \RuntimeException('decobox.admin.errors.source_missing');
            }

            $render->invoke($compiler, $sources);

            if (!copy($file, $file.'.bak')) {
                throw new \RuntimeException('decobox.admin.errors.backup_failed');
            }

            chmod($temp, fileperms($file) & 0777);

            if (!rename($temp, $file)) {
                throw new \RuntimeException('decobox.admin.errors.write_failed');
            }

            $temp = null;

            try {
                (new RecompileFrontendAssets(
                    $assets,
                    $this->container->make(LocaleManager::class),
                    $this->container->make('events'),
                    $this->container->make(SettingsRepositoryInterface::class)
                ))->markDirty();
            } catch (\Throwable $e) {
                if (!copy($file.'.bak', $file)) {
                    throw new \RuntimeException('decobox.admin.errors.restore_failed');
                }
                throw $e;
            }

            return new JsonResponse(['success' => true]);

        } catch (\Throwable $e) {
            return $this->error($e->getMessage());

        } finally {
            if ($temp && is_file($temp)) {
                unlink($temp);
            }

            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    protected function error(string $message): JsonResponse
    {
        return new JsonResponse([
            'errors' => [
                ['status' => '422', 'detail' => $message]
            ]
        ], 422);
    }
}
