# dpms — Guia de Instalação Local com Docker

## Requisitos

- **Docker Desktop** instalado e rodando em modo Linux Containers
- **WSL 2** habilitado (Windows)
- Git

## Visão Geral dos Serviços

| Serviço | Descrição | Porta externa (host) |
|---------|-----------|----------------------|
| `app`   | PHP 8.3 FPM + Node.js 22 + Composer | 8001 (Laravel), 5174 (Vite) |
| `db`    | MySQL 8.0 | 3308 |
| `redis` | Redis (cache / fila) | — |

> As portas externas podem ser alteradas via variáveis de ambiente no `.env`
> (`APP_FORWARD_PORT`, `VITE_FORWARD_PORT`, `DB_FORWARD_PORT`).

---

## Passo a Passo

### 1. Clonar o repositório

```bash
git clone <url-do-repositorio> dpms
cd dpms
```

### 2. Copiar o arquivo de ambiente

```bash
copy .env.example .env
```

Ou, se o `.env` já existir no repositório, pule este passo.

### 3. Configurar o `.env`

Verifique se o bloco de banco de dados está assim:

```env
DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=dpms
DB_USERNAME=dpms
DB_PASSWORD=dpms
```

> **Importante:** `DB_HOST=db` e `DB_PORT=3306` são os valores **internos do Docker**
> (nome do serviço e porta do container). **Não altere** para `localhost` ou para a
> porta externa (3308).

Confirme também as configurações do Redis:

```env
REDIS_CLIENT=phpredis
REDIS_HOST=redis
REDIS_PASSWORD=null
REDIS_PORT=6379
```

E a URL da aplicação:

```env
APP_URL=http://localhost:8001
```

### 4. Subir os containers

```bash
docker compose -f docker-compose.local.yml up -d --build
```

A flag `--build` garante que a imagem será construída na primeira vez.
Nas próximas vezes, basta:

```bash
docker compose -f docker-compose.local.yml up -d
```

### 5. Gerar a chave da aplicação

```bash
docker compose -f docker-compose.local.yml exec app php artisan key:generate
```

### 6. Instalar as dependências PHP

```bash
docker compose -f docker-compose.local.yml exec app composer install
```

### 7. Instalar as dependências Node.js

```bash
docker compose -f docker-compose.local.yml exec app npm install
```

### 8. Executar as migrations

```bash
docker compose -f docker-compose.local.yml exec app php artisan migrate
```

### 9. Rodar o servidor de desenvolvimento

Abra dois terminais e execute em cada um:

**Terminal 1 — Laravel (backend):**

```bash
docker compose -f docker-compose.local.yml exec app php artisan serve --host=0.0.0.0 --port=8001
```

**Terminal 2 — Vite (frontend com hot-reload):**

```bash
docker compose -f docker-compose.local.yml exec app npm run dev -- --host 0.0.0.0
```

Ou, se preferir rodar tudo em um único comando:

```bash
docker compose -f docker-compose.local.yml exec app sh -c "php artisan serve --host=0.0.0.0 --port=8001 & npm run dev -- --host 0.0.0.0"
```

### 10. Acessar a aplicação

- **Aplicação:** [http://localhost:8001](http://localhost:8001)
- **Vite HMR:** automático via [http://localhost:5174](http://localhost:5174)

---

## Comandos Úteis

| Ação | Comando |
|------|---------|
| Parar os containers | `docker compose -f docker-compose.local.yml down` |
| Ver logs | `docker compose -f docker-compose.local.yml logs -f` |
| Logs de um serviço | `docker compose -f docker-compose.local.yml logs -f app` |
| Rodar migrations | `docker compose -f docker-compose.local.yml exec app php artisan migrate` |
| Rodar migrations + seeders | `docker compose -f docker-compose.local.yml exec app php artisan migrate --seed` |
| Limpar cache | `docker compose -f docker-compose.local.yml exec app php artisan optimize:clear` |
| Rodar testes | `docker compose -f docker-compose.local.yml exec app php artisan test` |
| Acessar bash do container | `docker compose -f docker-compose.local.yml exec app bash` |
| Rebuild da imagem | `docker compose -f docker-compose.local.yml up -d --build` |
| Rodar Pint (lint PHP) | `docker compose -f docker-compose.local.yml exec app ./vendor/bin/pint --test` |
| Rodar PHPStan | `docker compose -f docker-compose.local.yml exec app ./vendor/bin/phpstan analyse` |

---

## Conectar ao MySQL a partir do host

Use qualquer cliente (DBeaver, MySQL Workbench, TablePlus etc.) com:

| Parâmetro | Valor |
|-----------|-------|
| Host | `localhost` |
| Porta | `3308` |
| Usuário | `dpms` |
| Senha | `dpms` |
| Banco | `dpms` |

> Para acesso root, use usuário `root` e senha `dpms`.

---

## Solução de Problemas

### Porta já em uso

Se ao subir os containers houver erro de porta já alocada:

```
Bind for 0.0.0.0:XXXX failed: port is already allocated
```

Verifique o que está usando a porta:

```powershell
netstat -ano | findstr :XXXX
```

Então altere a porta externa no `.env`:

```env
APP_FORWARD_PORT=8002
VITE_FORWARD_PORT=5175
DB_FORWARD_PORT=3309
```

### Docker Desktop não conecta (pipe error)

```
open //./pipe/dockerDesktopLinuxEngine: The system cannot find the file specified
```

- Certifique-se de que o **Docker Desktop** está aberto e em modo **Linux Containers**.
- Reinicie o Docker Desktop pelo ícone na bandeja do sistema.

### Permissão negada em `storage/` ou `bootstrap/cache/`

```bash
docker compose -f docker-compose.local.yml exec app chmod -R 777 storage bootstrap/cache
```

### Erro de conexão com o banco

- Confirme que o container `db` está rodando: `docker compose -f docker-compose.local.yml ps`
- Confirme que `DB_HOST=db` no `.env` (não `localhost`)
- Aguarde alguns segundos após subir — o MySQL demora para ficar pronto

---

## Estrutura dos Arquivos Docker

```
dpms/
├── Dockerfile                  # Imagem PHP 8.3 FPM + Node.js 22
├── docker-compose.local.yml    # Orquestração dos serviços (app, db, redis)
└── .env                        # Variáveis de ambiente (DB, Redis, portas)
```
