<?php

declare(strict_types=1);

namespace Phptg\TransportPsr;

use Http\Message\MultipartStream\MultipartStreamBuilder;
use Phptg\BotApi\Transport\ApiResponse;
use Phptg\BotApi\Transport\DownloadFileException;
use Phptg\BotApi\Transport\TransportInterface;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use RuntimeException;

use function is_resource;

/**
 * @api
 */
final readonly class PsrTransport implements TransportInterface
{
    /**
     * @param ClientInterface $client PSR-18 HTTP client for regular requests.
     * @param ClientInterface|null $longPollingClient PSR-18 HTTP client for long polling requests, that is
     * `getUpdates()` with a `timeout`. The server may hold such a request for up to the timeout, so this client,
     * when configured, must not have a request timeout shorter than it. `null` means `$client` is used.
     */
    public function __construct(
        private ClientInterface $client,
        private RequestFactoryInterface $requestFactory,
        private StreamFactoryInterface $streamFactory,
        private ?ClientInterface $longPollingClient = null,
    ) {}

    public function get(string $url): ApiResponse
    {
        return $this->send(
            $this->client,
            $this->requestFactory->createRequest('GET', $url),
        );
    }

    public function longPoll(string $url, int $timeout): ApiResponse
    {
        return $this->send(
            $this->longPollingClient ?? $this->client,
            $this->requestFactory->createRequest('GET', $url),
        );
    }

    public function post(string $url, string $body, array $headers): ApiResponse
    {
        $request = $this->requestFactory->createRequest('POST', $url);

        $stream = $this->streamFactory->createStream($body);
        $request = $request->withBody($stream);

        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        return $this->send($this->client, $request);
    }

    public function postWithFiles(string $url, array $data, array $files): ApiResponse
    {
        $streamBuilder = new MultipartStreamBuilder($this->streamFactory);
        foreach ($data as $key => $value) {
            $streamBuilder->addResource($key, $value);
        }
        foreach ($files as $key => $file) {
            $filename = $file->filename();
            $streamBuilder->addResource(
                $key,
                $this->prepareResource($file->pathOrResource),
                $filename === null ? [] : ['filename' => $filename],
            );
        }
        $body = $streamBuilder->build();
        $contentType = 'multipart/form-data; boundary=' . $streamBuilder->getBoundary() . '; charset=utf-8';

        $request = $this->requestFactory
            ->createRequest('POST', $url)
            ->withHeader('Content-Length', (string) $body->getSize())
            ->withHeader('Content-Type', $contentType)
            ->withBody($body);

        return $this->send($this->client, $request);
    }

    public function downloadFile(string $url): mixed
    {
        $request = $this->requestFactory->createRequest('GET', $url);

        try {
            $response = $this->client->sendRequest($request);
        } catch (ClientExceptionInterface $exception) {
            throw new DownloadFileException($exception->getMessage(), previous: $exception);
        }

        $body = $response->getBody();
        if ($body->isSeekable()) {
            $body->rewind();
        }

        $resource = $body->detach();
        if ($resource !== null) {
            return $resource;
        }

        /**
         * @var resource $stream `php://temp` always opens successfully.
         */
        $stream = fopen('php://temp', 'r+b');

        set_error_handler(
            static function (int $errorNumber, string $errorString): bool {
                throw new DownloadFileException($errorString);
            },
        );
        try {
            fwrite($stream, (string) $body);
        } finally {
            restore_error_handler();
        }

        rewind($stream);

        return $stream;
    }

    private function send(ClientInterface $client, RequestInterface $request): ApiResponse
    {
        $response = $client->sendRequest($request);

        $body = $response->getBody();
        if ($body->isSeekable()) {
            $body->rewind();
        }

        return new ApiResponse(
            $response->getStatusCode(),
            $body->getContents(),
        );
    }

    /**
     * @param string|resource $value
     * @return resource
     */
    private function prepareResource(mixed $value): mixed
    {
        if (is_resource($value)) {
            return $value;
        }
        /** @var string $value */

        set_error_handler(
            static function (int $errorNumber, string $errorString): bool {
                throw new RuntimeException($errorString);
            },
        );
        try {
            /** @var resource $resource */
            $resource = fopen($value, 'rb');
        } finally {
            restore_error_handler();
        }

        return $resource;
    }
}
