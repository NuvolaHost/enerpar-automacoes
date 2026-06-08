# Instruções para a IA de código (LEIA ANTES DE PROGRAMAR)

> Este documento é o **manual de regras** que qualquer assistente de IA
> (Claude Code, Cursor, Copilot, etc.) deve seguir ao trabalhar neste projeto.
> O objetivo é permitir que uma pessoa **sem conhecimento de programação**
> apenas descreva o que quer, e a IA construa o sistema e **guarde os dados
> em um banco MySQL** com segurança e de forma automática.

---

## 1. O que é este projeto

Um projeto base em **PHP puro** (sem frameworks, sem dependências obrigatórias)
com um sistema de **migrations** para MySQL. As migrations versionam a estrutura
do banco: cada mudança no banco (nova tabela, novo campo, novo índice) vira um
arquivo `.sql` numerado dentro da pasta `migrations/`.

Estrutura:

```
.
├── index.php               # Página inicial (hello world) + status do banco
├── .htaccess               # Bloqueia o acesso web a .env, src/, migrations/, migrate.php
├── src/
│   ├── bootstrap.php        # Carrega .env e as classes
│   ├── Env.php              # Leitor do arquivo .env
│   └── Database.php         # Conexão PDO com o MySQL
├── migrations/              # Arquivos .sql numerados (a estrutura do banco)
│   └── 0001_exemplo_create_clientes.sql
├── migrate.php              # Roda as migrations pendentes
├── setup/                   # Scripts de instalação automática (Windows)
├── .github/workflows/       # Action de deploy para o cPanel
├── .cpanel.yml              # Tarefas de deploy executadas no servidor cPanel
├── .env.example             # Modelo de configuração
└── AI_INSTRUCTIONS.md       # (este arquivo)
```

> **Tudo numa pasta só:** `index.php`, `src/`, `migrations/` e `migrate.php` ficam
> no mesmo diretório (tanto no local quanto no servidor cPanel). Por isso o
> `.htaccess` é essencial — ele impede que o navegador acesse o `.env` (senhas)
> e o código-fonte.

---

## 2. REGRA DE OURO: toda mudança no banco é uma migration

Sempre que o usuário pedir algo que precise **guardar uma informação nova**
(ex.: "quero cadastrar fornecedores", "preciso salvar o telefone do cliente",
"adiciona uma data de vencimento"), você **DEVE**:

1. **Criar um novo arquivo** em `migrations/` com o próximo número na sequência.
   - Formato do nome: `NNNN_descricao_curta.sql` (ex.: `0002_create_fornecedores.sql`,
     `0003_add_telefone_em_clientes.sql`).
   - Use 4 dígitos com zero à esquerda e mantenha a ordem crescente.
2. **Escrever o SQL** da mudança dentro do arquivo (veja o padrão no item 4).
3. **Rodar o migrador** imediatamente em ambiente local:
   ```
   php migrate.php
   ```
4. Confirmar que rodou sem erro antes de seguir.

### NUNCA faça isto:

- ❌ **Nunca edite uma migration que já foi aplicada.** Se precisar corrigir algo,
  crie uma **nova** migration. Editar uma antiga quebra o histórico e o banco em
  produção fica diferente do local.
- ❌ Nunca apague arquivos de `migrations/` que já rodaram.
- ❌ Nunca escreva `DROP DATABASE`, `DROP TABLE` sem o usuário pedir explicitamente
  e entender a consequência (perda de dados).
- ❌ Nunca coloque senhas ou credenciais reais no código ou em arquivos versionados.
  As credenciais do **banco** vivem no `.env` (local e no servidor cPanel). Os
  **Secrets** do GitHub guardam apenas as credenciais da **API do cPanel** (deploy).

---

## 3. Fluxo de trabalho completo (passo a passo)

Quando o usuário pedir uma funcionalidade que envolve dados:

1. **Pense no dado**: que tabela/campo é necessário?
2. **Crie a migration** (`migrations/NNNN_....sql`).
3. **Rode** `php migrate.php` localmente e confirme o sucesso.
4. **Escreva o código PHP** que usa esse dado (use a classe `Database::connect()`
   para obter o PDO e fazer as consultas — veja o exemplo no item 6).
