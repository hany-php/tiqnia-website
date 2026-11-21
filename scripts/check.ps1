$ErrorActionPreference = 'Stop'

function Test-NativeDocker {
    try {
        $null = docker info --format '{{.ServerVersion}}' 2>$null
        return ($LASTEXITCODE -eq 0)
    } catch {
        return $false
    }
}

$useWslDocker = -not (Test-NativeDocker)
$wslRepoPath = ''
$keepAliveTag = "tiqnia_keepalive_$([System.Guid]::NewGuid().ToString('N'))"
$keepAlivePidFile = "/tmp/$keepAliveTag.pid"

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

try {
    if ($useWslDocker) {
        wsl -d Ubuntu-24.04 -- bash -lc "nohup sleep 600 </dev/null >/dev/null 2>&1 & echo `$! > '$keepAlivePidFile'"
        Invoke-DockerCompose @('up', '-d')
    }

    Write-Host "[1/7] Checking forbidden files (.github/workflows, tracked .env)..." -ForegroundColor Cyan
    if (Test-Path ".github/workflows") {
        throw "ERROR: .github/workflows/ is strictly forbidden (ADR-0006)."
    }
    $trackedEnv = git ls-files .env
    if ($trackedEnv) {
        throw "ERROR: .env must never be tracked by Git."
    }

    Write-Host "[2/7] Running Laravel Pint style check..." -ForegroundColor Cyan
    Invoke-DockerCompose @('exec', '-T', 'app', './vendor/bin/pint', '--test')

    Write-Host "[3/7] Running Larastan static analysis (level 6)..." -ForegroundColor Cyan
    Invoke-DockerCompose @('exec', '-T', 'app', './vendor/bin/phpstan', 'analyse', '--memory-limit=512M')

    Write-Host "[4/7] Running Pest unit & feature tests..." -ForegroundColor Cyan
    Invoke-DockerCompose @('exec', '-T', 'app', './vendor/bin/pest')

    Write-Host "[5/7] Building frontend assets (Vite + Tailwind)..." -ForegroundColor Cyan
    npm run build
    if ($LASTEXITCODE -ne 0) { throw "Vite build failed." }

    Write-Host "[6/7] Running Playwright E2E + Axe accessibility tests..." -ForegroundColor Cyan
    Invoke-DockerCompose @('exec', '-T', 'app', 'php', 'artisan', 'cache:clear')
    npx playwright test
    if ($LASTEXITCODE -ne 0) { throw "Playwright failed." }

    Write-Host "[7/7] Running Composer & npm security audits..." -ForegroundColor Cyan
    Invoke-DockerCompose @('exec', '-T', 'app', 'composer', 'audit', '--no-interaction')
    npm audit --audit-level=high
    if ($LASTEXITCODE -ne 0) { throw "npm audit failed." }

    Write-Host "All local quality gate checks passed!" -ForegroundColor Green
} finally {
    if ($useWslDocker) {
        wsl -d Ubuntu-24.04 -- bash -lc "if [ -f '$keepAlivePidFile' ]; then kill `$(cat '$keepAlivePidFile') 2>/dev/null || true; rm -f '$keepAlivePidFile'; fi"
    }
}
