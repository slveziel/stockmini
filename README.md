# StockMini - Controle de Estoque e Vendas

**StockMini** é um SaaS simples e eficiente para pequenos comerciantes MEI controlarem seu estoque e vendas.

## 🎯 Para Quem é?

- Pequenos comerciantes MEI
- Vendedores por WhatsApp/Instagram
- Barracas de feira
- Lojas virtuais pequenas
- Qualquer negócio que precisa controlar produtos

## ✨ Funcionalidades

### 📦 Gestão de Produtos
- Cadastro de produtos com nome, SKU, preços de custo e venda
- Controle de estoque automático
- Categorização de produtos
- Alerta de estoque baixo
- Histórico de movimentações

### 💰 Vendas
- Registro rápido de vendas
- Cálculo automático de estoque
- Múltiplos itens por venda
- Formas de pagamento (dinheiro, PIX, cartão, transferência)
- Registro de clientes (com WhatsApp)

### 📊 Dashboard
- Total de produtos
- Vendas do dia/mês
- Receita e lucro
- Produtos com estoque baixo
- Últimas vendas

### 🔐 Sistema de Login
- Cadastro rápido
- Login seguro
- Token de API para integrações

## 🚀 Como Usar

### Localmente
1. Clone o repositório
2. Importe o banco de dados: `mysql -u root -p stockmini < database/schema.sql`
3. Configure o Apache/VirtualHost para `/public`
4. Acesse no navegador

### API

**Registro:**
```bash
POST /api.php?route=auth
{
  "action": "register",
  "nome": "Seu Nome",
  "email": "seu@email.com",
  "senha": "123456",
  "negocio": "Nome da Loja",
  "cidade": "Cidade"
}
```

**Login:**
```bash
POST /api.php?route=auth
{
  "action": "login",
  "email": "seu@email.com",
  "senha": "123456"
}
```

**Produtos:**
```bash
GET /api.php?route=produtos
Authorization: Bearer <token>
```

**Vendas:**
```bash
POST /api.php?route=vendas
Authorization: Bearer <token>
{
  "itens": [
    {"produto_id": 1, "quantidade": 2, "preco": 29.90}
  ],
  "forma_pagamento": "pix",
  "cliente_telefone": "41999999999"
}
```

## 🛠️ Tecnologias

- **Backend:** PHP puro (sem frameworks)
- **Frontend:** HTML5 + AngularJS + Bootstrap 5
- **Banco de Dados:** MySQL
- **Servidor:** Apache

## 📁 Estrutura

```
stockmini/
├── app/
│   ├── config.php
│   └── controllers/
│       ├── AuthController.php
│       ├── ProdutosController.php
│       ├── VendasController.php
│       └── DashboardController.php
├── public/
│   ├── index.html
│   ├── api.php
│   ├── css/style.css
│   └── js/app.js
└── database/
    └── schema.sql
```

## 🎨 Screenshots

### Login
Tela limpa e simples para cadastro/login.

### Dashboard
Visualização rápida de:
- Total de produtos
- Vendas do mês
- Lucro estimado
- Alertas de estoque

### Produtos
- Lista com busca
- Edição rápida
- Controle de estoque

### Vendas
- Registro em poucos cliques
- Produtos com estoque atual
- Cálculo automático

## 📝 Licença

MIT License - Livre para usar e modificar.

---

**StockMini** - Controle simples para negócios eficientes!
