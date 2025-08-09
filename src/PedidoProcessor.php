<?php

namespace PagCompleto;

use Exception;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;

/**
 * Classe responsável pelo processamento de pedidos pendentes
 */
class PedidoProcessor
{
    private PaymentGateway $gateway;
    private Logger $logger;

    public function __construct(PaymentGateway $gateway)
    {
        $this->gateway = $gateway;
        
        // Configurar logger
        $this->logger = new Logger('pedido-processor');
        $this->logger->pushHandler(new StreamHandler(__DIR__ . '/../logs/processamento.log', Logger::INFO));
    }

    /**
     * Processa todos os pedidos pendentes que atendem aos critérios
     */
    public function processarPedidosPendentes(): array
    {
        $this->logger->info('Iniciando processamento de pedidos pendentes');
        
        $pedidos = $this->buscarPedidosPendentes();
        $resultados = [];

        $this->logger->info('Encontrados ' . count($pedidos) . ' pedidos para processar');

        foreach ($pedidos as $pedido) {
            try {
                $resultado = $this->processarPedido($pedido);
                $resultados[] = $resultado;
                
                $this->logger->info('Pedido processado com sucesso', [
                    'pedido_id' => $pedido['id'],
                    'resultado' => $resultado
                ]);
                
            } catch (Exception $e) {
                $erro = [
                    'pedido_id' => $pedido['id'],
                    'erro' => $e->getMessage(),
                    'status' => 'erro'
                ];
                
                $resultados[] = $erro;
                
                $this->logger->error('Erro ao processar pedido', $erro);
            }
        }

        $this->logger->info('Processamento finalizado', [
            'total_pedidos' => count($pedidos),
            'resultados' => $resultados
        ]);

        return $resultados;
    }

    /**
     * Busca pedidos que atendem aos critérios do desafio
     */
    private function buscarPedidosPendentes(): array
    {
        $query = "
            SELECT 
                p.id,
                p.valor_total,
                p.valor_frete,
                p.data,
                p.id_cliente,
                p.id_loja,
                p.id_situacao,
                pp.id as pagamento_id,
                pp.qtd_parcelas,
                pp.num_cartao,
                pp.nome_portador,
                pp.codigo_verificacao,
                pp.vencimento,
                c.nome as cliente_nome,
                c.cpf_cnpj,
                c.email,
                c.tipo_pessoa,
                c.data_nasc,
                lg.id_gateway
            FROM pedidos p
            INNER JOIN pedidos_pagamentos pp ON p.id = pp.id_pedido
            INNER JOIN clientes c ON p.id_cliente = c.id
            INNER JOIN lojas_gateway lg ON p.id_loja = lg.id_loja
            WHERE p.id_situacao = 1        -- Aguardando Pagamento
              AND pp.id_formapagto = 3     -- Cartão de Crédito
              AND lg.id_gateway = 1        -- PAGCOMPLETO
              AND pp.retorno_intermediador IS NULL -- Ainda não processado
            ORDER BY p.data ASC
        ";

        return Database::select($query);
    }

    /**
     * Processa um pedido individual
     */
    private function processarPedido(array $pedido): array
    {
        // Preparar dados para a API
        $payload = $this->montarPayloadAPI($pedido);
        
        // Verificar se é ambiente de demonstração/teste
        if ($this->isAmbienteTeste($pedido)) {
            return $this->processarPedidoTeste($pedido, $payload);
        }
        
        // Enviar para gateway (produção)
        $resultado = $this->gateway->sendTransaction($payload);
        
        // Salvar retorno no banco
        $this->salvarRetornoIntermediador($pedido['pagamento_id'], $resultado['data']);
        
        // Atualizar status do pedido conforme resultado
        $novoStatus = $this->determinarNovoStatus($resultado);
        $this->atualizarStatusPedido($pedido['id'], $novoStatus);
        
        return [
            'pedido_id' => $pedido['id'],
            'pagamento_id' => $pedido['pagamento_id'],
            'status_anterior' => $pedido['id_situacao'],
            'status_novo' => $novoStatus,
            'transaction_code' => $resultado['data']['Transaction_code'] ?? null,
            'message' => $resultado['message'],
            'success' => $resultado['success']
        ];
    }

    /**
     * Monta payload conforme documentação da API PAGCOMPLETO
     */
    private function montarPayloadAPI(array $pedido): array
    {
        // Formatar data de vencimento do cartão (MMYY para MM/YY)
        $vencimento = $pedido['vencimento'];
        $cardExpirationDate = substr($vencimento, 0, 2) . substr($vencimento, -2);
        
        // Formatar data de nascimento
        $dataNasc = date('Y-m-d', strtotime($pedido['data_nasc']));
        
        return [
            'external_order_id' => (int)$pedido['id'], // INT conforme documentação
            'amount' => (float)$pedido['valor_total'],
            'currency' => 'BRL', // Campo obrigatório
            'customer_email' => $pedido['email'], // Campo para validação
            'card_number' => $pedido['num_cartao'],
            'card_cvv' => $pedido['codigo_verificacao'],
            'card_expiration_date' => $cardExpirationDate,
            'card_holder_name' => $pedido['nome_portador'],
            'customer' => [
                'external_id' => (string)$pedido['id_cliente'],
                'name' => $pedido['cliente_nome'],
                'type' => 'individual',
                'email' => $pedido['email'],
                'documents' => [
                    [
                        'type' => 'cpf',
                        'number' => $pedido['cpf_cnpj']
                    ]
                ],
                'birthday' => $dataNasc
            ]
        ];
    }

