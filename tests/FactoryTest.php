<?php

declare(strict_types=1);

namespace Thingston\Psr17\Tests;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\StreamInterface;
use Thingston\Psr17\RequestFactory;
use Thingston\Psr17\ResponseFactory;
use Thingston\Psr17\ServerRequestFactory;
use Thingston\Psr17\StreamFactory;
use Thingston\Psr17\UploadedFileFactory;
use Thingston\Psr17\UriFactory;
use Thingston\Psr7\Uri;

final class FactoryTest extends TestCase
{
    public function testRequestFactoryCreatesRequestFromStringUri(): void
    {
        $factory = new RequestFactory();

        $request = $factory->createRequest('POST', 'https://example.com/resource?foo=bar');

        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://example.com/resource?foo=bar', (string) $request->getUri());
        self::assertSame(['example.com'], $request->getHeader('Host'));
    }

    public function testResponseFactoryUsesDefaultReasonPhraseWhenOmitted(): void
    {
        $factory = new ResponseFactory();

        $response = $factory->createResponse(201);

        self::assertSame(201, $response->getStatusCode());
        self::assertSame('Created', $response->getReasonPhrase());
    }

    public function testResponseFactoryUsesThingstonResponseReasonPhraseRules(): void
    {
        $factory = new ResponseFactory();

        $emptyReasonResponse = $factory->createResponse(201, '');
        $customReasonResponse = $factory->createResponse(418, 'Custom');

        self::assertSame('Created', $emptyReasonResponse->getReasonPhrase());
        self::assertSame('Custom', $customReasonResponse->getReasonPhrase());
    }

    public function testServerRequestFactorySeedsServerParamsAndQueryParams(): void
    {
        $factory = new ServerRequestFactory();

        $request = $factory->createServerRequest('GET', 'https://example.com/path?foo=bar', ['HTTPS' => 'on']);

        self::assertSame('GET', $request->getMethod());
        self::assertSame(['HTTPS' => 'on'], $request->getServerParams());
        self::assertSame(['foo' => 'bar'], $request->getQueryParams());
    }

    public function testServerRequestFactoryDefaultsToEmptyServerParams(): void
    {
        $factory = new ServerRequestFactory();

        $request = $factory->createServerRequest('GET', 'https://example.com/path?foo=bar');

        self::assertSame([], $request->getServerParams());
        self::assertSame(['foo' => 'bar'], $request->getQueryParams());
    }

    public function testServerRequestFactoryKeepsEmptyQueryParamsForStringUriWithoutServerParams(): void
    {
        $factory = new ServerRequestFactory();

        $request = $factory->createServerRequest('GET', 'https://example.com/path');

        self::assertSame([], $request->getServerParams());
        self::assertSame([], $request->getQueryParams());
    }

    public function testServerRequestFactoryKeepsEmptyQueryParamsForUriInstanceWithoutServerParams(): void
    {
        $factory = new ServerRequestFactory();

        $request = $factory->createServerRequest('GET', new Uri('https://example.com/path'));

        self::assertSame([], $request->getServerParams());
        self::assertSame([], $request->getQueryParams());
    }

    public function testServerRequestFactoryCreatesEmptyQueryParamsWhenServerParamsForceFullConstruction(): void
    {
        $factory = new ServerRequestFactory();

        $request = $factory->createServerRequest('GET', 'https://example.com/path', ['HTTPS' => 'on']);

        self::assertSame(['HTTPS' => 'on'], $request->getServerParams());
        self::assertSame([], $request->getQueryParams());
    }

    public function testStreamFactoryCreatesStreamFromStringContent(): void
    {
        $factory = new StreamFactory();

        $stream = $factory->createStream('hello');

        self::assertSame('hello', (string) $stream);
    }

    public function testStreamFactoryCreatesStreamFromFile(): void
    {
        $factory = new StreamFactory();
        $filename = $this->createTempFile('stream-content');

        try {
            $stream = $factory->createStreamFromFile($filename);

            self::assertSame('stream-content', $stream->getContents());
        } finally {
            @\unlink($filename);
        }
    }

