<?php

require_once __DIR__ . '/../vendor/autoload.php';

use PagCompleto\Database;
use Dotenv\Dotenv;

echo "🔍 TESTE DE CONEXÃO POSTGRESQL\n";
echo "==============================\n\n";

try {
    // Carregar configurações
    $dotenv = Dotenv::createImmutable(__DIR__ . '/..');
    $dotenv->load();

    // Configurações do banco
    $config = [
        'host' => $_ENV['DB_HOST'],
        'port' => $_ENV['DB_PORT'],
        'database' => $_ENV['DB_NAME'],
        'username' => $_ENV['DB_USER'],
        'password' => $_ENV['DB_PASS']
    ];

    echo "📋 Configurações:\n";
    echo "   Host: {$config['host']}\n";
    echo "   Porta: {$config['port']}\n";
    echo "   Database: {$config['database']}\n";
    echo "   Usuário: {$config['username']}\n";
    echo "   Senha: " . str_repeat('*', strlen($config['password'])) . "\n\n";

    // Configurar conexão
    Database::configure($config);

    echo "🔌 Testando conexão...\n";
    
    if (Database::testConnection()) {
        echo "✅ Conexão estabelecida com sucesso!\n\n";
        
        // Testar queries básicas
        echo "📊 Testando consultas básicas:\n";
        
        // Verificar tabelas
        $tabelas = Database::select("
            SELECT table_name 
            FROM information_schema.tables 
            WHERE table_schema = 'public' 
            ORDER BY table_name
        ");
        
        echo "   📁 Tabelas encontradas: " . count($tabelas) . "\n";
        foreach ($tabelas as $tabela) {
            echo "      • {$tabela['table_name']}\n";
        }
        
        echo "\n📈 Contagens por tabela:\n";
        
        // Contar registros principais
        $counts = [
            'pedidos' => 'SELECT COUNT(*) as total FROM pedidos',
            'clientes' => 'SELECT COUNT(*) as total FROM clientes',
            'pedidos_pagamentos' => 'SELECT COUNT(*) as total FROM pedidos_pagamentos',
            'lojas_gateway' => 'SELECT COUNT(*) as total FROM lojas_gateway'
        ];
        
        foreach ($counts as $tabela => $query) {
            try {
                $result = Database::select($query);
                $total = $result[0]['total'] ?? 0;
                echo "   📊 {$tabela}: {$total} registros\n";
            } catch (Exception $e) {
                echo "   ❌ {$tabela}: Erro - {$e->getMessage()}\n";
            }
        }
        
        echo "\n🎯 Testando query do processador:\n";
        
        // Testar query principal do processador
        $pedidosPendentes = Database::select("
            SELECT 
                p.id,
                p.valor_total,
                c.nome,
                lg.id_gateway
            FROM pedidos p
            INNER JOIN pedidos_pagamentos pp ON p.id = pp.id_pedido
            INNER JOIN clientes c ON p.id_cliente = c.id
            INNER JOIN lojas_gateway lg ON p.id_loja = lg.id_loja
            WHERE p.id_situacao = 1        -- Aguardando Pagamento
              AND pp.id_formapagto = 3     -- Cartão de Crédito
              AND lg.id_gateway = 1        -- PAGCOMPLETO
            LIMIT 3
        ");
        
        echo "   📋 Pedidos elegíveis para processamento: " . count($pedidosPendentes) . "\n";
        
        foreach ($pedidosPendentes as $pedido) {
            echo "      • Pedido {$pedido['id']} - {$pedido['nome']} - R$ {$pedido['valor_total']}\n";
        }
        
        if (empty($pedidosPendentes)) {
            echo "   ⚠️  Nenhum pedido encontrado para processar.\n";
            echo "      Isso pode ser normal se todos os pedidos já foram processados.\n";
        }
        
        echo "\n🎉 Teste completo realizado com sucesso!\n";
        
    } else {
        echo "❌ Falha na conexão!\n";
        echo "\n🔧 Verifique:\n";
        echo "   • PostgreSQL está rodando?\n";
        echo "   • Database 'pagcompleto' existe?\n";
        echo "   • Credenciais estão corretas?\n";
        echo "   • Porta 5432 está acessível?\n";
    }

} catch (Exception $e) {
    echo "💥 ERRO: " . $e->getMessage() . "\n\n";
    echo "🔧 Possíveis soluções:\n";
    echo "   1. Instalar PostgreSQL se não estiver instalado\n";
    echo "   2. Criar database: CREATE DATABASE pagcompleto;\n";
    echo "   3. Executar setup: psql -d pagcompleto -f database/setup.sql\n";
    echo "   4. Verificar credenciais no arquivo .env\n";
}

echo "\n🏁 Fim do teste.\n";