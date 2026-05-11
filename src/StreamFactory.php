<?php

declare(strict_types=1);

namespace Thingston\Psr17;

use Nyholm\Psr7\Stream;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;

final class StreamFactory implements StreamFactoryInterface
{
    public function createStream(string $content = ''): StreamInterface
    {
        return Stream::create($content);
    }

    public function createStreamFromFile(string $filename, string $mode = 'r'): StreamInterface
    {
        if ($filename === '') {
            throw new \RuntimeException('Path cannot be empty');
        }

        if ($mode === '') {
            throw new \InvalidArgumentException(\sprintf('The mode "%s" is invalid.', $mode));
        }

        match ($mode[0]) {
            'r', 'w', 'a', 'x', 'c' => null,
            default => throw new \InvalidArgumentException(\sprintf('The mode "%s" is invalid.', $mode)),
        };

        $resource = @\fopen($filename, $mode);
        if ($resource !== false) {
            return Stream::create($resource);
        }

        throw new \RuntimeException(\sprintf('The file "%s" cannot be opened.', $filename));
    }

    public function createStreamFromResource($resource): StreamInterface
    {
        return Stream::create($resource);
    }
}