    public function testStreamFactoryRejectsEmptyFilePath(): void
    {
        $factory = new StreamFactory();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Path cannot be empty');

        $factory->createStreamFromFile('');
    }

    public function testStreamFactoryRejectsInvalidMode(): void
    {
        $factory = new StreamFactory();
        $filename = $this->createTempFile('content');

        try {
            $this->expectException(\InvalidArgumentException::class);
            $this->expectExceptionMessage('The mode "" is invalid.');

            $factory->createStreamFromFile($filename, '');
        } finally {
            @\unlink($filename);
        }
    }

    public function testStreamFactoryRejectsNonEmptyInvalidMode(): void
    {
        $factory = new StreamFactory();
        $filename = $this->createTempFile('content');

        try {
            $this->expectException(\InvalidArgumentException::class);
            $this->expectExceptionMessage('The mode "q" is invalid.');

            $factory->createStreamFromFile($filename, 'q');
        } finally {
            @\unlink($filename);
        }
    }

    public function testStreamFactoryThrowsWhenFileCannotBeOpened(): void
    {
        $factory = new StreamFactory();
        $filename = \sys_get_temp_dir() . '/missing-' . \bin2hex(\random_bytes(8));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage(\sprintf('The file "%s" cannot be opened.', $filename));

        $factory->createStreamFromFile($filename);
    }

    public function testStreamFactoryWrapsExistingResource(): void
    {
        $factory = new StreamFactory();
        $resource = \fopen('php://temp', 'r+');
        self::assertIsResource($resource);
        \fwrite($resource, 'from-resource');
        \rewind($resource);

        $stream = $factory->createStreamFromResource($resource);

        self::assertSame('from-resource', $stream->getContents());
    }

    public function testUploadedFileFactoryUsesProvidedMetadata(): void
    {
        $streamFactory = new StreamFactory();
        $factory = new UploadedFileFactory();

        $uploadedFile = $factory->createUploadedFile(
            $streamFactory->createStream('payload'),
            7,
            \UPLOAD_ERR_OK,
            'example.txt',
            'text/plain',
        );

        self::assertSame(7, $uploadedFile->getSize());
        self::assertSame(\UPLOAD_ERR_OK, $uploadedFile->getError());
        self::assertSame('example.txt', $uploadedFile->getClientFilename());
        self::assertSame('text/plain', $uploadedFile->getClientMediaType());
        self::assertSame('payload', (string) $uploadedFile->getStream());
    }

    public function testUploadedFileFactoryInfersSizeFromStream(): void
    {
        $streamFactory = new StreamFactory();
        $factory = new UploadedFileFactory();

        $uploadedFile = $factory->createUploadedFile($streamFactory->createStream('hello'));

        self::assertSame(5, $uploadedFile->getSize());
    }

    public function testUploadedFileFactoryFailsWhenSizeCannotBeDetermined(): void
    {
        $factory = new UploadedFileFactory();
        $stream = $this->createStub(StreamInterface::class);
        $stream->method('getSize')->willReturn(null);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Upload file size must be an integer');

        $factory->createUploadedFile($stream);
    }

    public function testUriFactoryCreatesUri(): void
    {
        $factory = new UriFactory();

        $uri = $factory->createUri('https://user:pass@example.com:8443/path?foo=bar#frag');

        self::assertSame('https', $uri->getScheme());
        self::assertSame('user:pass@example.com:8443', $uri->getAuthority());
        self::assertSame('/path', $uri->getPath());
        self::assertSame('foo=bar', $uri->getQuery());
        self::assertSame('frag', $uri->getFragment());
    }

    private function createTempFile(string $contents): string
    {
        $filename = \tempnam(\sys_get_temp_dir(), 'psr17-');
        self::assertNotFalse($filename);
        \file_put_contents($filename, $contents);

        return $filename;
    }
}
