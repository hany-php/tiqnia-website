param(
    [switch]$Resume,
    [ValidateRange(0, 7)][int]$From = 0,
    [ValidateRange(0, 7)][int]$Only = 0,
    [switch]$Help
)

$ErrorActionPreference = 'Stop'
$stateFile = 'storage/framework/testing/.check-last-failed-step'

if ($Help) {
    Write-Host @"
Usage: .\scripts\check.ps1 [OPTIONS]

Runs the local 7-step quality gate (steps 1..7 by default).

Options:
  -Resume       Resume from the last failed step saved in storage/framework/testing/
  -From <1-7>   Start from step N and continue through step 7
  -Only <1-7>   Run only step N
  -Help         Show this help message

Steps:
  1  Forbidden files check (.github/workflows, tracked .env)
  2  Laravel Pint style check
  3  Larastan static analysis (level 6)
  4  Pest unit & feature tests
  5  Frontend asset build (Vite + Tailwind)
  6  Playwright E2E + Axe accessibility tests
  7  Composer & npm security audits
"@
    exit 0
}

$startStep = 1
$endStep = 7

if ($Only -gt 0) {
    $startStep = $Only
    $endStep = $Only
} elseif ($From -gt 0) {
    $startStep = $From
} elseif ($Resume) {
    if (Test-Path $stateFile) {
        $saved = (Get-Content -Raw $stateFile).Trim()
        if ($saved -match '^[1-7]$') {
            $startStep = [int]$saved
            Write-Host "Resuming from last failed step [$startStep/7]..." -ForegroundColor Yellow
        }
    } else {
        Write-Host "No previous failed step recorded; starting from [1/7]." -ForegroundColor DarkGray
    }
}

function Should-RunStep([int]$Step) {
    return ($Step -ge $startStep -and $Step -le $endStep)
}

function Test-NativeDocker {
    try {
        $null = docker info --format '{{.ServerVersion}}' 2>$null
        return ($LASTEXITCODE -eq 0)
    } catch {
        return $false
    }
}

$needsDocker = (Should-RunStep 2) -or (Should-RunStep 3) -or (Should-RunStep 4) -or (Should-RunStep 6) -or (Should-RunStep 7)
$useWslDocker = $false
$wslRepoPath = ''
$wslKeepAliveProc = $null

if ($needsDocker) {
    $useWslDocker = -not (Test-NativeDocker)
    if ($useWslDocker) {
        $winPath = (Get-Location).Path -replace '\\', '/'
        if ($winPath -match '^([A-Za-z]):(.*)$') {
            $drive = $Matches[1].ToLower()
            $rest = $Matches[2]
            $wslRepoPath = "/mnt/$drive$rest"
        } else {
            throw "Could not translate working directory to WSL path: $winPath"
        }
        Write-Host "Using Docker Engine inside WSL (Ubuntu-24.04) at $wslRepoPath" -ForegroundColor DarkGray
    }
}

function Invoke-DockerCompose {
    param([Parameter(Mandatory)][string[]]$ComposeArgs)
    if ($useWslDocker) {
        $joined = ($ComposeArgs | ForEach-Object {
            if ($_ -match '\s') { "'$_'" } else { $_ }
        }) -join ' '
        wsl -d Ubuntu-24.04 -- bash -lc "cd '$wslRepoPath' && docker compose $joined"
    } else {
        & docker compose @ComposeArgs
    }
    if ($LASTEXITCODE -ne 0) {
        throw "docker compose $($ComposeArgs -join ' ') failed with exit code $LASTEXITCODE."
    }
}

$currentStep = 0

try {
    if ($useWslDocker) {
        $wslKeepAliveProc = Start-Process -FilePath 'wsl.exe' -ArgumentList @('-d', 'Ubuntu-24.04', '--', 'sleep', '900') -WindowStyle Hidden -PassThru
        Invoke-DockerCompose @('up', '-d')
    }

    if (Should-RunStep 1) {
        $currentStep = 1
        Write-Host "[1/7] Checking forbidden files (.github/workflows, tracked .env)..." -ForegroundColor Cyan
        if (Test-Path ".github/workflows") {
            throw "ERROR: .github/workflows/ is strictly forbidden (ADR-0006)."
        }
        $trackedEnv = git ls-files .env
        if ($trackedEnv) {
            throw "ERROR: .env must never be tracked by Git."
        }
    }

    if (Should-RunStep 2) {
        $currentStep = 2
        Write-Host "[2/7] Running Laravel Pint style check..." -ForegroundColor Cyan
        Invoke-DockerCompose @('exec', '-T', 'app', './vendor/bin/pint', '--test')
    }

    if (Should-RunStep 3) {
        $currentStep = 3
        Write-Host "[3/7] Running Larastan static analysis (level 6)..." -ForegroundColor Cyan
        Invoke-DockerCompose @('exec', '-T', 'app', './vendor/bin/phpstan', 'analyse', '--memory-limit=512M')
    }

    if (Should-RunStep 4) {
        $currentStep = 4
        Write-Host "[4/7] Running Pest unit & feature tests..." -ForegroundColor Cyan
        Invoke-DockerCompose @('exec', '-T', 'app', 'php', 'artisan', 'optimize:clear')
        Invoke-DockerCompose @('exec', '-T', 'app', 'php -d memory_limit=512M ./vendor/bin/pest')
    }

    if (Should-RunStep 5) {
        $currentStep = 5
        Write-Host "[5/7] Building frontend assets (Vite + Tailwind)..." -ForegroundColor Cyan
        npm run build
        if ($LASTEXITCODE -ne 0) { throw "Vite build failed." }
    }

    if (Should-RunStep 6) {
        $currentStep = 6
        Write-Host "[6/7] Running Playwright E2E + Axe accessibility tests..." -ForegroundColor Cyan
        Invoke-DockerCompose @('exec', '-T', 'app', 'php', 'artisan', 'cache:clear')
        npx playwright test
        if ($LASTEXITCODE -ne 0) { throw "Playwright failed." }
    }

    if (Should-RunStep 7) {
        $currentStep = 7
        Write-Host "[7/7] Running Composer & npm security audits..." -ForegroundColor Cyan
        Invoke-DockerCompose @('exec', '-T', 'app', 'composer', 'audit', '--no-interaction')
        npm audit --audit-level=high
        if ($LASTEXITCODE -ne 0) { throw "npm audit failed." }
    }

    $currentStep = 0
    if ($endStep -eq 7 -and (Test-Path $stateFile)) {
        Remove-Item -Force $stateFile -ErrorAction SilentlyContinue
    }

    if ($startStep -eq 1 -and $endStep -eq 7) {
        Write-Host "All local quality gate checks passed!" -ForegroundColor Green
    } else {
        Write-Host "Requested quality gate steps [$startStep..$endStep] passed!" -ForegroundColor Green
    }
} catch {
    if ($currentStep -ge 1 -and $currentStep -le 7) {
        $stateDir = Split-Path -Parent $stateFile
        if (-not (Test-Path $stateDir)) { New-Item -ItemType Directory -Path $stateDir -Force | Out-Null }
        Set-Content -Path $stateFile -Value $currentStep -NoNewline
        Write-Host ""
        Write-Host "FAILED at step [$currentStep/7]." -ForegroundColor Red
        Write-Host "Tip: after fixing, resume from here with: .\scripts\check.ps1 -Resume" -ForegroundColor Yellow
    }
    throw
} finally {
    if ($null -ne $wslKeepAliveProc -and -not $wslKeepAliveProc.HasExited) {
        Stop-Process -Id $wslKeepAliveProc.Id -Force -ErrorAction SilentlyContinue
    }
}
