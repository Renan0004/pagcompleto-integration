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
            // Valida se todos os campos obrigatórios estão presentes
            $this->validateOrderData($orderData);
            
            // Monta a URL completa com o token JWT como query parameter
            $url = $this->baseUrl . '?accessToken=' . $this->accessToken;
            
            // Log da requisição que será enviada
            $this->logger->info('Enviando transação para PAGCOMPLETO', [
                'url' => $url,
                'payload' => $orderData
            ]);

            // Faz a requisição POST para a API PAGCOMPLETO
            $response = $this->httpClient->post($url, [
                'json' => $orderData, // Dados serão enviados como JSON
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ]
            ]);

            // Decodifica a resposta JSON da API
            $responseData = json_decode($response->getBody()->getContents(), true);
            
            // Log da resposta recebida
            $this->logger->info('Resposta recebida do PAGCOMPLETO', [
                'status_code' => $response->getStatusCode(),
                'response' => $responseData
            ]);

            // Processa e retorna a resposta formatada
            return $this->handleResponse($responseData, $response->getStatusCode());

        } catch (ConnectException $e) {
            // Erro de conectividade (timeout, falha de rede, etc.)
            $errorMsg = 'Erro de conexão com o gateway de pagamento: ' . $e->getMessage();
            $this->logger->error($errorMsg);
            throw new Exception($errorMsg);
            
        } catch (RequestException $e) {
            // Erro na requisição HTTP (4xx, 5xx)
            $statusCode = $e->getResponse() ? $e->getResponse()->getStatusCode() : 0;
            $responseBody = $e->getResponse() ? $e->getResponse()->getBody()->getContents() : '';
            
            $this->logger->error('Erro na requisição HTTP', [
                'status_code' => $statusCode,
                'error' => $e->getMessage(),
                'response' => $responseBody
            ]);

            // Trata diferentes tipos de erro baseado no status code
            if ($statusCode === 401) {
                throw new Exception('Token de acesso inválido ou expirado');
            } elseif ($statusCode === 400) {
                throw new Exception('Dados da transação inválidos: ' . $responseBody);
            } else {
                throw new Exception('Erro no processamento da transação: ' . $e->getMessage());
            }
            
        } catch (Exception $e) {
            // Qualquer outro erro não tratado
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
        // Lista dos campos obrigatórios para a API
        $requiredFields = ['amount', 'currency', 'customer_email'];
        
        // Verifica se todos os campos obrigatórios estão presentes
        foreach ($requiredFields as $field) {
            if (!isset($orderData[$field]) || empty($orderData[$field])) {
                throw new Exception("Campo obrigatório ausente: {$field}");
            }
        }

        // Valida se o email está no formato correto
        if (!filter_var($orderData['customer_email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Email do cliente inválido');
        }

        // Valida se o valor é numérico e positivo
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