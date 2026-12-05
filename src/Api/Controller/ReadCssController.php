<?php

namespace Kojonos\DecoBox\Api\Controller;

use Flarum\Http\RequestUtil;
use Kojonos\DecoBox\DesignStorage;
use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Server\RequestHandlerInterface;

class ReadCssController implements RequestHandlerInterface
{
    public function __construct(
        protected DesignStorage $storage
    ) {}

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        RequestUtil::getActor($request)->assertAdmin();

        $name = $request->getQueryParams()['file'] ?? 'forum.less';

        if (!in_array($name, ['forum.less', 'media.less', 'dark.less', 'storage.less'], true)) {
            return new JsonResponse(['error' => 'decobox.admin.errors.invalid_file'], 400);
        }

        $this->storage->initialize();
        $file = $this->storage->path($name);

        $css = file_get_contents($file);

        if ($css === false) {
            return new JsonResponse([
                'errors' => [
                    ['status' => '500', 'detail' => 'Unable to read design file.']
                ]
            ], 500);
        }

        return new JsonResponse(['css' => $css]);
    }
}
