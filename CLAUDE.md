# CLAUDE.md

Este arquivo é lido automaticamente pelo Claude Code ao abrir o projeto.

**👉 Antes de programar qualquer coisa, leia o arquivo [AI_INSTRUCTIONS.md](AI_INSTRUCTIONS.md).**
Ele contém as regras obrigatórias deste projeto.

## Regras essenciais (resumo)

- **Toda mudança no banco de dados é uma migration.** Crie um arquivo novo em
  `migrations/NNNN_descricao.sql` e rode `php migrate.php`. Nunca edite uma
  migration já aplicada.
- **PHP puro, sem dependências obrigatórias.** Use a classe `Database::connect()`
  para acessar o MySQL via PDO, sempre com `prepare()`/`execute()`.
- **Credenciais do banco só no `.env`** (local e no servidor cPanel). Os Secrets
  do GitHub guardam só a API do cPanel (deploy). Nunca versione senhas.
- Local: `php migrate.php`. Produção: o push em `main` dispara o deploy no cPanel
  (`.github/workflows/deploy.yml` + `.cpanel.yml`), que publica e roda as
  migrations no servidor. Veja a seção 9 de AI_INSTRUCTIONS.md.

## Comandos

- Subir o site: `php -S localhost:8000 -t public`
- Rodar migrations: `php migrate.php`
- Status das migrations: `php migrate.php status`
- Setup do zero (Windows, instala PHP/MySQL): `powershell -ExecutionPolicy Bypass -File .\setup\setup.ps1`
