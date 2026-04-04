<?php
declare(strict_types=1);

namespace StoCore\Tests;

use Http\Mock\Client as MockClient;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;
use StoCore\CreateQuestionRequest;
use StoCore\Exception\ApiException;
use StoCore\QuestionResponse;
use StoCore\StoClient;
use StoCore\UpdateQuestionRequest;

class StoClientTest extends TestCase
{
    private MockClient $httpClient;
    private StoClient $sdk;
    private Psr17Factory $factory;

    protected function setUp(): void
    {
        $this->factory    = new Psr17Factory();
        $this->httpClient = new MockClient();

        $this->sdk = new StoClient(
            apiKey:         'test-api-key',
            apiSecret:      'test-api-secret',
            httpClient:     $this->httpClient,
            requestFactory: $this->factory,
            streamFactory:  $this->factory,
        );
    }

    // --- Happy path ---

    public function test_createQuestion_returns_QuestionResponse_on_success(): void
    {
        $this->httpClient->addResponse(new Response(201, body: json_encode($this->questionData())));

        $response = $this->sdk->createQuestion($this->validRequest());

        $this->assertInstanceOf(QuestionResponse::class, $response);
        $this->assertSame(42, $response->id);
        $this->assertSame('123', $response->externalId);
        $this->assertSame('Как расторгнуть договор?', $response->text);
    }

    // --- Request inspection ---

    public function test_createQuestion_posts_to_correct_endpoint(): void
    {
        $this->queueSuccessResponse();
        $this->sdk->createQuestion($this->validRequest());

        $uri = (string) $this->httpClient->getLastRequest()->getUri();

        $this->assertStringEndsWith('/api/v1/questions', $uri);
    }

    public function test_createQuestion_sends_api_key_header(): void
    {
        $this->queueSuccessResponse();
        $this->sdk->createQuestion($this->validRequest());

        $this->assertSame('test-api-key', $this->httpClient->getLastRequest()->getHeaderLine('X-Api-Key'));
    }

    public function test_createQuestion_sends_signature_header(): void
    {
        $this->queueSuccessResponse();
        $this->sdk->createQuestion($this->validRequest());

        $this->assertNotEmpty($this->httpClient->getLastRequest()->getHeaderLine('X-Signature'));
    }

    public function test_createQuestion_signature_is_valid_hmac_of_body(): void
    {
        $this->queueSuccessResponse();
        $this->sdk->createQuestion($this->validRequest());

        $request = $this->httpClient->getLastRequest();
        $body = (string) $request->getBody();
        $expected = hash_hmac('sha256', $body, 'test-api-secret');

        $this->assertSame($expected, $request->getHeaderLine('X-Signature'));
    }

    public function test_createQuestion_sends_correct_content_type(): void
    {
        $this->queueSuccessResponse();
        $this->sdk->createQuestion($this->validRequest());

        $this->assertSame('application/json', $this->httpClient->getLastRequest()->getHeaderLine('Content-Type'));
    }

    public function test_createQuestion_sends_all_fields_in_body(): void
    {
        $this->queueSuccessResponse();
        $this->sdk->createQuestion(new CreateQuestionRequest(
            externalId: '99',
            text:       'Вопрос про договор',
            authorName: 'Иван',
            price:      2000,
            currency:   'RUB',
        ));

        $body = json_decode((string) $this->httpClient->getLastRequest()->getBody(), true);

        $this->assertSame('99', $body['external_id']);
        $this->assertSame('Вопрос про договор', $body['text']);
        $this->assertSame('Иван', $body['author_name']);
        $this->assertSame(2000, $body['price']);
        $this->assertSame('RUB', $body['currency']);
    }

    public function test_createQuestion_signature_changes_when_body_changes(): void
    {
        $this->queueSuccessResponse();
        $this->sdk->createQuestion(new CreateQuestionRequest('1', 'Первый вопрос'));
        $sig1 = $this->httpClient->getLastRequest()->getHeaderLine('X-Signature');

        $this->queueSuccessResponse();
        $this->sdk->createQuestion(new CreateQuestionRequest('2', 'Второй вопрос'));
        $sig2 = $this->httpClient->getLastRequest()->getHeaderLine('X-Signature');

        $this->assertNotSame($sig1, $sig2);
    }

    // --- API errors ---

    public function test_createQuestion_throws_ApiException_on_http_401(): void
    {
        $this->httpClient->addResponse(new Response(401, body: json_encode(['error' => 'unknown api key'])));

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('unknown api key');
        $this->sdk->createQuestion($this->validRequest());
    }

    public function test_createQuestion_throws_ApiException_on_http_500(): void
    {
        $this->httpClient->addResponse(new Response(500, body: '{}'));

        $this->expectException(ApiException::class);
        $this->sdk->createQuestion($this->validRequest());
    }

    public function test_createQuestion_throws_ApiException_on_invalid_json(): void
    {
        $this->httpClient->addResponse(new Response(201, body: 'not json'));

        $this->expectException(ApiException::class);
        $this->sdk->createQuestion($this->validRequest());
    }

