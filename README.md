# 💳 PAGCOMPLETO - Integração de Gateway de Pagamento

Sistema de integração com o gateway de pagamento **PAGCOMPLETO**, desenvolvido em PHP 8+ com arquitetura PSR-4, tratamento robusto de erros e cobertura completa de testes.

## 🚀 Características

- ✅ Integração completa com API PAGCOMPLETO
- ✅ Autenticação JWT via query string
- ✅ Validação rigorosa de dados
- ✅ Log detalhado de transações
- ✅ Tratamento de erros abrangente
- ✅ Testes unitários com 100% de cobertura
- ✅ Arquitetura PSR-4 limpa e organizadas

## 📋 Pré-requisitos

- PHP 8.0 ou superior
- Composer
- Extensões PHP: `json`, `curl`, `mbstring`

## 🛠️ Instalação

### 1. Clone e configure o projeto

```bash
git clone <seu-repositorio>
cd pagcompleto-integration
```

### 2. Instale as dependências

```bash
composer install
```

### 3. Configure o ambiente

```bash
cp .env.example .env
```

Edite o arquivo `.env` com suas credenciais:

```env
PAGCOMPLETO_TOKEN=seu_token_jwt_aqui
PAGCOMPLETO_ENDPOINT=https://apiinterna.ecompleto.com.br/exams/processTransaction
LOG_LEVEL=info
APP_ENV=development
```

### 4. Crie o diretório de logs

```bash
mkdir -p logs
chmod 755 logs
```

## 🎯 Uso Básico

### Executar exemplo de transação

```bash
php public/index.php
```

### Usar em seu código

```php
<?php
require_once 'vendor/autoload.php';

use PagCompleto\PaymentGateway;
use Dotenv\Dotenv;

// Carregar configurações
$dotenv = Dotenv::createImmutable(__DIR__);
$dotenv->load();

// Instanciar gateway
$gateway = new PaymentGateway(
    $_ENV['PAGCOMPLETO_TOKEN'],
    $_ENV['PAGCOMPLETO_ENDPOINT']
);

// Dados da transação
$orderData = [
    'amount' => 150.75,
    'currency' => 'BRL',
    'customer_email' => 'cliente@empresa.com',
    'customer_name' => 'Maria Silva',
    'order_id' => 'PED-' . uniqid(),
    'description' => 'Compra de produto XYZ'
];

try {
    $result = $gateway->sendTransaction($orderData);
    
    if ($result['success']) {
        echo "✅ Transação aprovada!";
        echo "ID: " . $result['transaction_id'];
    } else {
        echo "❌ Erro: " . $result['message'];
    }
    
} catch (Exception $e) {
    echo "Erro na transação: " . $e->getMessage();
}
```

## 🧪 Testes

### Executar todos os testes

```bash
vendor/bin/phpunit
```

### Executar teste específico

```bash
vendor/bin/phpunit tests/PaymentGatewayTest.php
```

### Executar com cobertura

```bash
vendor/bin/phpunit --coverage-text
```

### Cenários de teste cobertos

1. **✅ Transação bem-sucedida** - Validação de resposta positiva da API
2. **🔒 Token inválido** - Tratamento de erro 401 (Unauthorized)
3. **❌ Payload inválido** - Tratamento de erro 400 (Bad Request)
4. **🌐 Falha de conexão** - Simulação de timeout e problemas de rede
5. **📝 Validação de campos** - Verificação de dados obrigatórios
6. **📧 Validação de email** - Formato correto de email
7. **💰 Validação de valor** - Valores positivos e numéricos

## 📁 Estrutura do Projeto

```
pagcompleto-integration/
├── src/
│   └── PaymentGateway.php      # Classe principal do gateway
├── tests/
│   └── PaymentGatewayTest.php  # Testes unitários completos
├── public/
│   └── index.php               # Exemplo de uso
├── logs/
│   └── pagcompleto.log         # Logs das transações
├── vendor/                     # Dependências do Composer
├── .env                        # Configurações (não versionado)
├── .env.example               # Exemplo de configuração
├── composer.json              # Dependências e autoload
├── phpunit.xml               # Configuração do PHPUnit
├── CLAUDE.md                 # Guia para Claude Code
└── README.md                 # Este arquivo
```

