# Dashboard de Eficiência de Produção — Planta A | LG Electronics

Dashboard para visualização da eficiência de produção da Planta A da LG Electronics durante o mês de janeiro de 2026, com filtro por linha de produto.

---

## Tecnologias

- **PHP** 8.4
- **Laravel** 13
- **MySQL** 8
- **Tailwind CSS** 4
- **Vite** 8

---

## Como rodar localmente

### Com Docker (recomendado — não requer MySQL instalado)

**Pré-requisitos:** Docker e Docker Compose instalados.

```bash
# 1. Clone o repositório
git clone <url-do-repositorio>
cd lg-desafio-tecnico

# 2. Configure o ambiente para Docker
cp .env.docker.example .env.docker
# Gere a APP_KEY
php artisan key:generate --env=docker

# 3. Suba os containers
docker compose up -d --build

# 4. Execute as migrations e popule o banco
docker compose exec app php artisan migrate --seed

# 5. Acesse no navegador
# http://localhost:8000
```

Para encerrar:
```bash
docker compose down
```

---

### Sem Docker (MySQL local)

**Pré-requisitos:** PHP 8.4, Composer, Node.js e MySQL 8 instalados.

```bash
# 1. Clone o repositório
git clone <url-do-repositorio>
cd lg-desafio-tecnico

# 2. Instale as dependências
composer install
npm install

# 3. Configure o ambiente
cp .env.example .env
php artisan key:generate

# 4. Crie o banco de dados no MySQL
# mysql -u root -p -e "CREATE DATABASE lg_desafio_tecnico;"

# 5. Ajuste as credenciais no .env
# DB_HOST=127.0.0.1
# DB_DATABASE=lg_desafio_tecnico
# DB_USERNAME=root
# DB_PASSWORD=sua_senha

# 6. Execute as migrations e popule o banco
php artisan migrate --seed

# 7. Compile os assets e inicie o servidor
npm run build
php artisan serve

# 8. Acesse no navegador
# http://localhost:8000
```

---

### Rodando os testes

```bash
php artisan test --compact
```

---

## Estrutura da tabela

### `produtividades`

| Coluna               | Tipo                                                                 | Descrição                          |
|----------------------|----------------------------------------------------------------------|------------------------------------|
| `id`                 | BIGINT UNSIGNED — PK, auto increment                                 | Identificador único                |
| `linha_produto`      | ENUM('Geladeira', 'Máquina de Lavar', 'TV', 'Ar-Condicionado')      | Linha de produção                  |
| `data_producao`      | DATE                                                                 | Data do registro de produção       |
| `quantidade_produzida`| INT UNSIGNED                                                        | Total de unidades produzidas       |
| `quantidade_defeitos` | INT UNSIGNED                                                        | Total de unidades com defeito      |
| `created_at`         | TIMESTAMP                                                            | Criado em                          |
| `updated_at`         | TIMESTAMP                                                            | Atualizado em                      |

**Cálculo de eficiência:**
```
eficiência (%) = (quantidade_produzida - quantidade_defeitos) / quantidade_produzida × 100
```

---

## Dados de exemplo (INSERT)

```sql
INSERT INTO produtividades (linha_produto, data_producao, quantidade_produzida, quantidade_defeitos, created_at, updated_at) VALUES
('Geladeira',        '2026-01-01', 850,  42,  NOW(), NOW()),
('Geladeira',        '2026-01-02', 920,  18,  NOW(), NOW()),
('Geladeira',        '2026-01-03', 780,  65,  NOW(), NOW()),
('Máquina de Lavar', '2026-01-01', 610,  30,  NOW(), NOW()),
('Máquina de Lavar', '2026-01-02', 540,  55,  NOW(), NOW()),
('Máquina de Lavar', '2026-01-03', 700,  21,  NOW(), NOW()),
('TV',               '2026-01-01', 990,  10,  NOW(), NOW()),
('TV',               '2026-01-02', 875,  38,  NOW(), NOW()),
('TV',               '2026-01-03', 1000, 5,   NOW(), NOW()),
('Ar-Condicionado',  '2026-01-01', 430,  60,  NOW(), NOW()),
('Ar-Condicionado',  '2026-01-02', 510,  25,  NOW(), NOW()),
('Ar-Condicionado',  '2026-01-03', 480,  44,  NOW(), NOW());
```

> O seeder gera automaticamente 124 registros (31 dias × 4 linhas) ao rodar `php artisan migrate --seed`.

---

## Funcionalidades

- **Dashboard geral** — exibe eficiência de todas as linhas de produção com totais globais
- **Filtro por linha** — filtra a tabela por Geladeira, Máquina de Lavar, TV ou Ar-Condicionado
- **Cards de resumo** — total produzido, total de defeitos e eficiência geral (sempre com base em todas as linhas)
- **Indicador visual** — barra de progresso e cor da eficiência: verde ≥ 95%, amarelo 85–95%, vermelho < 85%