    public function test_ApiException_exposes_http_status_code(): void
    {
        $this->httpClient->addResponse(new Response(409, body: json_encode(['error' => 'question already exists'])));

        try {
            $this->sdk->createQuestion($this->validRequest());
            $this->fail('Expected ApiException');
        } catch (ApiException $e) {
            $this->assertSame(409, $e->getHttpStatusCode());
        }
    }

    // --- updateQuestion ---

    public function test_updateQuestion_returns_QuestionResponse_on_success(): void
    {
        $this->httpClient->addResponse(new Response(200, body: json_encode($this->questionData())));

        $response = $this->sdk->updateQuestion('123', $this->validUpdateRequest());

        $this->assertInstanceOf(QuestionResponse::class, $response);
        $this->assertSame(42, $response->id);
    }

    public function test_updateQuestion_puts_to_correct_endpoint(): void
    {
        $this->httpClient->addResponse(new Response(200, body: json_encode($this->questionData())));
        $this->sdk->updateQuestion('123', $this->validUpdateRequest());

        $request = $this->httpClient->getLastRequest();
        $this->assertSame('PUT', $request->getMethod());
        $this->assertStringEndsWith('/api/v1/questions/123', (string) $request->getUri());
    }

    public function test_updateQuestion_encodes_external_id_in_url(): void
    {
        $this->httpClient->addResponse(new Response(200, body: json_encode($this->questionData())));
        $this->sdk->updateQuestion('id/with spaces', $this->validUpdateRequest());

        $uri = (string) $this->httpClient->getLastRequest()->getUri();
        $this->assertStringEndsWith('/api/v1/questions/id%2Fwith%20spaces', $uri);
    }

    public function test_updateQuestion_sends_api_key_header(): void
    {
        $this->httpClient->addResponse(new Response(200, body: json_encode($this->questionData())));
        $this->sdk->updateQuestion('123', $this->validUpdateRequest());

        $this->assertSame('test-api-key', $this->httpClient->getLastRequest()->getHeaderLine('X-Api-Key'));
    }

    public function test_updateQuestion_signature_is_valid_hmac_of_body(): void
    {
        $this->httpClient->addResponse(new Response(200, body: json_encode($this->questionData())));
        $this->sdk->updateQuestion('123', $this->validUpdateRequest());

        $request = $this->httpClient->getLastRequest();
        $body = (string) $request->getBody();
        $expected = hash_hmac('sha256', $body, 'test-api-secret');

        $this->assertSame($expected, $request->getHeaderLine('X-Signature'));
    }

    public function test_updateQuestion_sends_all_fields_in_body(): void
    {
        $this->httpClient->addResponse(new Response(200, body: json_encode($this->questionData())));
        $this->sdk->updateQuestion('123', new UpdateQuestionRequest(
            text:       'Обновлённый текст вопроса',
            authorName: 'Пётр',
            price:      5000,
            currency:   'RUB',
        ));

        $body = json_decode((string) $this->httpClient->getLastRequest()->getBody(), true);

        $this->assertSame('Обновлённый текст вопроса', $body['text']);
        $this->assertSame('Пётр', $body['author_name']);
        $this->assertSame(5000, $body['price']);
        $this->assertSame('RUB', $body['currency']);
        $this->assertArrayNotHasKey('external_id', $body);
    }

    public function test_updateQuestion_throws_ApiException_on_http_404(): void
    {
        $this->httpClient->addResponse(new Response(404, body: json_encode(['error' => 'question not found'])));

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('question not found');
        $this->sdk->updateQuestion('999', $this->validUpdateRequest());
    }

    public function test_updateQuestion_throws_ApiException_on_invalid_json(): void
    {
        $this->httpClient->addResponse(new Response(200, body: 'not json'));

        $this->expectException(ApiException::class);
        $this->sdk->updateQuestion('123', $this->validUpdateRequest());
    }

    // --- Helpers ---

    private function validRequest(): CreateQuestionRequest
    {
        return new CreateQuestionRequest(
            externalId: '123',
            text:       'Как расторгнуть договор?',
            authorName: 'Иван',
            price:      1000,
        );
    }

    private function questionData(): array
    {
        return [
            'id'          => 42,
            'site_id'     => 1,
            'external_id' => '123',
            'author_name' => 'Иван',
            'text'        => 'Как расторгнуть договор?',
            'price'       => 1000,
            'currency'    => 'RUB',
            'created_at'  => '2026-03-30T10:00:00Z',
        ];
    }

    private function queueSuccessResponse(): void
    {
        $this->httpClient->addResponse(new Response(201, body: json_encode($this->questionData())));
    }

    private function validUpdateRequest(): UpdateQuestionRequest
    {
        return new UpdateQuestionRequest(
            text:       'Как расторгнуть договор?',
            authorName: 'Иван',
            price:      1000,
        );
    }
}
