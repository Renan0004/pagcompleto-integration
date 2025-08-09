# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview
This is a PHP 8+ project that integrates with the PAGCOMPLETO payment gateway API. The system processes payment transactions by sending JSON payloads to the gateway endpoint and handling responses with proper error management and logging.

## Architecture
- **PSR-4 autoloading** with namespace structure
- **Environment-based configuration** using vlucas/phpdotenv
- **Clean separation of concerns** with dedicated PaymentGateway class
- **Comprehensive logging** for all API requests and responses
- **Error handling** with try/catch blocks and user-friendly messages

## Project Structure
```
src/               # Core application classes (PSR-4 autoloaded)
tests/             # PHPUnit test suite
public/            # Web-accessible entry points
.env               # Environment variables (not committed)
composer.json      # Dependencies and autoload configuration
```

## Key Components
- **PaymentGateway class**: Handles API communication, request/response processing, and error management
- **Environment configuration**: Stores sensitive credentials and API endpoints
- **Test suite**: Covers success scenarios, authentication errors, invalid payloads, and connection failures

## Development Commands

### Setup
```bash
composer install                    # Install dependencies
cp .env.example .env               # Setup environment configuration
```

### Testing
```bash
vendor/bin/phpunit                 # Run all tests
vendor/bin/phpunit tests/PaymentGatewayTest.php  # Run specific test
vendor/bin/phpunit --coverage-text # Run tests with coverage
```

### Development
```bash
php public/index.php               # Execute sample transaction
composer dump-autoload            # Regenerate autoload files
```

## API Integration Details
- **Endpoint**: `https://apiinterna.ecompleto.com.br/exams/processTransaction`
- **Authentication**: JWT token passed as `accessToken` query parameter
- **Method**: POST with JSON payload
- **Response**: JSON with transaction status and details

## Testing Requirements
The test suite must validate:
1. Successful transaction processing with valid payload
2. Authentication failures with invalid tokens
3. Validation errors with incomplete/incorrect data
4. Network connectivity and timeout handling

## Environment Variables
- `PAGCOMPLETO_TOKEN`: JWT authentication token for API access
- `PAGCOMPLETO_ENDPOINT`: Base API endpoint URL
- `LOG_LEVEL`: Logging verbosity (debug, info, error)

## Error Handling Strategy
- All API calls wrapped in try/catch blocks
- Specific exception types for different error scenarios
- User-friendly error messages with technical details logged
- Graceful degradation for network connectivity issues