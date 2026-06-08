# Projeto Base PHP + MySQL (com migrations automáticas)

Um ponto de partida em **PHP puro** com um sistema de **migrations** para MySQL,
pensado para que qualquer pessoa — mesmo sem saber programar — possa construir um
sistema apenas conversando com uma IA de código (Claude Code, Cursor, etc.).

A IA segue as regras descritas em **[AI_INSTRUCTIONS.md](AI_INSTRUCTIONS.md)**:
cada informação nova que precisa ser guardada vira uma *migration*, que é aplicada
automaticamente no banco local e, ao dar `git push`, também no banco de produção
(via deploy no cPanel).

## Começando rápido (Windows)

```powershell
# 1. Instala PHP/MySQL (se faltar), cria o .env, instala hooks e roda migrations
powershell -ExecutionPolicy Bypass -File .\setup\setup.ps1

# 2. Sobe a aplicação
php -S localhost:8000
```

Acesse <http://localhost:8000>.

## Como funciona

| Ambiente | O que acontece no push/pull |
|----------|------------------------------|
| **Local** | `php migrate.php` (e automaticamente via git hook no `git pull`) |
| **Produção (cPanel)** | O push em `main` dispara `.github/workflows/deploy.yml`, que manda o cPanel atualizar o repo e rodar o `.cpanel.yml` — publicando os arquivos e rodando `php migrate.php` no servidor |

### Configuração

**Local**: copie `.env.example` para `.env` e ajuste as credenciais do MySQL.

**Produção (cPanel)**: configure os Secrets da API do cPanel no GitHub
(`CPANEL_HOSTNAME`, `CPANEL_USERNAME`, `CPANEL_TOKEN`, `CPANEL_REPO_ROOT`), ajuste
o usuário no `.cpanel.yml` e crie um `.env` no servidor com as credenciais do
MySQL de produção. Passo a passo completo na seção 9 de
[AI_INSTRUCTIONS.md](AI_INSTRUCTIONS.md).

## Estrutura

```
index.php          -> página inicial (hello world) + status do banco
.htaccess          -> bloqueia o acesso web a .env, src/, migrations/, migrate.php
src/               -> Env, Database (conexão PDO) e bootstrap
migrations/        -> arquivos .sql numerados (a estrutura do banco)
migrate.php        -> aplica as migrations pendentes
setup/             -> scripts de instalação automática (Windows)
.cpanel.yml        -> tarefas de deploy executadas no servidor cPanel
.github/workflows/ -> deploy.yml dispara o deploy no cPanel a cada push
```

## Migrations

```powershell
php migrate.php          # aplica as pendentes (cria o banco se não existir)
php migrate.php status   # lista aplicadas e pendentes
```

Crie novas migrations como `migrations/0002_descricao.sql`. **Nunca edite uma
migration já aplicada** — sempre crie uma nova.
