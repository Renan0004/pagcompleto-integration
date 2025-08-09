<?php

namespace PagCompleto;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Exception\ConnectException;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Exception;

/**
 * Classe responsável pela integração com o gateway de pagamento PAGCOMPLETO
 */
class PaymentGateway
{
    private Client $httpClient;
    private Logger $logger;
    private string $accessToken;
    private string $baseUrl;

    public function __construct(string $accessToken, string $baseUrl)
    {
        $this->accessToken = $accessToken;
        $this->baseUrl = $baseUrl;
        $this->httpClient = new Client([
            'timeout' => 30,
            'connect_timeout' => 10,
        ]);
        
        // Configurar logger
        $this->logger = new Logger('pagcompleto');
        $this->logger->pushHandler(new StreamHandler(__DIR__ . '/../logs/pagcompleto.log', Logger::INFO));
    }

    /**
     * Envia uma transação para o gateway de pagamento
     * 
     * @param array $orderData Dados do pedido
     * @return array Resposta processada
     * @throws Exception
     */
    public function sendTransaction(array $orderData): array
    {
        try {
            // Validar dados obrigatórios
            $this->validateOrderData($orderData);
            
            // Preparar a URL com o token de acesso
            $url = $this->baseUrl . '?accessToken=' . $this->accessToken;
            
            // Log da requisição
            $this->logger->info('Enviando transação para PAGCOMPLETO', [
                'url' => $url,
                'payload' => $orderData
            ]);

            // Fazer a requisição POST
            $response = $this->httpClient->post($url, [
                'json' => $orderData,
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ]
            ]);

            $responseData = json_decode($response->getBody()->getContents(), true);
            
            // Log da resposta
            $this->logger->info('Resposta recebida do PAGCOMPLETO', [
                'status_code' => $response->getStatusCode(),
                'response' => $responseData
            ]);

            return $this->handleResponse($responseData, $response->getStatusCode());

        } catch (ConnectException $e) {
            $errorMsg = 'Erro de conexão com o gateway de pagamento: ' . $e->getMessage();
            $this->logger->error($errorMsg);
            throw new Exception($errorMsg);
            
        } catch (RequestException $e) {
            $statusCode = $e->getResponse() ? $e->getResponse()->getStatusCode() : 0;
            $responseBody = $e->getResponse() ? $e->getResponse()->getBody()->getContents() : '';
            
            $this->logger->error('Erro na requisição HTTP', [
                'status_code' => $statusCode,
                'error' => $e->getMessage(),
                'response' => $responseBody
            ]);

            if ($statusCode === 401) {
                throw new Exception('Token de acesso inválido ou expirado');
            } elseif ($statusCode === 400) {
                throw new Exception('Dados da transação inválidos: ' . $responseBody);
            } else {
                throw new Exception('Erro no processamento da transação: ' . $e->getMessage());
            }
            
        } catch (Exception $e) {
            $this->logger->error('Erro inesperado', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Processa e organiza a resposta do gateway
     * 
     * @param array $response Resposta da API
     * @param int $statusCode Código de status HTTP
     * @return array Resposta processada
     */
    public function handleResponse(array $response, int $statusCode): array
    {
        return [
            'success' => $statusCode >= 200 && $statusCode < 300,
            'status_code' => $statusCode,
            'message' => $response['message'] ?? 'Transação processada',
            'transaction_id' => $response['transaction_id'] ?? null,
            'status' => $response['status'] ?? 'unknown',
            'data' => $response,
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }

    /**
     * Valida os dados obrigatórios da transação
     * 
     * @param array $orderData
     * @throws Exception
     */
    private function validateOrderData(array $orderData): void
    {
        $requiredFields = ['amount', 'currency', 'customer_email'];
        
        foreach ($requiredFields as $field) {
            if (!isset($orderData[$field]) || empty($orderData[$field])) {
                throw new Exception("Campo obrigatório ausente: {$field}");
            }
        }

        // Validar formato do email
        if (!filter_var($orderData['customer_email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Email do cliente inválido');
        }

        // Validar valor
        if (!is_numeric($orderData['amount']) || $orderData['amount'] <= 0) {
            throw new Exception('Valor da transação deve ser um número positivo');
        }
    }

    /**
     * Obter logs das transações
     * 
     * @return string Conteúdo do arquivo de log
     */
    public function getLogs(): string
    {
        $logFile = __DIR__ . '/../logs/pagcompleto.log';
        if (file_exists($logFile)) {
            return file_get_contents($logFile);
        }
        return 'Arquivo de log não encontrado';
    }
}