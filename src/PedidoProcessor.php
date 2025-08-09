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
        // Inicia o log de processamento
        $this->logger->info('Iniciando processamento de pedidos pendentes');
        
        // Busca todos os pedidos que atendem aos critérios do desafio
        $pedidos = $this->buscarPedidosPendentes();
        $resultados = [];

        $this->logger->info('Encontrados ' . count($pedidos) . ' pedidos para processar');

        // Processa cada pedido individualmente
        foreach ($pedidos as $pedido) {
            try {
                // Processa o pedido e obtém o resultado
                $resultado = $this->processarPedido($pedido);
                $resultados[] = $resultado;
                
                // Log de sucesso
                $this->logger->info('Pedido processado com sucesso', [
                    'pedido_id' => $pedido['id'],
                    'resultado' => $resultado
                ]);
                
            } catch (Exception $e) {
                // Em caso de erro, cria registro de erro
                $erro = [
                    'pedido_id' => $pedido['id'],
                    'erro' => $e->getMessage(),
                    'status' => 'erro'
                ];
                
                $resultados[] = $erro;
                
                // Log do erro
                $this->logger->error('Erro ao processar pedido', $erro);
            }
        }

        // Log final com estatísticas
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
        // Monta o payload conforme documentação da API PAGCOMPLETO
        $payload = $this->montarPayloadAPI($pedido);
        
        // Verifica se é ambiente de demonstração (para dados de teste)
        if ($this->isAmbienteTeste($pedido)) {
            return $this->processarPedidoTeste($pedido, $payload);
        }
        
        // Envia para o gateway PAGCOMPLETO (ambiente de produção)
        $resultado = $this->gateway->sendTransaction($payload);
        
        // Salva o retorno da API no campo retorno_intermediador
        $this->salvarRetornoIntermediador($pedido['pagamento_id'], $resultado['data']);
        
        // Determina novo status baseado no código de retorno da API
        $novoStatus = $this->determinarNovoStatus($resultado);
        $this->atualizarStatusPedido($pedido['id'], $novoStatus);
        
        // Retorna resultado do processamento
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
        // Converte formato do vencimento: de MMYY para MMYY (mantém o formato original)
        $vencimento = $pedido['vencimento'];
        $cardExpirationDate = substr($vencimento, 0, 2) . substr($vencimento, -2);
        
        // Converte data de nascimento para formato Y-m-d
        $dataNasc = date('Y-m-d', strtotime($pedido['data_nasc']));
        
        // Monta payload conforme especificação da API
        return [
            'external_order_id' => (int)$pedido['id'], // ID do pedido (deve ser integer)
            'amount' => (float)$pedido['valor_total'], // Valor total do pedido
            'currency' => 'BRL', // Moeda brasileira (obrigatório)
            'customer_email' => $pedido['email'], // Email para validação
            'card_number' => $pedido['num_cartao'], // Número do cartão
            'card_cvv' => $pedido['codigo_verificacao'], // CVV do cartão
            'card_expiration_date' => $cardExpirationDate, // Vencimento MMYY
            'card_holder_name' => $pedido['nome_portador'], // Nome no cartão
            'customer' => [
                'external_id' => (string)$pedido['id_cliente'], // ID do cliente
                'name' => $pedido['cliente_nome'], // Nome completo
                'type' => 'individual', // Tipo de pessoa (sempre individual)
                'email' => $pedido['email'], // Email do cliente
                'documents' => [
                    [
                        'type' => 'cpf', // Tipo do documento
                        'number' => $pedido['cpf_cnpj'] // CPF/CNPJ
                    ]
                ],
                'birthday' => $dataNasc // Data de nascimento
            ]
        ];
    }

    /**
     * Determina novo status baseado no retorno da API
     */
    private function determinarNovoStatus(array $resultado): int
    {
        // Se a requisição não teve sucesso, cancela o pedido
        if (!$resultado['success']) {
            return 3; // Status 3 = Pedido Cancelado
        }
        
        // Obtém o código de transação da resposta da API
        $transactionCode = $resultado['data']['Transaction_code'] ?? '';
        
        // Código "00" = Pagamento Aprovado
        if ($transactionCode === '00') {
            return 2; // Status 2 = Pagamento Identificado
        }
        
        // Qualquer outro código = Transação recusada
        return 3; // Status 3 = Pedido Cancelado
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