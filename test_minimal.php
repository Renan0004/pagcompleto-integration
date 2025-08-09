<?php

require_once __DIR__ . '/vendor/autoload.php';

use PagCompleto\PaymentGateway;
use Dotenv\Dotenv;

echo "🧪 TESTE MÍNIMO - SEM EXTERNAL_ORDER_ID 🧪\n";
echo "==========================================\n\n";

try {
    $dotenv = Dotenv::createImmutable(__DIR__);
    $dotenv->load();
    
    $token = $_ENV['PAGCOMPLETO_TOKEN'];
    $endpoint = $_ENV['PAGCOMPLETO_ENDPOINT'];
    
    echo "🔍 TESTE 1: Dados mínimos (sem external_order_id)\n";
    echo str_repeat("-", 50) . "\n";
    
    $minimalData = [
        'amount' => 10.00,
        'currency' => 'BRL',
        'customer_email' => 'minimal@test.com'
    ];
    
    echo "📤 PAYLOAD:\n";
    echo json_encode($minimalData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";
    
    $gateway = new PaymentGateway($token, $endpoint);
    
    try {
        $result = $gateway->sendTransaction($minimalData);
        echo "📥 RESPOSTA:\n";
        echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";
        
        if ($result['success']) {
            echo "✅ SUCESSO! Transação processada sem external_order_id!\n";
        } else {
            echo "ℹ️ Resposta: " . $result['message'] . "\n";
        }
        
    } catch (Exception $e) {
        echo "📋 ERRO/INFO: " . $e->getMessage() . "\n\n";
        
        // Se o erro for sobre campos obrigatórios, vamos ver quais são
        if (strpos($e->getMessage(), 'obrigatório') !== false) {
            echo "🎯 A API está nos dizendo quais campos são obrigatórios!\n";
            echo "   Isso é PERFEITO para entender a estrutura correta.\n";
        }
    }
    
    echo "\n" . str_repeat("=", 60) . "\n\n";
    
    echo "🔍 TESTE 2: Testando outros formatos de external_order_id\n";
    echo str_repeat("-", 50) . "\n";
    
    // Formatos adicionais baseados em padrões comuns de APIs
    $additionalFormats = [
        'Número simples 6 dígitos' => '123456',
        'Número simples 4 dígitos' => '1234', 
        'Formato YYYYMMDD' => date('Ymd'),
        'Formato YYYYMMDDHHII' => date('YmdHi'),
        'Apenas "1"' => '1',
        'Apenas "0"' => '0',
        'Hex simples' => 'A1B2C3',
        'Sem external_order_id' => null
    ];
    
    foreach ($additionalFormats as $formatName => $externalOrderId) {
        echo "🧪 Testando: $formatName\n";
        
        $testData = [
            'amount' => 5.00,
            'currency' => 'BRL',
            'customer_email' => 'test' . rand(100, 999) . '@exemplo.com'
        ];
        
        if ($externalOrderId !== null) {
            $testData['external_order_id'] = $externalOrderId;
            echo "   Valor: '$externalOrderId'\n";
        } else {
            echo "   (sem external_order_id)\n";
        }
        
        try {
            $result = $gateway->sendTransaction($testData);
            
            if ($result['success']) {
                echo "   ✅ SUCESSO! Formato '$formatName' FUNCIONOU!\n";
                echo "   🎯 ID da transação: " . $result['transaction_id'] . "\n";
                break;
            } else {
                echo "   ❌ Rejeitado: " . $result['message'] . "\n";
            }
            
        } catch (Exception $e) {
            echo "   📋 Info: " . $e->getMessage() . "\n";
        }
        
        echo "\n";
        sleep(1); // Pausa entre testes
    }
    
    echo "\n🏁 TESTE FINALIZADO!\n";
    echo "📄 Verifique os logs: tail -20 logs/pagcompleto.log\n";
    
} catch (Exception $e) {
    echo "❌ ERRO GERAL: " . $e->getMessage() . "\n";
}
?>