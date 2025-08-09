<?php

require_once __DIR__ . '/vendor/autoload.php';

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Dotenv\Dotenv;

echo "🔍 DEBUG COMPLETO DA API PAGCOMPLETO 🔍\n";
echo "======================================\n\n";

try {
    // Carregar configurações
    $dotenv = Dotenv::createImmutable(__DIR__);
    $dotenv->load();
    
    $token = $_ENV['PAGCOMPLETO_TOKEN'];
    $baseUrl = $_ENV['PAGCOMPLETO_ENDPOINT'];
    $url = $baseUrl . '?accessToken=' . $token;
    
    // Dados para teste
    $testData = [
        'amount' => 99.99,
        'currency' => 'BRL',
        'customer_email' => 'debug@teste.com.br',
        'customer_name' => 'Debug User',
        'order_id' => 'DEBUG-' . date('YmdHis'),
        'external_order_id' => 'EXT' . time() . rand(100, 999),
        'description' => 'Teste de debug completo',
        'payment_method' => 'credit_card',
        'installments' => 1,
        // Campos adicionais que podem ser necessários
        'customer_document' => '12345678901',
        'customer_phone' => '+5511999999999',
        'product_name' => 'Produto de Teste',
        'return_url' => 'https://exemplo.com/retorno',
        'notification_url' => 'https://exemplo.com/webhook'
    ];
    
    echo "🌐 URL DA REQUISIÇÃO:\n";
    echo "$url\n\n";
    
    echo "📤 PAYLOAD COMPLETO:\n";
    echo json_encode($testData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";
    
    echo "🔧 CURL EQUIVALENTE:\n";
    echo "curl -X POST \\\n";
    echo "  '$url' \\\n";
    echo "  -H 'Content-Type: application/json' \\\n";
    echo "  -H 'Accept: application/json' \\\n";
    echo "  -d '" . json_encode($testData, JSON_UNESCAPED_UNICODE) . "'\n\n";
    
    echo "📡 ENVIANDO REQUISIÇÃO...\n";
    echo str_repeat("-", 50) . "\n";
    
    $client = new Client([
        'timeout' => 30,
        'connect_timeout' => 10,
        'debug' => false // Desabilitado para não poluir a saída
    ]);
    
    $startTime = microtime(true);
    
    try {
        $response = $client->post($url, [
            'json' => $testData,
            'headers' => [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'User-Agent' => 'PAGCOMPLETO-PHP-Integration/1.0'
            ]
        ]);
        
        $endTime = microtime(true);
        $responseTime = round(($endTime - $startTime) * 1000, 2);
        
        echo "✅ RESPOSTA RECEBIDA!\n\n";
        
        echo "📊 DETALHES DA RESPOSTA:\n";
        echo "Status Code: " . $response->getStatusCode() . "\n";
        echo "Reason Phrase: " . $response->getReasonPhrase() . "\n";
        echo "Tempo de resposta: {$responseTime}ms\n";
        echo "Tamanho: " . strlen($response->getBody()) . " bytes\n\n";
        
        echo "📋 HEADERS DE RESPOSTA:\n";
        foreach ($response->getHeaders() as $name => $values) {
            echo "$name: " . implode(', ', $values) . "\n";
        }
        echo "\n";
        
        $responseBody = $response->getBody()->getContents();
        echo "📥 CORPO DA RESPOSTA:\n";
        
        // Tentar decodificar JSON
        $jsonData = json_decode($responseBody, true);
        if ($jsonData) {
            echo json_encode($jsonData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
            
            // Analisar a resposta
            echo "\n🔍 ANÁLISE DA RESPOSTA:\n";
            if (isset($jsonData['Error']) && $jsonData['Error']) {
                echo "❌ Erro detectado: " . ($jsonData['Message'] ?? 'Mensagem não especificada') . "\n";
            } elseif (isset($jsonData['success']) && $jsonData['success']) {
                echo "✅ Transação bem-sucedida!\n";
            } else {
                echo "⚠️ Resposta sem padrão conhecido\n";
            }
        } else {
            echo "Resposta não-JSON:\n$responseBody\n";
        }
        
    } catch (RequestException $e) {
        $endTime = microtime(true);
        $responseTime = round(($endTime - $startTime) * 1000, 2);
        
        echo "❌ ERRO NA REQUISIÇÃO!\n\n";
        echo "Tempo até erro: {$responseTime}ms\n";
        echo "Tipo do erro: " . get_class($e) . "\n";
        echo "Mensagem: " . $e->getMessage() . "\n\n";
        
        if ($e->hasResponse()) {
            $response = $e->getResponse();
            echo "📊 DETALHES DO ERRO:\n";
            echo "Status Code: " . $response->getStatusCode() . "\n";
            echo "Reason Phrase: " . $response->getReasonPhrase() . "\n\n";
            
            echo "📋 HEADERS DE ERRO:\n";
            foreach ($response->getHeaders() as $name => $values) {
                echo "$name: " . implode(', ', $values) . "\n";
            }
            echo "\n";
            
            $errorBody = $response->getBody()->getContents();
            echo "📥 CORPO DO ERRO:\n";
            
            $errorJson = json_decode($errorBody, true);
            if ($errorJson) {
                echo json_encode($errorJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
            } else {
                echo "$errorBody\n";
            }
        }
    }
    
    echo "\n" . str_repeat("=", 60) . "\n";
    echo "🎯 DICAS PARA PRÓXIMOS TESTES:\n\n";
    echo "1. Se receber erro de formato, tente external_order_id diferentes:\n";
    echo "   - Apenas números: '123456789'\n";
    echo "   - UUID: '12345678-1234-1234-1234-123456789012'\n";
    echo "   - String curta: 'ORD123'\n\n";
    echo "2. Execute: php test_api.php (testa vários formatos automaticamente)\n\n";
    echo "3. Para logs detalhados: tail -f logs/pagcompleto.log\n\n";
    
} catch (Exception $e) {
    echo "💥 ERRO GERAL: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}

echo "🏁 DEBUG FINALIZADO!\n";