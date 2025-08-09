<?php

namespace PagCompleto\Tests;

use PHPUnit\Framework\TestCase;
use PagCompleto\PaymentGateway;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Request;
use Exception;

class PaymentGatewayTest extends TestCase
{
    private string $validToken;
    private string $endpoint;
    private array $validOrderData;

    protected function setUp(): void
    {
        $this->validToken = 'eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJ1c2VySWQiOjI2ODQsInN0b3JlSWQiOjE5NzksImlhdCI6MTc1Mzk2MjIwOCwiZXhwIjoxNzU2Njg0Nzk5fQ.WlLjEihOHihKoznQkQLvVGIvYjJ4WmpoikSZmuTZ7oU';
        $this->endpoint = 'https://apiinterna.ecompleto.com.br/exams/processTransaction';
        
        $this->validOrderData = [
            'amount' => 100.50,
            'currency' => 'BRL',
            'customer_email' => 'test@exemplo.com',
            'customer_name' => 'João Teste',
            'order_id' => 'TEST-001'
        ];
    }

    /**
     * Teste 1: Transação bem-sucedida
     */
    public function testSuccessfulTransaction(): void
    {
        // Mock da resposta de sucesso
        $mockResponse = new Response(200, [], json_encode([
            'success' => true,
            'message' => 'Transação aprovada',
            'transaction_id' => 'TXN-123456789',
            'status' => 'approved',
            'amount' => 100.50
        ]));

        $gateway = $this->createGatewayWithMockResponse([$mockResponse]);
        $result = $gateway->sendTransaction($this->validOrderData);

        $this->assertTrue($result['success']);
        $this->assertEquals(200, $result['status_code']);
        $this->assertEquals('Transação aprovada', $result['message']);
        $this->assertEquals('TXN-123456789', $result['transaction_id']);
        $this->assertEquals('approved', $result['status']);
        $this->assertArrayHasKey('timestamp', $result);
    }

    /**
     * Teste 2: Token inválido (erro 401)
     */
    public function testInvalidToken(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Token de acesso inválido ou expirado');

        // Mock da resposta de erro 401
        $mockResponse = new Response(401, [], json_encode([
            'error' => 'Unauthorized',
            'message' => 'Invalid token'
        ]));

        $exception = new RequestException(
            'Unauthorized',
            new Request('POST', $this->endpoint),
            $mockResponse
        );

        $gateway = $this->createGatewayWithMockException($exception);
        $gateway->sendTransaction($this->validOrderData);
    }

    /**
     * Teste 3: Payload inválido (erro 400)
     */
    public function testInvalidPayload(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Dados da transação inválidos');

        // Mock da resposta de erro 400
        $mockResponse = new Response(400, [], json_encode([
            'error' => 'Bad Request',
            'message' => 'Missing required field: amount'
        ]));

        $exception = new RequestException(
            'Bad Request',
            new Request('POST', $this->endpoint),
            $mockResponse
        );

        $gateway = $this->createGatewayWithMockException($exception);
        
        // Enviar dados inválidos (sem amount)
        $invalidData = $this->validOrderData;
        unset($invalidData['amount']);
        
        $gateway->sendTransaction($invalidData);
    }

    /**
     * Teste 4: Falha de conexão/timeout
     */
    public function testConnectionFailure(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Erro de conexão com o gateway de pagamento');

        // Mock de exceção de conexão
        $exception = new ConnectException(
            'Connection timeout',
            new Request('POST', $this->endpoint)
        );

        $gateway = $this->createGatewayWithMockException($exception);
        $gateway->sendTransaction($this->validOrderData);
    }

    /**
     * Teste adicional: Validação de dados obrigatórios
     */
    public function testMissingRequiredFields(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Campo obrigatório ausente: amount');

        $gateway = new PaymentGateway($this->validToken, $this->endpoint);
        
        // Dados sem campo obrigatório
        $invalidData = [
            'currency' => 'BRL',
            'customer_email' => 'test@exemplo.com'
        ];
        
        $gateway->sendTransaction($invalidData);
    }

    /**
     * Teste adicional: Email inválido
     */
    public function testInvalidEmail(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Email do cliente inválido');

        $gateway = new PaymentGateway($this->validToken, $this->endpoint);
        
        $invalidData = $this->validOrderData;
        $invalidData['customer_email'] = 'email-invalido';
        
        $gateway->sendTransaction($invalidData);
    }

    /**
     * Teste adicional: Valor negativo
     */
    public function testNegativeAmount(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Valor da transação deve ser um número positivo');

        $gateway = new PaymentGateway($this->validToken, $this->endpoint);
        
        $invalidData = $this->validOrderData;
        $invalidData['amount'] = -10.50;
        
        $gateway->sendTransaction($invalidData);
    }

    /**
     * Teste do método handleResponse
     */
    public function testHandleResponse(): void
    {
        $gateway = new PaymentGateway($this->validToken, $this->endpoint);
        
        $responseData = [
            'message' => 'Sucesso',
            'transaction_id' => 'TXN-123',
            'status' => 'approved'
        ];
        
        $result = $gateway->handleResponse($responseData, 200);
        
        $this->assertTrue($result['success']);
        $this->assertEquals(200, $result['status_code']);
        $this->assertEquals('Sucesso', $result['message']);
        $this->assertEquals('TXN-123', $result['transaction_id']);
        $this->assertEquals('approved', $result['status']);
        $this->assertArrayHasKey('timestamp', $result);
    }

    /**
     * Teste de resposta de erro (status code >= 400)
     */
    public function testHandleErrorResponse(): void
    {
        $gateway = new PaymentGateway($this->validToken, $this->endpoint);
        
        $responseData = [
            'error' => 'Invalid data',
            'message' => 'Dados inválidos'
        ];
        
        $result = $gateway->handleResponse($responseData, 400);
        
        $this->assertFalse($result['success']);
        $this->assertEquals(400, $result['status_code']);
        $this->assertEquals('Dados inválidos', $result['message']);
    }

    /**
     * Método auxiliar para criar gateway com mock de resposta
     */
    private function createGatewayWithMockResponse(array $responses): PaymentGateway
    {
        $mock = new MockHandler($responses);
        $handlerStack = HandlerStack::create($mock);
        $client = new Client(['handler' => $handlerStack]);
        
        $gateway = new PaymentGateway($this->validToken, $this->endpoint);
        
        // Usar reflexão para injetar o cliente mockado
        $reflection = new \ReflectionClass($gateway);
        $property = $reflection->getProperty('httpClient');
        $property->setAccessible(true);
        $property->setValue($gateway, $client);
        
        return $gateway;
    }

    /**
     * Método auxiliar para criar gateway com mock de exceção
     */
    private function createGatewayWithMockException(\Throwable $exception): PaymentGateway
    {
        $mock = new MockHandler([$exception]);
        $handlerStack = HandlerStack::create($mock);
        $client = new Client(['handler' => $handlerStack]);
        
        $gateway = new PaymentGateway($this->validToken, $this->endpoint);
        
        // Usar reflexão para injetar o cliente mockado
        $reflection = new \ReflectionClass($gateway);
        $property = $reflection->getProperty('httpClient');
        $property->setAccessible(true);
        $property->setValue($gateway, $client);
        
        return $gateway;
    }
}