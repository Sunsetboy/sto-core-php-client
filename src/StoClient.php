<?php
declare(strict_types=1);

namespace StoCore;

use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use StoCore\Exception\ApiException;

class StoClient
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $apiSecret,
        private readonly ClientInterface $httpClient,
        private readonly RequestFactoryInterface $requestFactory,
        private readonly StreamFactoryInterface $streamFactory,
        private readonly string $baseUrl = 'https://core.100yuristov.com',
    ) {
    }

    /**
     * @throws ApiException
     * @throws \Psr\Http\Client\ClientExceptionInterface
     */
    public function createQuestion(CreateQuestionRequest $question): QuestionResponse
    {
        $body = json_encode($question->toArray());

        $request = $this->requestFactory
            ->createRequest('POST', rtrim($this->baseUrl, '/') . '/api/v1/questions')
            ->withHeader('Content-Type', 'application/json')
            ->withHeader('X-Api-Key', $this->apiKey)
            ->withHeader('X-Signature', $this->sign($body))
            ->withBody($this->streamFactory->createStream($body));

        $response = $this->httpClient->sendRequest($request);

        try {
            $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new ApiException('Invalid JSON response from API', $response->getStatusCode(), $e);
        }

        if ($response->getStatusCode() >= 400) {
            throw new ApiException($data['error'] ?? 'API error', $response->getStatusCode());
        }

        return QuestionResponse::fromArray($data);
    }

    /**
     * @throws ApiException
     * @throws \Psr\Http\Client\ClientExceptionInterface
     */
    public function updateQuestion(string $externalId, UpdateQuestionRequest $question): QuestionResponse
    {
        $body = json_encode($question->toArray());

        $request = $this->requestFactory
            ->createRequest('PUT', rtrim($this->baseUrl, '/') . '/api/v1/questions/' . rawurlencode($externalId))
            ->withHeader('Content-Type', 'application/json')
            ->withHeader('X-Api-Key', $this->apiKey)
            ->withHeader('X-Signature', $this->sign($body))
            ->withBody($this->streamFactory->createStream($body));

        $response = $this->httpClient->sendRequest($request);

        try {
            $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new ApiException('Invalid JSON response from API', $response->getStatusCode(), $e);
        }

        if ($response->getStatusCode() >= 400) {
            throw new ApiException($data['error'] ?? 'API error', $response->getStatusCode());
        }

        return QuestionResponse::fromArray($data);
    }

    private function sign(string $body): string
    {
        return hash_hmac('sha256', $body, $this->apiSecret);
    }
}
