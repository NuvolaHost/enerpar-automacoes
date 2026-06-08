# =============================================================================
# Instala e inicializa o MySQL no Windows automaticamente, caso ainda não
# exista. Usa o winget (gerenciador de pacotes nativo do Windows 10/11).
#
# Pode ser executado isoladamente:
#   powershell -ExecutionPolicy Bypass -File .\setup\install-mysql.ps1
# =============================================================================

$ErrorActionPreference = 'Stop'

function Write-Ok($texto)    { Write-Host "    OK: $texto" -ForegroundColor Green }
function Write-Aviso($texto) { Write-Host "    ! $texto"   -ForegroundColor Yellow }

function Test-Comando($nome) {
    return [bool](Get-Command $nome -ErrorAction SilentlyContinue)
}

# 1. Já existe um serviço MySQL rodando?
$servico = Get-Service -Name 'MySQL*' -ErrorAction SilentlyContinue | Select-Object -First 1
if ($servico) {
    if ($servico.Status -ne 'Running') {
        Write-Aviso "Serviço $($servico.Name) parado. Iniciando..."
        Start-Service $servico.Name
    }
    Write-Ok "MySQL já instalado e rodando (serviço: $($servico.Name))."
    return
}

# 2. Cliente mysql já existe no PATH mas sem serviço? Apenas avisa.
if (Test-Comando 'mysql') {
    Write-Ok "Cliente 'mysql' encontrado no PATH."
    return
}

# 3. Instalar via winget.
if (-not (Test-Comando 'winget')) {
    Write-Aviso "winget não está disponível nesta máquina."
    Write-Aviso "Instale o MySQL manualmente em https://dev.mysql.com/downloads/installer/"
    Write-Aviso "ou rode 'docker run -e MYSQL_ROOT_PASSWORD= -p 3306:3306 mysql:8' se tiver Docker."
    return
}

Write-Aviso "MySQL não encontrado. Instalando via winget (pode demorar alguns minutos)..."
winget install --id Oracle.MySQL --accept-source-agreements --accept-package-agreements

# 4. Após instalar, tentar localizar e iniciar o serviço.
Start-Sleep -Seconds 5
$servico = Get-Service -Name 'MySQL*' -ErrorAction SilentlyContinue | Select-Object -First 1
if ($servico) {
    if ($servico.Status -ne 'Running') {
        Start-Service $servico.Name
    }
    Write-Ok "MySQL instalado e iniciado (serviço: $($servico.Name))."
} else {
    Write-Aviso "MySQL instalado, mas o serviço não foi detectado automaticamente."
    Write-Aviso "Talvez seja necessário rodar o 'MySQL Installer' uma vez para configurar a senha do root."
}
