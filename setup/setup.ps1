# =============================================================================
# Setup automático do ambiente local (Windows).
#
# O que este script faz:
#   1. Verifica se o PHP está instalado (instala via winget se faltar).
#   2. Verifica se o MySQL está instalado/rodando (instala via winget se faltar).
#   3. Cria o arquivo .env a partir do .env.example (se ainda não existir).
#   4. Instala os git hooks (para rodar migrations automaticamente no pull).
#   5. Roda as migrations.
#
# Como usar (no PowerShell, dentro da pasta do projeto):
#   powershell -ExecutionPolicy Bypass -File .\setup\setup.ps1
# =============================================================================

$ErrorActionPreference = 'Stop'
$raiz = Split-Path -Parent $PSScriptRoot

function Write-Passo($texto) { Write-Host "`n==> $texto" -ForegroundColor Cyan }
function Write-Ok($texto)    { Write-Host "    OK: $texto" -ForegroundColor Green }
function Write-Aviso($texto) { Write-Host "    ! $texto"   -ForegroundColor Yellow }

function Test-Comando($nome) {
    return [bool](Get-Command $nome -ErrorAction SilentlyContinue)
}

# -----------------------------------------------------------------------------
# 1. PHP
# -----------------------------------------------------------------------------
Write-Passo "Verificando PHP..."
if (Test-Comando 'php') {
    Write-Ok "PHP encontrado: $((php -v | Select-Object -First 1))"
} else {
    Write-Aviso "PHP não encontrado. Instalando via winget..."
    winget install --id PHP.PHP.8.2 --accept-source-agreements --accept-package-agreements
    Write-Aviso "Pode ser necessário reabrir o terminal para o PHP entrar no PATH."
}

# -----------------------------------------------------------------------------
# 2. MySQL
# -----------------------------------------------------------------------------
Write-Passo "Verificando MySQL..."
& "$PSScriptRoot\install-mysql.ps1"

# -----------------------------------------------------------------------------
# 3. Arquivo .env
# -----------------------------------------------------------------------------
Write-Passo "Verificando arquivo .env..."
$envPath = Join-Path $raiz '.env'
$envExemplo = Join-Path $raiz '.env.example'
if (Test-Path $envPath) {
    Write-Ok ".env já existe."
} else {
    Copy-Item $envExemplo $envPath
    Write-Ok ".env criado a partir do .env.example. Ajuste a senha do MySQL se necessário."
}

# -----------------------------------------------------------------------------
# 4. Git hooks (roda migrations automaticamente ao dar 'git pull')
# -----------------------------------------------------------------------------
Write-Passo "Instalando git hooks..."
$hooksOrigem = Join-Path $raiz 'setup\git-hooks'
$hooksDestino = Join-Path $raiz '.git\hooks'
if (Test-Path $hooksDestino) {
    Get-ChildItem $hooksOrigem -File | ForEach-Object {
        Copy-Item $_.FullName (Join-Path $hooksDestino $_.Name) -Force
    }
    Write-Ok "Hooks instalados (post-merge / post-checkout)."
} else {
    Write-Aviso "Pasta .git/hooks não encontrada (este projeto é um repositório git?)."
}

# -----------------------------------------------------------------------------
# 5. Migrations
# -----------------------------------------------------------------------------
Write-Passo "Rodando migrations..."
Push-Location $raiz
try {
    php migrate.php
} finally {
    Pop-Location
}

Write-Host "`nSetup concluído! Rode a aplicação com:" -ForegroundColor Green
Write-Host "    php -S localhost:8000 -t public" -ForegroundColor White
