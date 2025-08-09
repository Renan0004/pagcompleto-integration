<?php

require_once __DIR__ . '/../vendor/autoload.php';

use PagCompleto\PaymentGateway;
use Dotenv\Dotenv;

try {
    // Carrega as variáveis de ambiente do arquivo .env
    $dotenv = Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->load();

    // Obtém as configurações da API do arquivo .env
    $token = $_ENV['PAGCOMPLETO_TOKEN'];
    $endpoint = $_ENV['PAGCOMPLETO_ENDPOINT'];

    // Cria uma instância do gateway de pagamento
    $gateway = new PaymentGateway($token, $endpoint);

    // Dados de exemplo para teste da integração
    $orderData = [
        'amount' => 100.50, // Valor da transação
        'currency' => 'BRL', // Moeda (obrigatório)
        'customer_email' => 'cliente@exemplo.com.br', // Email do cliente (obrigatório)
        'customer_name' => 'João Silva', // Nome do cliente
        'order_id' => 'ORD-' . uniqid(), // ID único do pedido
        'external_order_id' => (int)(time() + rand(1000, 9999)), // ID numérico (obrigatório pela API)
        'description' => 'Pagamento de teste - Produto XYZ', // Descrição do pagamento
        'payment_method' => 'credit_card', // Forma de pagamento
        'installments' => 1 // Número de parcelas
    ];

    echo "=== PAGCOMPLETO - Teste de Integração ===\n\n";
    echo "Enviando transação:\n";
    echo json_encode($orderData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";

    // Envia a transação para a API PAGCOMPLETO
    $result = $gateway->sendTransaction($orderData);

    echo "=== RESULTADO DA TRANSAÇÃO ===\n";
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";

    // Verifica se a transação foi processada com sucesso
    if ($result['success']) {
        echo "✅ Transação processada com sucesso!\n";
        echo "ID da Transação: " . ($result['transaction_id'] ?? 'N/A') . "\n";
        echo "Status: " . ($result['status'] ?? 'N/A') . "\n";
    } else {
        echo "❌ Erro no processamento da transação\n";
        echo "Mensagem: " . $result['message'] . "\n";
    }

} catch (Exception $e) {
    echo "❌ ERRO: " . $e->getMessage() . "\n\n";
    
    // Exibe os logs mais recentes em caso de erro para facilitar debug
    if (isset($gateway)) {
        echo "=== LOGS ===\n";
        $logs = $gateway->getLogs();
        $logLines = explode("\n", $logs);
        $recentLogs = array_slice($logLines, -10); // Últimas 10 linhas do log
        echo implode("\n", $recentLogs) . "\n";
    }
}

echo "\n=== FIM DO TESTE ===\n";