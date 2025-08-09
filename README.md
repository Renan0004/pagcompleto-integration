# 💳 PAGCOMPLETO - Sistema Completo de Processamento de Pagamentos

Sistema completo de integração com o gateway de pagamento **PAGCOMPLETO**, desenvolvido em PHP 8+ com arquitetura PSR-4, banco PostgreSQL e processamento automatizado de pedidos.

## 🚀 Características

- ✅ **Sistema completo de processamento** de pedidos pendentes
- ✅ **Integração real** com API PAGCOMPLETO 
- ✅ **Conexão PostgreSQL** com dados reais
- ✅ **Filtros automáticos** por loja, gateway e forma de pagamento
- ✅ **Atualização de status** conforme retorno da API
- ✅ **Cancelamento automático** de transações recusadas
- ✅ **Logs detalhados** de todo o processamento
- ✅ **Testes unitários** com cobertura abrangente
- ✅ **Arquitetura PSR-4** limpa e escalável

## 📋 Pré-requisitos

- **PHP 8.0+** com extensões: `pdo`, `pgsql`, `json`, `curl`, `mbstring`
- **PostgreSQL 12+**
- **Composer**

## 🛠️ Instalação e Configuração

### 1. Clone e configure o projeto

```bash
git clone https://github.com/Renan0004/pagcompleto-integration.git
cd pagcompleto-integration
composer install
```

### 2. Configure o banco PostgreSQL

```sql
-- Criar database
CREATE DATABASE pagcompleto;

-- Executar setup das tabelas
psql -d pagcompleto -f database/setup.sql
```

### 3. Configure as variáveis de ambiente

```bash
cp .env.example .env
```

Edite o arquivo `.env`:

```env
# PAGCOMPLETO
PAGCOMPLETO_TOKEN=seu_token_jwt_aqui
PAGCOMPLETO_ENDPOINT=https://apiinterna.ecompleto.com.br/exams/processTransaction

# PostgreSQL
DB_HOST=localhost
DB_PORT=5432
DB_NAME=pagcompleto
DB_USER=postgres
DB_PASS=postgres
```

### 4. Teste a conexão

```bash
php scripts/testar_conexao.php
```

## 🎯 Uso do Sistema

### Processamento Automatizado de Pedidos

```bash
# Processar todos os pedidos pendentes
php scripts/processar_pedidos.php
```

### Critérios de Processamento

O sistema processa automaticamente apenas pedidos que atendem **TODOS** os critérios:

- ✅ **Status**: Aguardando Pagamento (`id_situacao = 1`)
- ✅ **Forma de pagamento**: Cartão de Crédito (`id_formapagto = 3`)
- ✅ **Gateway**: PAGCOMPLETO (`id_gateway = 1` via `lojas_gateway`)
- ✅ **Ainda não processado**: `retorno_intermediador IS NULL`

### Fluxo de Processamento

1. **Busca** pedidos elegíveis no banco
2. **Monta payload** conforme documentação da API
3. **Envia** para gateway PAGCOMPLETO
4. **Processa resposta**:
   - `Transaction_code = "00"` → Status 2 (Pagamento Identificado)
   - Qualquer outro código → Status 3 (Pedido Cancelado)
5. **Salva retorno** em `retorno_intermediador`
6. **Atualiza status** do pedido

## 🧪 Testes

### Executar todos os testes

```bash
vendor/bin/phpunit --testdox
```

### Teste específico de integração

```bash
php test_api.php      # Testa diferentes formatos
php debug_api.php     # Debug completo da API
```

## 🗄️ Estrutura do Banco

### Tabelas Principais

- **pedidos** - Pedidos principais
- **pedidos_pagamentos** - Dados de pagamento e cartão
- **clientes** - Informações dos clientes  
- **lojas_gateway** - Relação loja × gateway
- **pedido_situacao** - Status dos pedidos
- **formas_pagamento** - Formas de pagamento
- **gateways** - Gateways disponíveis

### Query Principal

```sql
SELECT p.*, pp.*, c.*, lg.id_gateway 
FROM pedidos p
INNER JOIN pedidos_pagamentos pp ON p.id = pp.id_pedido  
INNER JOIN clientes c ON p.id_cliente = c.id
INNER JOIN lojas_gateway lg ON p.id_loja = lg.id_loja
WHERE p.id_situacao = 1      -- Aguardando Pagamento
  AND pp.id_formapagto = 3   -- Cartão de Crédito  
  AND lg.id_gateway = 1      -- PAGCOMPLETO
  AND pp.retorno_intermediador IS NULL;
```

## 📁 Estrutura do Projeto

