# 📦 Sistema de Estoque e Vendas

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel">
  <img src="https://img.shields.io/badge/PHP-8.3+-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP">
  <img src="https://img.shields.io/badge/Bootstrap-5.x-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white" alt="Bootstrap">
  <img src="https://img.shields.io/badge/SQLite-003B57?style=for-the-badge&logo=sqlite&logoColor=white" alt="SQLite">
  <img src="https://img.shields.io/badge/License-MIT-green?style=for-the-badge" alt="MIT">
</p>

> Sistema web completo para gestão de estoque e vendas, desenvolvido com **Laravel 13**, **Bootstrap 5** e **SQLite**. Ideal para pequenas e médias empresas que precisam controlar produtos, fornecedores, entradas, PDV e relatórios financeiros.

---

## 📋 Funcionalidades

### 🔐 Autenticação e Usuários
- Login, logout e recuperação de senha via **Laravel Breeze**
- Dois perfis de acesso: **Administrador** e **Operador**
- Controle de acesso por Gates e Middleware no servidor
- Sem cadastro público — o administrador cria os usuários
- Troca de senha e edição de perfil

### 📦 Produtos
- Cadastro com SKU único, código de barras, categoria e unidade (un, kg, l, m...)
- Preço de custo e preço de venda
- Estoque mínimo configurável com alertas automáticos
- Desativação lógica (histórico preservado)
- Busca por nome, SKU ou código de barras com filtros e paginação
- Campo de fornecedor livre (texto digitado diretamente)

### 🏪 Categorias e Fornecedores
- CRUD completo com validação de CPF/CNPJ
- Histórico preservado ao desativar
- Relacionamento com produtos e entradas

### 📥 Entradas de Estoque
- Rascunho que não altera estoque até confirmação
- Confirmação em transação: atualiza saldo + movimentações
- Cancelamento com reversão (bloqueado se saldo ficaria negativo)
- Atualização automática do custo de referência do produto

### 🛒 PDV — Ponto de Venda
- Busca por nome, SKU ou código de barras
- Carrinho com múltiplos produtos
- Desconto com limite por perfil
- Troco, formas de pagamento e comprovante imprimível
- Cancelamento com justificativa
- Idempotência via `idempotency_key` — evita vendas duplicadas

### 📊 Estoque
- Serviço central (`StockService`) com bloqueio de linha
- Saldo anterior e posterior registrado em cada movimentação
- Ajustes manuais com motivo
- Alertas de estoque baixo e reposição sugerida

### 📈 Dashboard e Relatórios
- Faturamento bruto e líquido
- Lucro bruto estimado (líquido − CMV)
- Gráficos com **Chart.js**
- Exportação CSV com proteção anti-injeção de fórmulas
- Auditoria de ações dos usuários

---

## 🛠️ Tecnologias Utilizadas

| Camada | Tecnologia |
|--------|-----------|
| Backend | PHP 8.3+, Laravel 13, Laravel Breeze |
| Frontend | Bootstrap 5, Blade Templates, Chart.js |
| Banco de dados | SQLite (padrão) ou MySQL 8 / MariaDB 10.6+ |
| Build | Vite, TailwindCSS |
| Testes | PHPUnit / Laravel Test Suite |

---

## ⚙️ Requisitos

- **PHP** 8.2+ com extensões: `pdo_sqlite`, `pdo_mysql`, `mbstring`, `xml`, `intl`
- **Composer** 2+
- **Node.js** 18+
- **SQLite** (padrão) ou MySQL 8 / MariaDB 10.6+
- **Git**

---

## 🚀 Instalação e Execução

### 1. Clone o repositório

```bash
git clone https://github.com/usarname3333/estoque-vendas.git
cd estoque-vendas
```

### 2. Instale as dependências PHP e Node

```bash
composer install
npm install && npm run build
```

### 3. Configure o ambiente

```bash
cp .env.example .env
php artisan key:generate
```

Edite o `.env` com suas configurações:

```env
APP_NAME="Minha Loja"
APP_LOCALE=pt_BR
APP_TIMEZONE=America/Sao_Paulo

# SQLite (padrão — sem instalação extra)
DB_CONNECTION=sqlite

# Ou MySQL:
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=estoque_vendas
# DB_USERNAME=seu_usuario
# DB_PASSWORD=sua_senha

# Usuários iniciais (deixe vazio para gerar senha aleatória)
ADMIN_EMAIL=admin@exemplo.com
ADMIN_PASSWORD=
OPERATOR_EMAIL=operador@exemplo.com
OPERATOR_PASSWORD=
```