5. **Teste** rodando `php -S localhost:8000`.
6. Quando estiver tudo certo, **faça commit e push**. O push dispara o **deploy
   para o cPanel**, que publica os arquivos e roda as mesmas migrations no banco
   de produção automaticamente.

Resumo do que é automático:
- **Local**: `php migrate.php` (e os git hooks rodam sozinhos no `git pull`).
- **Produção (cPanel)**: o push para `main` dispara `.github/workflows/deploy.yml`,
  que chama a API do cPanel; o cPanel faz `git pull` e executa o `.cpanel.yml`,
  que copia os arquivos e roda `php migrate.php` no servidor. Veja a seção 9.

---

## 4. Padrão para escrever uma migration

Cada migration deve ser **idempotente quando possível** (segura para rodar de novo)
e conter apenas comandos SQL.

Criar tabela:

```sql
CREATE TABLE IF NOT EXISTS `fornecedores` (
    `id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nome`      VARCHAR(150) NOT NULL,
    `cnpj`      VARCHAR(20)  NULL,
    `criado_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

Adicionar uma coluna a uma tabela existente:

```sql
ALTER TABLE `clientes` ADD COLUMN `telefone` VARCHAR(20) NULL AFTER `email`;
```

Regras de estilo:
- Sempre `utf8mb4` / `InnoDB`.
- Sempre uma coluna `id` com `AUTO_INCREMENT` como chave primária.
- Datas de criação: `criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP`.
- Pode colocar vários comandos no mesmo arquivo (separados por `;`).

---

## 5. Configuração do banco (.env)

As credenciais ficam no arquivo `.env` (criado a partir de `.env.example`):

```
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=app
DB_USER=root
DB_PASS=
```

- Em **local**, o migrador **cria o banco automaticamente** se ele não existir.
- Em **produção (cPanel)**, esses valores ficam em um arquivo `.env` no servidor
  (com as credenciais do MySQL do cPanel), criado uma única vez pelo Gerenciador
  de Arquivos. Esse `.env` não vem do git. Veja a seção 9.

### Primeira vez do usuário (só existe `.env.example`, não existe `.env`)

Se você perceber que **existe apenas o `.env.example` e o `.env` ainda não foi
criado**, isto é a primeira configuração do usuário. Faça automaticamente, sem
pedir para ele digitar comandos:

1. **Crie o `.env`** copiando o `.env.example`.
2. **Defina uma senha padrão** para o MySQL. Use:
   ```
   DB_PASS=enerpar_local_2024
   ```
   (qualquer senha fixa serve, desde que seja a mesma nos dois lugares do passo 3).
3. **Configure o MySQL com essa mesma senha** para o usuário `root`. Conecte no
   servidor (sem selecionar banco) e rode:
   ```sql
   ALTER USER 'root'@'localhost' IDENTIFIED BY 'enerpar_local_2024';
   FLUSH PRIVILEGES;
   ```
   - No Windows isso pode ser feito via cliente `mysql` ou pelo script
     `setup/setup.ps1`. Se o `root` ainda não tiver senha, conecte com senha
     vazia e rode o `ALTER USER` acima.
   - Se o `root` já tiver outra senha que você não conhece, **não force** —
     pergunte a senha atual ao usuário e apenas preencha o `.env` com ela.
4. **Preencha o `.env`** com host/porta/banco padrão e a senha definida:
   ```
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=app
   DB_USER=root
   DB_PASS=enerpar_local_2024
   ```
5. Rode `php migrate.php` para criar o banco e aplicar as migrations.

> O `.env` está no `.gitignore`, então essa senha local **nunca vai para o
> GitHub**. Em produção, o `.env` fica no servidor cPanel (veja a seção 9).

### Se o usuário não tiver MySQL instalado

Rode o setup automático (Windows):

```
powershell -ExecutionPolicy Bypass -File .\setup\setup.ps1
```

Esse script verifica/instala PHP e MySQL (via `winget`), cria o `.env`,
instala os git hooks e roda as migrations. Se `winget` não existir, oriente
o usuário a instalar o MySQL pelo instalador oficial ou via Docker
(`docker run -e MYSQL_ROOT_PASSWORD= -p 3306:3306 mysql:8`).

---

## 6. Como ler e gravar dados no código PHP

Use a classe `Database`:

