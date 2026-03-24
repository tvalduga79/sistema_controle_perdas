# 🚢 Sistema de Controle de Perdas — NL Náutica

Sistema web completo para controle de vendas, análise de perdas e CRM, desenvolvido para a **NL Náutica**. Permite gerenciar clientes, produtos, vendas, cotações do dólar e custos de importação, com dashboards analíticos para tomada de decisão.

---

## 📋 Índice

- [Visão Geral](#visão-geral)
- [Funcionalidades](#funcionalidades)
- [Tecnologias](#tecnologias)
- [Estrutura do Projeto](#estrutura-do-projeto)
- [Banco de Dados](#banco-de-dados)
- [Instalação](#instalação)
- [Módulos](#módulos)
- [Screenshots](#screenshots)

---

## 🎯 Visão Geral

O sistema foi construído para atender às necessidades de controle de perdas em operações de importação de produtos náuticos. Ele cruza dados de vendas em BRL com custos de importação em USD (convertidos pela cotação do dólar do dia), identificando produtos com prejuízo e gerando relatórios visuais para análise gerencial.

---

## ✅ Funcionalidades

### Cadastros (CRUD)
- **Clientes** — Cadastro completo de clientes
- **Produtos** — Cadastro com categorias (ancoragem, eletrônicos, propulsão)
- **Vendas** — Registro de vendas com filtros por produto e totalizadores
- **Cotação do Dólar** — Histórico de cotações USD/BRL
- **Custos de Importação** — Custo em USD por produto e período

### Dashboards e Relatórios
- **Dashboard** — Cards de resumo, gráficos de receita mensal (linha), receita por categoria (barras), ranking de perdas, top produtos vendidos, gráfico de % de perda por produto
- **CRM** — Análise de clientes com top 10 por ticket médio, categorias mais compradas, tabela detalhada
- **Lucratividade** — Análise cruzada de custo de importação vs preço de venda
- **Média por Dia da Semana** — Análise de vendas por dia da semana usando tabela calendário
- **Relatório de Perdas** — Relatório completo sem sidebar, otimizado para exportação em PDF

### Recursos Extras
- Exportação em PDF (modo sem sidebar para impressão)
- Design responsivo com sidebar colapsável
- Gráficos interativos com tooltips detalhados
- Cores por categoria consistentes em todo o sistema

---

## 🛠️ Tecnologias

| Tecnologia | Versão | Uso |
|---|---|---|
| **PHP** | 7.4+ | Backend, lógica de negócio |
| **MySQL/MariaDB** | 5.7+ | Banco de dados |
| **Bootstrap** | 5.3.0 | Framework CSS responsivo |
| **Chart.js** | 4.4.0 | Gráficos interativos |
| **Chart.js Datalabels** | 2.2.0 | Labels nos gráficos |
| **Font Awesome** | 6.4.0 | Ícones |
| **Google Fonts (Inter)** | - | Tipografia |
| **PDO** | - | Conexão segura com banco |

---

## 📁 Estrutura do Projeto

```
carol/
├── config/
│   └── database.php              # Conexão PDO com MySQL
├── includes/
│   ├── header.php                 # Sidebar, topbar, CSS global
│   └── footer.php                 # Scripts JS, toggle sidebar
├── index.php                      # Dashboard principal
├── crm.php                        # CRM — Análise de clientes
├── clientes.php                   # CRUD de clientes
├── produtos.php                   # CRUD de produtos
├── vendas.php                     # CRUD de vendas (com filtros)
├── cotacao_dolar.php              # CRUD de cotações USD/BRL
├── custos_importacao.php          # CRUD de custos de importação
├── analise_lucratividade.php      # Relatório de lucratividade
├── media_dia_semana.php           # Análise por dia da semana
├── relatorio_perdas.php           # Relatório de perdas (PDF)
└── README.md                      # Este arquivo
```

---

## 🗄️ Banco de Dados

**Nome do banco:** `carol`

### Tabelas

| Tabela | Descrição |
|---|---|
| `app_clientes` | Cadastro de clientes (id, full_name, ...) |
| `app_produtos` | Cadastro de produtos (code, name, category, price) |
| `app_vendas` | Registro de vendas (id, id_client, id_product, qtd, total, sale_date) |
| `app_cotacao_dolar` | Cotações diárias USD/BRL (data, valor) |
| `app_custos_importacao` | Custo em USD por produto (product_id, start_date, usd_price) |
| `app_calendario` | Tabela calendário para análise por dia da semana |

### Categorias de Produtos
- **ancoragem** — Equipamentos de ancoragem
- **eletronicos** — Eletrônicos náuticos
- **propulsao** — Sistemas de propulsão

---

## 🚀 Instalação

### Pré-requisitos
- XAMPP (Apache + MySQL/MariaDB + PHP) ou ambiente equivalente
- PHP 7.4 ou superior
- MySQL 5.7 ou MariaDB 10.3+

### Passos

1. **Clone o repositório:**
   ```bash
   git clone https://github.com/SEU_USUARIO/carol.git
   ```

2. **Copie para o diretório do XAMPP:**
   ```bash
   cp -r carol/ C:/xampp/htdocs/
   ```

3. **Importe o banco de dados:**
   - Acesse o phpMyAdmin (`http://localhost/phpmyadmin`)
   - Crie o banco `carol`
   - Importe as tabelas necessárias

4. **Configure a conexão (se necessário):**
   - Edite `config/database.php` com suas credenciais

5. **Acesse o sistema:**
   ```
   http://localhost/carol/
   ```

---

## 📊 Módulos

### Dashboard (`index.php`)
- 4 cards: Faturamento Total, Prejuízo Total, Vendas, Ticket Médio
- Gráfico de linha: Receita ao longo do tempo (mensal)
- Gráfico de barras: Receita por categoria
- Tabelas: Top 10 produtos mais vendidos e Ranking de maior % de perda
- Gráfico de colunas: 35 produtos com mais perda em %

### CRM (`crm.php`)
- Cards: Clientes ativos, Ticket médio geral, Melhor cliente, Categorias
- Gráfico de barras: Top 10 clientes por ticket médio
- Gráfico de barras: Categorias mais compradas pelos top 10
- Tabela detalhada dos top 10 clientes
- Exportação em PDF

### Vendas (`vendas.php`)
- CRUD completo com formulário modal
- Filtro por produto
- Totalizadores: vendas, receita, custo total, resultado
- Colunas extras: Cotação USD do dia, Custo Total em BRL

### Relatório de Perdas (`relatorio_perdas.php`)
- Abre sem sidebar (otimizado para PDF)
- Cards de resumo: Prejuízo total, produtos com perda, custo e receita
- Tabela completa com todos os produtos em prejuízo
- Ordenado por % de perda (maior → menor)
- Linha de totais no rodapé
- Título com período de datas na impressão

### Lucratividade (`analise_lucratividade.php`)
- Filtros por categoria, produto e status (lucro/prejuízo)
- Tabela resumo e detalhada
- Processamento PHP com busca binária para cotações

### Média por Dia da Semana (`media_dia_semana.php`)
- Análise usando tabela calendário (`app_calendario`)
- Comparação de média correta vs incorreta

---

## 🎨 Paleta de Cores

| Elemento | Cor | Hex |
|---|---|---|
| Primária (azul) | 🔵 | `#1a73a7` |
| Acento (verde) | 🟢 | `#2ecc71` |
| Sidebar | 🔷 | `#0c2d48` |
| Propulsão | 🔵 | `rgba(26, 115, 167)` |
| Eletrônicos | 🟢 | `rgba(46, 204, 113)` |
| Ancoragem | 🟡 | `rgba(243, 156, 18)` |

---

## 📄 Licença

Projeto desenvolvido para uso interno da **NL Náutica**.

---

<p align="center">
  <strong>NL Náutica</strong> — Sistema de Controle de Perdas<br>
  Desenvolvido com PHP + MySQL + Chart.js
</p>
