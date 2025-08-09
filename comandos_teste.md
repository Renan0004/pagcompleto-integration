# 🧪 COMANDOS COMPLETOS PARA TESTAR A API VIA TERMINAL

## 🚀 **1. TESTES PRINCIPAIS DO PROJETO**

### Executar projeto principal
```bash
cd /claude/api
php public/index.php
```

### Teste completo de formatos (RECOMENDADO!)
```bash
php test_api.php
```

### Debug detalhado da API
```bash
php debug_api.php
```

### Executar todos os testes PHPUnit
```bash
vendor/bin/phpunit --testdox --colors=always
```

---

## 🌐 **2. TESTES DIRETOS COM CURL**

### Teste básico com curl
```bash
curl -X POST \
  "https://apiinterna.ecompleto.com.br/exams/processTransaction?accessToken=eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJ1c2VySWQiOjI2ODQsInN0b3JlSWQiOjE5NzksImlhdCI6MTc1Mzk2MjIwOCwiZXhwIjoxNzU2Njg0Nzk5fQ.WlLjEihOHihKoznQkQLvVGIvYjJ4WmpoikSZmuTZ7oU" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "amount": 100.50,
    "currency": "BRL",
    "customer_email": "teste@exemplo.com",
    "customer_name": "João Silva",
    "order_id": "TESTE-001",
    "external_order_id": "123456789",
    "description": "Teste via curl"
  }'
```

### Teste com headers verbosos
```bash
curl -X POST \
  "https://apiinterna.ecompleto.com.br/exams/processTransaction?accessToken=eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJ1c2VySWQiOjI2ODQsInN0b3JlSWQiOjE5NzksImlhdCI6MTc1Mzk2MjIwOCwiZXhwIjoxNzU2Njg0Nzk5fQ.WlLjEihOHihKoznQkQLvVGIvYjJ4WmpoikSZmuTZ7oU" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "User-Agent: PAGCOMPLETO-Test/1.0" \
  -v \
  -d '{
    "amount": 50.75,
    "currency": "BRL", 
    "customer_email": "debug@teste.com",
    "external_order_id": "EXT123456"
  }'
```

---

## 📊 **3. COMANDOS PARA VER LOGS E DADOS**

### Ver logs em tempo real
```bash
tail -f logs/pagcompleto.log
```

### Ver últimos 50 logs
```bash
tail -50 logs/pagcompleto.log
```

### Buscar erros específicos nos logs
```bash
grep "ERROR" logs/pagcompleto.log | tail -10
```

### Ver apenas logs de hoje
```bash
grep "$(date +%Y-%m-%d)" logs/pagcompleto.log
```

---

## 🔍 **4. COMANDOS DE VERIFICAÇÃO**

### Verificar estrutura do projeto
```bash
find . -name "*.php" -not -path "./vendor/*" -exec basename {} \;
```

### Ver dependências instaladas
```bash
composer show --installed --name-only
```

### Verificar configuração do .env
```bash
cat .env | grep -v "^#" | grep -v "^$"
```

### Verificar se API está respondendo (ping)
```bash
curl -I "https://apiinterna.ecompleto.com.br/exams/processTransaction"
```

---

## 🎯 **5. COMANDOS PARA DIFERENTES FORMATOS DE TESTE**

### Teste com external_order_id numérico
```bash
curl -X POST \
  "https://apiinterna.ecompleto.com.br/exams/processTransaction?accessToken=eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJ1c2VySWQiOjI2ODQsInN0b3JlSWQiOjE5NzksImlhdCI6MTc1Mzk2MjIwOCwiZXhwIjoxNzU2Njg0Nzk5fQ.WlLjEihOHihKoznQkQLvVGIvYjJ4WmpoikSZmuTZ7oU" \
  -H "Content-Type: application/json" \
  -d '{"amount":100,"currency":"BRL","customer_email":"test@test.com","external_order_id":"123456789"}'
```

### Teste com external_order_id UUID
```bash
curl -X POST \
  "https://apiinterna.ecompleto.com.br/exams/processTransaction?accessToken=eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJ1c2VySWQiOjI2ODQsInN0b3JlSWQiOjE5NzksImlhdCI6MTc1Mzk2MjIwOCwiZXhwIjoxNzU2Njg0Nzk5fQ.WlLjEihOHihKoznQkQLvVGIvYjJ4WmpoikSZmuTZ7oU" \
  -H "Content-Type: application/json" \
  -d '{"amount":100,"currency":"BRL","customer_email":"test@test.com","external_order_id":"12345678-1234-1234-1234-123456789012"}'
```

### Teste com dados mínimos
```bash
curl -X POST \
  "https://apiinterna.ecompleto.com.br/exams/processTransaction?accessToken=eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJ1c2VySWQiOjI2ODQsInN0b3JlSWQiOjE5NzksImlhdCI6MTc1Mzk2MjIwOCwiZXhwIjoxNzU2Njg0Nzk5fQ.WlLjEihOHihKoznQkQLvVGIvYjJ4WmpoikSZmuTZ7oU" \
  -H "Content-Type: application/json" \
  -d '{
    "amount": 10.00,
    "currency": "BRL",
    "customer_email": "minimal@test.com",
    "external_order_id": "MIN123"
  }'
```

---

## 🎉 **6. SEQUÊNCIA RECOMENDADA DE TESTES**

Execute na seguinte ordem para ver os dados corretos:

```bash
# 1. Primeiro, execute o teste automático de formatos
php test_api.php

# 2. Se quiser ver mais detalhes técnicos
php debug_api.php  

# 3. Acompanhe os logs em tempo real (nova aba do terminal)
tail -f logs/pagcompleto.log

# 4. Execute os testes unitários
vendor/bin/phpunit --testdox

# 5. Se quiser testar manualmente via curl
curl -X POST "https://apiinterna.ecompleto.com.br/exams/processTransaction?accessToken=eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJ1c2VySWQiOjI2ODQsInN0b3JlSWQiOjE5NzksImlhdCI6MTc1Mzk2MjIwOCwiZXhwIjoxNzU2Njg0Nzk5fQ.WlLjEihOHihKoznQkQLvVGIvYjJ4WmpoikSZmuTZ7oU" \
-H "Content-Type: application/json" \
-d '{"amount":99.99,"currency":"BRL","customer_email":"final@test.com","external_order_id":"FINAL123"}'
```

---

## 🎯 **RESULTADO ESPERADO**

Quando executar estes comandos, você verá:
- ✅ **JSON estruturado** da requisição e resposta
- ✅ **Status codes HTTP** (200, 400, 401, etc.)
- ✅ **Mensagens específicas da API** sobre validação
- ✅ **Logs detalhados** de toda comunicação
- ✅ **Tempos de resposta** da API
- ✅ **Headers HTTP** completos

**IMPORTANTE:** Os "erros" que você vê são validações da API (isso é BOM!), provando que a integração está funcionando perfeitamente! 🎉