```php
<?php
require __DIR__ . '/../src/bootstrap.php';

$pdo = Database::connect();

// Inserir (sempre com prepared statements — nunca concatene valores na SQL):
$stmt = $pdo->prepare('INSERT INTO clientes (nome, email) VALUES (:nome, :email)');
$stmt->execute(['nome' => 'Maria', 'email' => 'maria@exemplo.com']);

// Consultar:
$clientes = $pdo->query('SELECT * FROM clientes ORDER BY id DESC')->fetchAll();
```

**Segurança**: sempre use `prepare()` + `execute()` com parâmetros nomeados para
evitar SQL injection. Nunca monte SQL concatenando dados do usuário.

---

## 7. Comandos úteis (cheat sheet)

| Ação | Comando |
|------|---------|
| Setup completo (Windows) | `powershell -ExecutionPolicy Bypass -File .\setup\setup.ps1` |
| Rodar migrations pendentes | `php migrate.php` |
| Ver status das migrations | `php migrate.php status` |
| Subir o site local | `php -S localhost:8000` |
| Instalar só o MySQL | `powershell -ExecutionPolicy Bypass -File .\setup\install-mysql.ps1` |

---

## 8. Checklist antes de finalizar qualquer tarefa com dados

- [ ] Criei uma migration nova (não editei uma antiga)?
- [ ] Rodei `php migrate.php` sem erro?
- [ ] O código usa `prepare()`/`execute()` (sem SQL injection)?
- [ ] Nenhuma senha foi escrita em arquivo versionado?
- [ ] Fiz commit + push para disparar o deploy + migration em produção?

---

## 9. Deploy automático para o cPanel

O push para a branch `main` publica o site no cPanel **e** roda as migrations no
banco de produção, sem ninguém precisar acessar o servidor manualmente.

Como funciona (dois arquivos trabalhando juntos):

1. **`.github/workflows/deploy.yml`** (roda no GitHub): a cada push em `main`,
   chama a API do cPanel e manda o cPanel atualizar o repositório (`git pull`).
2. **`.cpanel.yml`** (roda DENTRO do servidor cPanel): copia os arquivos para os
   lugares certos e executa `php migrate.php` no banco de produção.

Layout no servidor (o `.cpanel.yml` cuida disso) — tudo na mesma pasta:

```
/home/enerparbr/automacoes.enerpar.com.br/   <- document root do subdomínio
├── .env          <- credenciais do MySQL de PRODUÇÃO (criado 1x, fora do git)
├── .htaccess     <- bloqueia acesso web a .env, src/, migrations/, migrate.php
├── index.php     <- a única página servida ao navegador
├── src/
├── migrations/
└── migrate.php
```

> Site publicado em **https://automacoes.enerpar.com.br**. O `DEPLOYPATH` no
> `.cpanel.yml` aponta para o document root desse subdomínio — crie o subdomínio
> no cPanel antes do primeiro deploy e confirme que o caminho bate. Como tudo
> fica na pasta pública, o `.htaccess` é o que protege o `.env` e o código.

### Configuração inicial (feita uma única vez)

No **GitHub** (Settings → Secrets and variables → Actions), crie os secrets da
API do cPanel:

| Secret | O que é |
|--------|---------|
| `CPANEL_HOSTNAME` | URL do cPanel, ex.: `https://servidor:2083` |
| `CPANEL_USERNAME` | usuário do cPanel |
| `CPANEL_TOKEN` | token criado em cPanel → *Manage API Tokens* |
| `CPANEL_REPO_ROOT` | caminho do repo no cPanel, ex.: `/home/usuario/repositories/enerpar-automacoes` |

No **cPanel**:
- Em *Git Version Control*, clone/registre este repositório.
- No arquivo `.cpanel.yml`, troque `SEU_USUARIO_CPANEL` pelo usuário real.
- Pelo *Gerenciador de Arquivos*, crie `/home/USUARIO/.env` com as credenciais
  do MySQL de produção (mesmas chaves do `.env.example`).
- Garanta que o caminho do PHP no `.cpanel.yml` (`/usr/local/bin/php`) existe;
  se for outro, ajuste.

> Importante: `.cpanel.yml` roda no servidor e **não enxerga os secrets do
> GitHub** — por isso os caminhos nele são literais e as credenciais do banco
> ficam no `.env` do servidor.