### 4. Configure o banco de dados (MySQL, se preferir)

```sql
CREATE DATABASE estoque_vendas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'estoque'@'localhost' IDENTIFIED BY 'SUA_SENHA';
GRANT ALL PRIVILEGES ON estoque_vendas.* TO 'estoque'@'localhost';
```

### 5. Execute as migrations e seeders

```bash
php artisan migrate
php artisan db:seed                         # Categorias + usuários admin e operador
php artisan db:seed --class=DemoDataSeeder  # Opcional: dados fictícios para testes
```

> ⚠️ Se a senha dos usuários iniciais não for definida no `.env`, uma senha aleatória é **gerada e exibida uma única vez** no terminal. Anote-a antes de continuar.

### 6. Inicie o servidor

```bash
php artisan serve
```

Acesse: **http://127.0.0.1:8000**

---

## 🧪 Testes

```bash
php artisan test
```

A suíte usa SQLite em memória por padrão. Mais de 60 testes cobrindo:
- Controle de acesso e autorização
- Catálogo de produtos e categorias
- Entradas de estoque e movimentações
- Fluxo completo de vendas (PDV)
- Relatórios e consistência financeira
- Validações de formulários

---

## 🗂️ Estrutura do Projeto

```
app/
├── Http/
│   ├── Controllers/     # ProductController, SaleController, StockController...
│   ├── Middleware/       # EnsureActive, RoleMiddleware
│   └── Requests/         # Validações de formulários
├── Models/              # Product, Sale, Purchase, StockMovement, AuditLog...
├── Services/            # StockService, SaleService, PurchaseService, ReportService
├── Support/             # Money (aritmética decimal exata)
└── View/                # Blade directives (@brl, @qty)
database/
├── migrations/          # Estrutura completa das tabelas
├── factories/           # Factories para testes
└── seeders/             # DatabaseSeeder, DemoDataSeeder
resources/views/         # Templates Blade (Bootstrap 5)
tests/
├── Feature/             # Testes de integração
└── Unit/                # Testes unitários
```

---

## 📐 Regras de Negócio

- Valores monetários e quantidades usam **inteiros/DECIMAL** — nunca `float`
- O servidor **recalcula** preço, custo e totais na venda
- Registros históricos de preço e custo são gravados em `sale_items`
- Apenas vendas **concluídas** aparecem nos relatórios
- **Lucro bruto estimado** = Faturamento líquido − CMV (não inclui despesas/impostos)

---

## 🔒 Segurança

- Proteção CSRF em todos os formulários
- Validação server-side em todos os endpoints
- Autorização via Gates (`manage-catalog`, `adjust-stock`, `view-reports`)
- Senhas com bcrypt (12 rounds)
- Nenhuma credencial no repositório — use o `.env`

---

## ⚠️ Limitações Conhecidas

- Sem emissão de NF-e / NFC-e
- Pagamentos apenas registrados (sem integração financeira)
- Sem devoluções parciais (apenas cancelamento total)
- Sem multiloja, lotes ou controle de validade
- Bootstrap, ícones e Chart.js via CDN (jsDelivr) — para uso offline, hospede localmente

---

## 🗺️ Diagrama do Banco de Dados

```
users          ──< sales          ──< sale_items     >── products
users          ──< purchases      ──< purchase_items  >── products
users          ──< stock_movements
categories     ──< products
suppliers      ──< products
suppliers      ──< purchases
products       ──< stock_movements
users          ──< audit_logs
```

---

## 📄 Licença

Este projeto está licenciado sob a [MIT License](LICENSE).

---

## 🤝 Contribuição

Pull requests são bem-vindos! Para mudanças significativas, abra uma issue primeiro para discutir o que você gostaria de alterar.

1. Fork o projeto
2. Crie uma branch para sua feature (`git checkout -b feature/minha-feature`)
3. Commit suas mudanças (`git commit -m 'feat: adiciona minha feature'`)
4. Push para a branch (`git push origin feature/minha-feature`)
5. Abra um Pull Request
