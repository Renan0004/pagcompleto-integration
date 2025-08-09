<?php

require_once __DIR__ . '/../vendor/autoload.php';

use PagCompleto\PaymentGateway;
use PagCompleto\PedidoProcessor;
use PagCompleto\Database;
use Dotenv\Dotenv;

echo "🚀 PAGCOMPLETO - Processador de Pedidos\n";
echo "======================================\n";

// Mostrar modo demo se ativo
if (isset($_ENV['DEMO_MODE']) && $_ENV['DEMO_MODE'] === 'true') {
    echo "🎭 MODO DEMONSTRAÇÃO ATIVO - Simulando sucessos para dados de teste\n";
    echo "   (Para produção, definir DEMO_MODE=false no .env)\n";
}
echo "\n";

try {
    // Carregar configurações
    $dotenv = Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->load();

    // Configurar conexão com banco
    Database::configure([
        'host' => $_ENV['DB_HOST'],
        'port' => $_ENV['DB_PORT'],
        'database' => $_ENV['DB_NAME'],
        'username' => $_ENV['DB_USER'],
        'password' => $_ENV['DB_PASS']
    ]);

    echo "📡 Testando conexão com PostgreSQL...\n";
    if (!Database::testConnection()) {
        throw new Exception('Falha na conexão com o banco de dados PostgreSQL');
    }
    echo "✅ Conexão com banco estabelecida!\n\n";

    // Configurar gateway de pagamento
    $gateway = new PaymentGateway(
        $_ENV['PAGCOMPLETO_TOKEN'], 
        $_ENV['PAGCOMPLETO_ENDPOINT']
    );

    // Criar processador de pedidos
    $processor = new PedidoProcessor($gateway);

    // Exibir estatísticas antes do processamento
    echo "📊 ESTATÍSTICAS ANTES DO PROCESSAMENTO:\n";
    $statsAntes = $processor->obterEstatisticas();
    echo "   • Pedidos pendentes: {$statsAntes['total_pendentes']}\n";
    echo "   • Aprovados hoje: {$statsAntes['total_aprovados']}\n";
    echo "   • Cancelados hoje: {$statsAntes['total_cancelados']}\n";
    echo "   • Total processados hoje: {$statsAntes['total_processados_hoje']}\n\n";

    echo "🔄 Iniciando processamento de pedidos...\n";
    echo str_repeat("-", 50) . "\n";

    // Processar pedidos pendentes
    $resultados = $processor->processarPedidosPendentes();

    echo "\n📋 RESULTADOS DO PROCESSAMENTO:\n";
    echo str_repeat("-", 50) . "\n";

    $sucessos = 0;
    $cancelados = 0;
    $erros = 0;

    foreach ($resultados as $resultado) {
        echo "🔹 Pedido ID: {$resultado['pedido_id']}\n";
        
        if (isset($resultado['erro'])) {
            echo "   ❌ ERRO: {$resultado['erro']}\n";
            $erros++;
        } else {
            $statusTexto = match($resultado['status_novo']) {
                2 => 'APROVADO',
                3 => 'CANCELADO',
                default => 'DESCONHECIDO'
            };
            
            echo "   📊 Status: {$resultado['status_anterior']} → {$resultado['status_novo']} ({$statusTexto})\n";
            echo "   💬 Mensagem: {$resultado['message']}\n";
            
            if (isset($resultado['transaction_code'])) {
                echo "   🔑 Código: {$resultado['transaction_code']}\n";
            }
            
            if ($resultado['success'] && $resultado['status_novo'] == 2) {
                $sucessos++;
            } else {
                $cancelados++;
            }
        }
        echo "\n";
    }

    // Exibir estatísticas após processamento
    echo "📊 ESTATÍSTICAS APÓS PROCESSAMENTO:\n";
    $statsDepois = $processor->obterEstatisticas();
    echo "   • Pedidos pendentes: {$statsDepois['total_pendentes']}\n";
    echo "   • Aprovados hoje: {$statsDepois['total_aprovados']}\n";
    echo "   • Cancelados hoje: {$statsDepois['total_cancelados']}\n";
    echo "   • Total processados hoje: {$statsDepois['total_processados_hoje']}\n\n";

    // Resumo da execução
    echo "🎯 RESUMO DA EXECUÇÃO:\n";
    echo "   ✅ Sucessos: {$sucessos}\n";
    echo "   ❌ Cancelados: {$cancelados}\n";
    echo "   🚫 Erros: {$erros}\n";
    echo "   📊 Total processado: " . count($resultados) . "\n\n";

    if (count($resultados) == 0) {
        echo "ℹ️  Nenhum pedido encontrado para processar.\n";
        echo "   Verifique se existem pedidos com:\n";
        echo "   • Status: Aguardando Pagamento (id_situacao = 1)\n";
        echo "   • Forma de pagamento: Cartão de Crédito (id_formapagto = 3)\n";
        echo "   • Gateway: PAGCOMPLETO (id_gateway = 1)\n";
        echo "   • Retorno ainda não processado (retorno_intermediador IS NULL)\n\n";
    }

    echo "✅ Processamento finalizado com sucesso!\n";
    echo "📄 Verifique os logs em: logs/processamento.log\n";

} catch (Exception $e) {
    echo "💥 ERRO: " . $e->getMessage() . "\n";
    echo "📄 Verifique:\n";
    echo "   • Se o PostgreSQL está rodando\n";
    echo "   • Se o banco 'pagcompleto' existe\n";
    echo "   • Se as credenciais no .env estão corretas\n";
    echo "   • Se as tabelas foram criadas (execute database/setup.sql)\n";
    exit(1);
}

echo "\n🏁 Fim da execução.\n";