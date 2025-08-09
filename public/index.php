<?php

require_once __DIR__ . '/../vendor/autoload.php';

use PagCompleto\PaymentGateway;
use Dotenv\Dotenv;

try {
    // Carregar variáveis de ambiente
    $dotenv = Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->load();

    // Obter configurações
    $token = $_ENV['PAGCOMPLETO_TOKEN'];
    $endpoint = $_ENV['PAGCOMPLETO_ENDPOINT'];

    // Instanciar o gateway
    $gateway = new PaymentGateway($token, $endpoint);

    // Dados de exemplo para teste
    $orderData = [
        'amount' => 100.50,
        'currency' => 'BRL',
        'customer_email' => 'cliente@exemplo.com.br',
        'customer_name' => 'João Silva',
        'order_id' => 'ORD-' . uniqid(),
        'external_order_id' => time() . rand(1000, 9999), // Campo obrigatório da API (formato numérico)
        'description' => 'Pagamento de teste - Produto XYZ',
        'payment_method' => 'credit_card',
        'installments' => 1
    ];

    echo "=== PAGCOMPLETO - Teste de Integração ===\n\n";
    echo "Enviando transação:\n";
    echo json_encode($orderData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";

    // Enviar transação
    $result = $gateway->sendTransaction($orderData);

    echo "=== RESULTADO DA TRANSAÇÃO ===\n";
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";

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
    
    // Mostrar logs em caso de erro
    if (isset($gateway)) {
        echo "=== LOGS ===\n";
        $logs = $gateway->getLogs();
        $logLines = explode("\n", $logs);
        $recentLogs = array_slice($logLines, -10); // Últimas 10 linhas
        echo implode("\n", $recentLogs) . "\n";
    }
}

echo "\n=== FIM DO TESTE ===\n";