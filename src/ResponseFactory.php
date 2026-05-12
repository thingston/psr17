<?php

declare(strict_types=1);

namespace Thingston\Psr17;

use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Thingston\Psr7\Response;

final class ResponseFactory implements ResponseFactoryInterface
{
    private const EMPTY_HEADERS = [];

    private const PROTOCOL_VERSION = '1.1';

    public function createResponse(int $code = 200, string $reasonPhrase = ''): ResponseInterface
    {
        if (\func_num_args() < 2) {
            return new Response($code);
        }

        return new Response($code, self::EMPTY_HEADERS, null, self::PROTOCOL_VERSION, $reasonPhrase);
    }
}