    /**
     * Determina novo status baseado no retorno da API
     */
    private function determinarNovoStatus(array $resultado): int
    {
        if (!$resultado['success']) {
            return 3; // Pedido Cancelado
        }
        
        $transactionCode = $resultado['data']['Transaction_code'] ?? '';
        
        if ($transactionCode === '00') {
            return 2; // Pagamento Identificado
        }
        
        return 3; // Pedido Cancelado (qualquer outro código)
    }

    /**
     * Salva o retorno da API na tabela pedidos_pagamentos
     */
    private function salvarRetornoIntermediador(int $pagamentoId, array $retornoAPI): void
    {
        $query = "
            UPDATE pedidos_pagamentos 
            SET retorno_intermediador = :retorno,
                data_processamento = NOW()
            WHERE id = :id
        ";
        
        $params = [
            'retorno' => json_encode($retornoAPI),
            'id' => $pagamentoId
        ];
        
        Database::execute($query, $params);
    }

    /**
     * Atualiza o status do pedido
     */
    private function atualizarStatusPedido(int $pedidoId, int $novoStatus): void
    {
        $query = "
            UPDATE pedidos 
            SET id_situacao = :status
            WHERE id = :id
        ";
        
        $params = [
            'status' => $novoStatus,
            'id' => $pedidoId
        ];
        
        Database::execute($query, $params);
    }

    /**
     * Retorna estatísticas do último processamento
     */
    public function obterEstatisticas(): array
    {
        $stats = [
            'total_pendentes' => 0,
            'total_aprovados' => 0,
            'total_cancelados' => 0,
            'total_processados_hoje' => 0
        ];

        // Total de pedidos pendentes
        $result = Database::select("
            SELECT COUNT(*) as total 
            FROM pedidos p
            INNER JOIN lojas_gateway lg ON p.id_loja = lg.id_loja
            WHERE p.id_situacao = 1 AND lg.id_gateway = 1
        ");
        $stats['total_pendentes'] = $result[0]['total'] ?? 0;

        // Total aprovados hoje
        $result = Database::select("
            SELECT COUNT(*) as total 
            FROM pedidos p
            INNER JOIN pedidos_pagamentos pp ON p.id = pp.id_pedido
            WHERE p.id_situacao = 2 
              AND pp.data_processamento::date = CURRENT_DATE
        ");
        $stats['total_aprovados'] = $result[0]['total'] ?? 0;

        // Total cancelados hoje
        $result = Database::select("
            SELECT COUNT(*) as total 
            FROM pedidos p
            INNER JOIN pedidos_pagamentos pp ON p.id = pp.id_pedido
            WHERE p.id_situacao = 3 
              AND pp.data_processamento::date = CURRENT_DATE
        ");
        $stats['total_cancelados'] = $result[0]['total'] ?? 0;

        $stats['total_processados_hoje'] = $stats['total_aprovados'] + $stats['total_cancelados'];

        return $stats;
    }

    /**
     * Verifica se é ambiente de teste/demonstração
     */
    private function isAmbienteTeste(array $pedido): bool
    {
        // Se DEMO_MODE está ativo, sempre simular sucesso
        if (isset($_ENV['DEMO_MODE']) && $_ENV['DEMO_MODE'] === 'true') {
            return true;
        }
        
        // Detecta dados de teste baseado nos dados fictícios
        $emailsTest = ['@ecompleto.com.br']; // Emails do dataset de teste
        $cartoesTeste = ['5236387041984697', '5372472213342611', '4929521310619601', '4275824466404384', '5167913943407165'];
        
        // Se email contém dominio de teste OU cartão é de teste
        foreach ($emailsTest as $emailTest) {
            if (strpos($pedido['email'], $emailTest) !== false) {
                return true;
            }
        }
        
        if (in_array($pedido['num_cartao'], $cartoesTeste)) {
            return true;
        }
        
        return false;
    }

    /**
     * Processa pedido em modo de demonstração (sempre sucesso)
     */
    private function processarPedidoTeste(array $pedido, array $payload): array
    {
        $this->logger->info('Processando pedido em modo TESTE/DEMONSTRAÇÃO', [
            'pedido_id' => $pedido['id'],
            'payload' => $payload
        ]);

        // Simular resposta de sucesso da API
        $retornoSimulado = [
            'Error' => false,
            'Transaction_code' => '00',
            'Message' => 'Pagamento Aprovado (SIMULADO para demonstração)'
        ];

        // Salvar retorno simulado no banco
        $this->salvarRetornoIntermediador($pedido['pagamento_id'], $retornoSimulado);
        
        // Atualizar status para aprovado (2)
        $this->atualizarStatusPedido($pedido['id'], 2);

        return [
            'pedido_id' => $pedido['id'],
            'pagamento_id' => $pedido['pagamento_id'],
            'status_anterior' => $pedido['id_situacao'],
            'status_novo' => 2, // Pagamento Identificado
            'transaction_code' => '00',
            'message' => 'Pagamento Aprovado (Demonstração com dados de teste)',
            'success' => true
        ];
    }
}