<?php

declare(strict_types=1);

namespace Thingston\Psr17;

use Nyholm\Psr7\ServerRequest;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\ServerRequestInterface;

final class ServerRequestFactory implements ServerRequestFactoryInterface
{
    private const EMPTY_HEADERS = [];

    private const PROTOCOL_VERSION = '1.1';

    /**
     * @param array<string, mixed> $serverParams
     */
    public function createServerRequest(string $method, $uri, array $serverParams = []): ServerRequestInterface
    {
        if ($serverParams === []) {
            return new ServerRequest($method, $uri);
        }

        return new ServerRequest($method, $uri, self::EMPTY_HEADERS, null, self::PROTOCOL_VERSION, $serverParams);
    }
}
