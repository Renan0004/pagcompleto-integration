<?php

require_once __DIR__ . '/vendor/autoload.php';

use PagCompleto\PaymentGateway;
use Dotenv\Dotenv;

echo "🧪 TESTE COMPLETO DA API PAGCOMPLETO 🧪\n";
echo "=====================================\n\n";

try {
    // Carregar configurações
    $dotenv = Dotenv::createImmutable(__DIR__);
    $dotenv->load();
    
    $token = $_ENV['PAGCOMPLETO_TOKEN'];
    $endpoint = $_ENV['PAGCOMPLETO_ENDPOINT'];
    
    // Diferentes formatos para testar
    $testFormats = [
        'Numérico simples' => '123456',
        'Numérico longo' => '1234567890',
        'String simples' => 'ORDER123',
        'UUID formato' => '12345678-1234-1234-1234-123456789012',
        'Timestamp' => (string)time(),
        'Formato código' => 'EXT' . time(),
        'Alfanumérico' => 'ABC123DEF456',
        'Apenas letras' => 'ABCDEFGH',
    ];
    
    $gateway = new PaymentGateway($token, $endpoint);
    
    foreach ($testFormats as $formatName => $externalOrderId) {
        echo "🔍 TESTANDO: $formatName\n";
        echo "Valor: '$externalOrderId'\n";
        echo str_repeat("-", 50) . "\n";
        
        $orderData = [
            'amount' => 50.75,
            'currency' => 'BRL',
            'customer_email' => 'teste@exemplo.com.br',
            'customer_name' => 'Teste Usuario',
            'order_id' => 'TEST-' . uniqid(),
            'external_order_id' => $externalOrderId,
            'description' => 'Teste de formato - ' . $formatName,
            'payment_method' => 'credit_card',
            'installments' => 1
        ];
        
        echo "📤 PAYLOAD ENVIADO:\n";
        echo json_encode($orderData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";
        
        try {
            $result = $gateway->sendTransaction($orderData);
            
            echo "📥 RESPOSTA RECEBIDA:\n";
            echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";
            
            if ($result['success']) {
                echo "✅ SUCESSO! Formato '$formatName' FUNCIONOU!\n";
                echo "🎯 TRANSACTION ID: " . $result['transaction_id'] . "\n";
                echo "📊 STATUS: " . $result['status'] . "\n";
                echo "\n🎉 FORMATO CORRETO ENCONTRADO! 🎉\n\n";
                break; // Para quando encontrar o formato correto
            } else {
                echo "❌ Formato '$formatName' rejeitado\n";
                echo "💬 Mensagem: " . $result['message'] . "\n";
            }
            
        } catch (Exception $e) {
            echo "🚫 ERRO: " . $e->getMessage() . "\n";
        }
        
        echo "\n" . str_repeat("=", 70) . "\n\n";
        
        // Pequena pausa entre testes
        sleep(1);
    }
    
    echo "📋 RESUMO DOS TESTES:\n";
    echo "- Testamos " . count($testFormats) . " formatos diferentes\n";
    echo "- Todos os logs foram salvos em logs/pagcompleto.log\n";
    echo "- Use 'tail -f logs/pagcompleto.log' para acompanhar em tempo real\n\n";
    
} catch (Exception $e) {
    echo "❌ ERRO GERAL: " . $e->getMessage() . "\n";
}

echo "🏁 TESTE FINALIZADO!\n";
echo "📄 Para ver logs detalhados: cat logs/pagcompleto.log\n";