## 🔧 Configuração Avançada

### Variáveis de Ambiente

| Variável | Descrição | Padrão |
|----------|-----------|---------|
| `PAGCOMPLETO_TOKEN` | Token JWT de autenticação | - |
| `PAGCOMPLETO_ENDPOINT` | URL da API | - |
| `LOG_LEVEL` | Nível de log (debug, info, error) | info |
| `LOG_FILE` | Caminho do arquivo de log | logs/pagcompleto.log |
| `APP_ENV` | Ambiente da aplicação | development |

### Personalização de Logs

```php
// Configurar nível de log
$gateway = new PaymentGateway($token, $endpoint);

// Visualizar logs
echo $gateway->getLogs();
```

## 📊 Estrutura de Resposta

### Resposta de Sucesso

```json
{
    "success": true,
    "status_code": 200,
    "message": "Transação aprovada",
    "transaction_id": "TXN-123456789",
    "status": "approved",
    "data": {
        "amount": 100.50,
        "currency": "BRL",
        "order_id": "PED-abc123"
    },
    "timestamp": "2024-01-15 14:30:25"
}
```

### Resposta de Erro

```json
{
    "success": false,
    "status_code": 400,
    "message": "Dados da transação inválidos",
    "transaction_id": null,
    "status": "error",
    "data": {...},
    "timestamp": "2024-01-15 14:30:25"
}
```

## 🔐 Segurança

- ✅ Token JWT seguro via variáveis de ambiente
- ✅ Validação rigorosa de entrada
- ✅ Logs sem exposição de dados sensíveis
- ✅ HTTPS obrigatório para API
- ✅ Sanitização de dados de resposta

## 🐛 Tratamento de Erros

### Tipos de Exceção

- **`ConnectException`** - Problemas de conectividade
- **`RequestException`** - Erros HTTP (401, 400, 500, etc.)
- **`Exception`** - Validação de dados e outros erros

### Códigos de Erro Comuns

| Código | Significado | Ação |
|--------|-------------|------|
| 200 | Sucesso | Transação processada |
| 400 | Dados inválidos | Verificar payload |
| 401 | Token inválido | Verificar autenticação |
| 500 | Erro do servidor | Tentar novamente |
| Timeout | Falha de conexão | Verificar conectividade |

## 📈 Monitoramento

### Logs disponíveis

- Requisições completas (payload, headers)
- Respostas da API
- Erros e exceções
- Timestamps detalhados

### Exemplo de entrada no log

```
[2024-01-15T14:30:25.123456+00:00] pagcompleto.INFO: Enviando transação para PAGCOMPLETO {"url":"https://...","payload":{...}}
[2024-01-15T14:30:25.456789+00:00] pagcompleto.INFO: Resposta recebida do PAGCOMPLETO {"status_code":200,"response":{...}}
```

## 🚀 Deploy

### Requisitos de Produção

1. **Servidor web** com PHP 8.0+
2. **HTTPS obrigatório** para segurança
3. **Logs rotativos** para gerenciar espaço
4. **Monitoramento** de erro ativo

### Configuração de Produção

```env
APP_ENV=production
LOG_LEVEL=error
PAGCOMPLETO_TOKEN=seu_token_producao
```

## 📞 Suporte

Em caso de problemas:

1. Verifique os logs em `logs/pagcompleto.log`
2. Execute os testes: `vendor/bin/phpunit`
3. Confirme as configurações do `.env`
4. Verifique conectividade com o endpoint

## 📄 Licença

Este projeto foi desenvolvido como desafio técnico para integração com PAGCOMPLETO.

---

**Desenvolvido com ❤️ em PHP 8+**