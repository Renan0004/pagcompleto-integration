# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview
This is a complete PHP 8+ project that integrates with the PAGCOMPLETO payment gateway API. The system automatically processes pending orders from a PostgreSQL database, sending credit card transactions to the gateway and updating order statuses based on API responses. It's designed as a comprehensive solution for the PAGCOMPLETO integration challenge.

## Architecture
- **PSR-4 autoloading** with `PagCompleto\` namespace
- **Environment-based configuration** using vlucas/phpdotenv
- **Clean separation of concerns** with three main classes
- **PostgreSQL database integration** with prepared statements
- **Comprehensive logging** with Monolog for API and processing logs
- **Mock testing** with PHPUnit using Guzzle mocks

## Project Structure
```
src/               # Core application classes (PSR-4 autoloaded)
  PaymentGateway.php   # API communication and response handling
  PedidoProcessor.php  # Business logic for processing pending orders
  Database.php         # PostgreSQL connection and query methods
tests/             # PHPUnit test suite with mock responses
scripts/           # Executable scripts for order processing
  processar_pedidos.php  # Main order processor
  testar_conexao.php     # Database connection tester  
database/          # PostgreSQL schema and test data
  setup.sql            # Complete database schema with sample data
public/            # Web-accessible entry points
logs/              # Application logs (pagcompleto.log, processamento.log)
```

## Key Components
- **PaymentGateway class**: Handles PAGCOMPLETO API communication with proper error handling
- **PedidoProcessor class**: Business logic for processing orders with specific filtering criteria
- **Database class**: Singleton PostgreSQL connection with transaction support
- **Complete test dataset**: Real order/customer data for testing the integration

## Development Commands

### Setup
```bash
composer install                    # Install dependencies
cp .env.example .env               # Setup environment configuration
psql -d pagcompleto -f database/setup.sql  # Setup PostgreSQL database
```

### Testing
```bash
vendor/bin/phpunit                 # Run all tests (9 tests, 27 assertions)
vendor/bin/phpunit --testdox       # Run tests with descriptive output
php scripts/testar_conexao.php     # Test PostgreSQL connection
```

### Order Processing
```bash
php scripts/processar_pedidos.php  # Process all pending orders
php public/index.php               # Simple API test with sample data
```

## Database Integration
- **PostgreSQL 12+** with complete relational schema
- **7 tables**: pedidos, pedidos_pagamentos, clientes, lojas_gateway, etc.
- **Sample data**: 9 orders, 9 customers, multiple gateways and payment methods
- **Filtering logic**: Only processes orders matching specific criteria (status=1, gateway=1, payment_method=3)

## API Integration Details
- **Endpoint**: `https://apiinterna.ecompleto.com.br/exams/processTransaction`
- **Authentication**: JWT token passed as `accessToken` query parameter
- **Payload structure**: Complete customer and card data as per PAGCOMPLETO docs
- **Response handling**: Transaction_code "00" = approved, others = cancelled
- **Status mapping**: Approved → status 2, Cancelled → status 3

## Order Processing Criteria
The system automatically processes only orders that meet ALL criteria:
- Status: "Aguardando Pagamento" (id_situacao = 1)
- Payment method: "Cartão de Crédito" (id_formapagto = 3) 
- Gateway: "PAGCOMPLETO" (id_gateway = 1 via lojas_gateway table)
- Not yet processed: retorno_intermediador IS NULL

## Environment Variables
- `PAGCOMPLETO_TOKEN`: JWT authentication token for API access
- `PAGCOMPLETO_ENDPOINT`: API endpoint URL
- `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`: PostgreSQL connection
- `DEMO_MODE`: If true, simulates successful transactions for test data
- `LOG_LEVEL`: Logging verbosity (debug, info, error)