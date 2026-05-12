<?php

declare(strict_types=1);

namespace Thingston\Psr17;

use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UriInterface;
use Thingston\Psr7\ServerRequest;
use Thingston\Psr7\Uri;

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
            if ($uri instanceof UriInterface) {
                if ($uri->getQuery() === '') {
                    return new ServerRequest($method, $uri);
                }
            } elseif (!\str_contains($uri, '?')) {
                return new ServerRequest($method, $uri);
            }
        }

        $resolvedUri = \is_string($uri) ? new Uri($uri) : $uri;

        return new ServerRequest(
            $method,
            $resolvedUri,
            self::EMPTY_HEADERS,
            null,
            self::PROTOCOL_VERSION,
            $serverParams,
            [],
            self::createQueryParams($resolvedUri)
        );
    }

    /**
     * @return array<int|string, mixed>
     */
    private static function createQueryParams(UriInterface $uri): array
    {
        $query = $uri->getQuery();

        if ($query === '') {
            return [];
        }

        \parse_str($query, $queryParams);

        return $queryParams;
    }
}
