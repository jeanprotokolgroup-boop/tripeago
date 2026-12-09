<#
.SYNOPSIS
    TripeaGo — Arranque Unificado en Una Sola Instrucción (Windows PowerShell + Docker Desktop)
.EXAMPLE
    .\up.ps1
    .\up.ps1 -Verify
    .\up.ps1 -Down
#>
param(
    [switch]$Verify,
    [switch]$Down
)

$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot

if (-not (Get-Command docker -ErrorAction SilentlyContinue)) {
    Write-Error "Docker Desktop no está instalado o no está en el PATH. Instálalo o ejecuta 'bash up.sh' en Ubuntu 24.04 LTS / WSL2."
    exit 1
}

# Verificar que el motor de Docker Desktop esté encendido; si no, arrancarlo automáticamente
function Ensure-DockerRunning {
    docker info *> $null
    if ($LASTEXITCODE -eq 0) { return }

    $dockerDesktop = "C:\Program Files\Docker\Docker\Docker Desktop.exe"
    if (Test-Path $dockerDesktop) {
        Write-Host "Docker Desktop está cerrado. Iniciándolo automáticamente..." -ForegroundColor Yellow
        Start-Process $dockerDesktop
    } else {
        Write-Host "Docker Engine no responde. Abre Docker Desktop manualmente..." -ForegroundColor Yellow
    }

    for ($i = 1; $i -le 45; $i++) {
        Start-Sleep -Seconds 2
        docker info *> $null
        if ($LASTEXITCODE -eq 0) {
            Write-Host "[OK] Docker Desktop listo." -ForegroundColor Green
            return
        }
        Write-Host "." -NoNewline
    }
    Write-Host ""
    Write-Error "Docker Desktop no respondió a tiempo. Ábrelo desde el menú Inicio, espera a que diga 'Engine running' y vuelve a ejecutar .\up.ps1"
    exit 1
}

Ensure-DockerRunning

if ($Down) {
    docker compose down
    Write-Host "=== Servicios TripeaGo detenidos ===" -ForegroundColor Yellow
    exit 0
}

if (-not (Test-Path ".env")) {
    Copy-Item ".env.example" ".env"
    Write-Host "[OK] Archivo .env creado desde .env.example" -ForegroundColor Cyan
}

Write-Host "=== Levantando TripeaGo completo (PostgreSQL 18, Redis 8.12.0, Node 26, Python 3.14, Laravel 13) ===" -ForegroundColor Cyan
docker compose up -d --build
if ($LASTEXITCODE -ne 0) {
    Write-Error "docker compose up falló (código $LASTEXITCODE). Revisa el mensaje anterior."
    exit $LASTEXITCODE
}

function Wait-Health($Name, $Url) {
    for ($i = 1; $i -le 45; $i++) {
        try {
            $resp = Invoke-WebRequest -Uri $Url -TimeoutSec 2 -UseBasicParsing
            if ($resp.StatusCode -eq 200) {
                Write-Host "[OK] $Name disponible en $Url" -ForegroundColor Green
                return
            }
        } catch {}
        Start-Sleep -Seconds 2
    }
    Write-Warning "$Name tardó más de lo esperado en responder ($Url)"
}

Wait-Health "API Laravel Auth (:8100)" "http://127.0.0.1:8100/health"
Wait-Health "API Node (:3001)" "http://127.0.0.1:3001/health"
Wait-Health "API Python (:8001)" "http://127.0.0.1:8001/health"
Wait-Health "Web Laravel (:8000)" "http://127.0.0.1:8000/health"

if ($Verify) {
    if (Get-Command bash -ErrorAction SilentlyContinue) {
        bash scripts/verify-platform.sh
    } else {
        Write-Warning "Git Bash/WSL no encontrado para ejecutar scripts/verify-platform.sh; usa Postman con postman/TripeaGo.postman_collection.json."
    }
}

Write-Host ""
Write-Host "==================================================================" -ForegroundColor Cyan
Write-Host " TripeaGo está LISTO" -ForegroundColor Green
Write-Host "  Web Laravel : http://localhost:8000"
Write-Host "  API Auth    : http://localhost:8100/health"
Write-Host "  API Node    : http://localhost:3001/health"
Write-Host "  API Python  : http://localhost:8001/docs"
Write-Host "  Cuentas seed (clave: TripeaGo2026!):"
Write-Host "    pasajero@tripeago.ve | conductor@tripeago.ve | admin@tripeago.ve"
Write-Host "==================================================================" -ForegroundColor Cyan