```
pagcompleto-integration/
├── src/                           # Classes principais
│   ├── PaymentGateway.php        # Integração com API
│   ├── PedidoProcessor.php       # Lógica de processamento  
│   └── Database.php              # Conexão PostgreSQL
├── scripts/                      # Scripts executáveis
│   ├── processar_pedidos.php     # Processador principal
│   └── testar_conexao.php        # Teste de conexão
├── database/                     # Scripts SQL
│   └── setup.sql                 # Criação das tabelas
├── tests/                        # Testes unitários
│   └── PaymentGatewayTest.php    # Suite de testes
├── public/                       # Exemplos de uso
│   └── index.php                 # Exemplo básico
├── logs/                         # Logs do sistema
│   ├── pagcompleto.log          # Logs da API
│   └── processamento.log        # Logs do processador
└── vendor/                       # Dependências
```

## 🔍 Payload da API PAGCOMPLETO

### Estrutura Conforme Documentação

```json
{
  "external_order_id": 98302,
  "amount": 250.74,
  "card_number": "5236387041984697",
  "card_cvv": "319",
  "card_expiration_date": "0822",
  "card_holder_name": "Elisa Adriana Barbosa",
  "customer": {
    "external_id": "8796",
    "name": "Emanuelly Alice Alessandra de Paula",
    "type": "individual",
    "email": "emanuellyalice@ecompleto.com.br",
    "documents": [
      {
        "type": "cpf",
        "number": "96446953722"
      }
    ],
    "birthday": "1988-01-18"
  }
}
```

### Resposta da API

```json
{
  "Error": false,
  "Transaction_code": "00",
  "Message": "Pagamento Aprovado"
}
```

## 🎯 Códigos de Status

| Código | Descrição | Ação do Sistema |
|--------|-----------|-----------------|
| `"00"` | Pagamento Aprovado | Status → 2 (Pagamento Identificado) |
| Outros | Transação Recusada | Status → 3 (Pedido Cancelado) |

## 📊 Monitoramento e Logs

### Logs Disponíveis

- **`logs/processamento.log`** - Logs do processador de pedidos
- **`logs/pagcompleto.log`** - Logs da integração com API

### Comandos Úteis

```bash
# Acompanhar processamento em tempo real
tail -f logs/processamento.log

# Ver últimos erros
grep "ERROR" logs/processamento.log | tail -10

# Estatísticas do dia
php scripts/processar_pedidos.php | grep "ESTATÍSTICAS"
```

## 🚀 Deploy e Produção

### Configuração de Produção

```env
APP_ENV=production
LOG_LEVEL=error
DB_HOST=seu-servidor-postgres
PAGCOMPLETO_TOKEN=token-producao
```

### Cron Job (Processamento Automático)

```bash
# Processar pedidos a cada 5 minutos
*/5 * * * * cd /path/to/project && php scripts/processar_pedidos.php >> logs/cron.log 2>&1
```

## 🔐 Segurança

- ✅ **Dados sensíveis** apenas em variáveis de ambiente
- ✅ **Prepared statements** para prevenir SQL injection
- ✅ **Validação rigorosa** de dados de entrada
- ✅ **Logs sanitizados** sem exposição de dados de cartão
- ✅ **Conexão segura** com PostgreSQL
- ✅ **Token JWT** para autenticação na API

## 📞 Suporte e Troubleshooting

### Problemas Comuns

**Erro de conexão PostgreSQL:**
```bash
# Verificar se PostgreSQL está rodando
sudo systemctl status postgresql

# Testar conexão manualmente
php scripts/testar_conexao.php
```

**Nenhum pedido para processar:**
- Verificar se existem pedidos com status "Aguardando Pagamento"
- Confirmar se a loja está associada ao gateway PAGCOMPLETO
- Verificar se `retorno_intermediador` está NULL

**Erro na API:**
- Verificar token JWT no `.env`
- Conferir endpoint da API
- Verificar logs em `logs/pagcompleto.log`

## 🏆 Conformidade com Desafio

### ✅ Requisitos Atendidos

- ✅ **Linguagem PHP** - Implementado
- ✅ **Abranger lojas PAGCOMPLETO** - Filtro por `lojas_gateway`
- ✅ **Filtrar cartão de crédito + aguardando pagamento** - Query específica
- ✅ **Atualizar situação conforme API** - Status 2 ou 3
- ✅ **Cancelar transações recusadas** - Status 3 automático
- ✅ **Salvar retorno em retorno_intermediador** - Campo atualizado
- ✅ **Token como query string** - Implementado
- ✅ **Endpoint correto** - Conforme documentação
- ✅ **Repositório GitHub** - Disponível

## 📄 Licença

Este projeto foi desenvolvido como desafio técnico para integração com PAGCOMPLETO.

---

**Desenvolvido com ❤️ em PHP 8+ e PostgreSQL**

🤖 Generated with [Claude Code](https://claude.ai/code)  
Co-Authored-By: Claude <noreply@anthropic.com>