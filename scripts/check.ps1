param(
    [switch]$Full,
    [switch]$Resume,
    [ValidateRange(0, 7)][int]$From = 0,
    [ValidateRange(0, 7)][int]$Only = 0,
    [switch]$MarkPassed,
    [switch]$Help
)

$ErrorActionPreference = 'Stop'
$failedStateFile = 'storage/framework/testing/.check-last-failed-step'
$passedStateFile = 'storage/framework/testing/.check-last-passed'
$smartTtlSeconds = if ($env:CHECK_SMART_TTL -and $env:CHECK_SMART_TTL -match '^\d+$') { [int]$env:CHECK_SMART_TTL } else { 86400 }

if ($Help) {
    Write-Host @"
Usage: .\scripts\check.ps1 [OPTIONS]

Runs the local 7-step quality gate.
When a full check passed within the last 24 hours, Smart Incremental Mode runs
automatically and only checks files added or modified since that passed baseline.

Options:
  -Full         Force a full 7-step check across the entire repository
  -Resume       Resume from the last failed step
  -From <1-7>   Start from step N and continue through step 7
  -Only <1-7>   Run only step N
  -MarkPassed   Record the current Git HEAD as a passed baseline for Smart Mode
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

function Invoke-GitLines([string[]]$GitArgs) {
    $prev = $ErrorActionPreference
    $ErrorActionPreference = 'Continue'
    try {
        $out = & git -c core.autocrlf=false @GitArgs 2>$null
        return @($out)
    } finally {
        $ErrorActionPreference = $prev
    }
}

function Save-PassedBaseline {
    $sha = ((Invoke-GitLines @('rev-parse', 'HEAD')) | Out-String).Trim()
    if ($sha) {
        $dir = Split-Path -Parent $passedStateFile
        if (-not (Test-Path $dir)) { New-Item -ItemType Directory -Path $dir -Force | Out-Null }
        $nowUnix = [DateTimeOffset]::UtcNow.ToUnixTimeSeconds()
        Set-Content -Path $passedStateFile -Value @($sha, $nowUnix)
    }
}

if ($MarkPassed) {
    Save-PassedBaseline
    if (Test-Path $failedStateFile) { Remove-Item -Force $failedStateFile -ErrorAction SilentlyContinue }
    Write-Host "Recorded current Git HEAD as passed baseline. Next .\scripts\check.ps1 will run in Smart Incremental Mode." -ForegroundColor Green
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
    if (Test-Path $failedStateFile) {
        $saved = (Get-Content -Raw $failedStateFile).Trim()
        if ($saved -match '^[1-7]$') {
            $startStep = [int]$saved
            Write-Host "Resuming from last failed step [$startStep/7]..." -ForegroundColor Yellow
        }
    } else {
        Write-Host "No previous failed step recorded; starting from [1/7]." -ForegroundColor DarkGray
    }
}

$smartMode = $false
$lastPassedSha = ''
$lastPassedAge = 0

if (-not $Full -and (Test-Path $passedStateFile)) {
    $lines = Get-Content -Path $passedStateFile
    if ($lines.Count -ge 2) {
        $savedSha = $lines[0].Trim()
        $savedTsRaw = $lines[1].Trim()
        if ($savedSha -and $savedTsRaw -match '^\d+$') {
            $age = [DateTimeOffset]::UtcNow.ToUnixTimeSeconds() - [long]$savedTsRaw
            if ($age -ge 0 -and $age -le $smartTtlSeconds) {
                $null = Invoke-GitLines @('cat-file', '-e', "$savedSha^{commit}")
                if ($LASTEXITCODE -eq 0) {
                    $smartMode = $true
                    $lastPassedSha = $savedSha
                    $lastPassedAge = $age
                }
            }
        }
    }
}

$changedFiles = @()
$changedPhp = @()
$changedPhpstan = @()
$changedPestTests = @()
$changedE2e = @()
$needsVite = $false
$needsPlaywrightAll = $false
$needsComposerAudit = $false
$needsNpmAudit = $false

if ($smartMode) {
    $raw = @()
    $raw += Invoke-GitLines @('diff', '--name-only', '--diff-filter=ACMR', $lastPassedSha, 'HEAD')
    $raw += Invoke-GitLines @('diff', '--name-only', '--diff-filter=ACMR', 'HEAD')
    $raw += Invoke-GitLines @('ls-files', '--others', '--exclude-standard')

    $changedFiles = $raw | Where-Object { $_ -and (Test-Path $_) } | Sort-Object -Unique

    foreach ($f in $changedFiles) {
        $norm = $f -replace '\\', '/'
        if ($norm -like '*.php') { $changedPhp += $norm }
        if ($norm -match '^(app|config|database|routes)/.*\.php$') { $changedPhpstan += $norm }
        if ($norm -match '^tests/(Unit|Feature)/.*Test\.php$') { $changedPestTests += $norm }
        if ($norm -match '^tests/e2e/.*\.spec\.(ts|js)$') { $changedE2e += $norm }
        if ($norm -match '^(resources/|package\.json$|package-lock\.json$|vite\.config\.|tailwind\.config\.|postcss\.config\.)') { $needsVite = $true }
        if ($norm -match '^(resources/(views|css|js)/|routes/|playwright\.config\.)') { $needsPlaywrightAll = $true }
        if ($norm -match '^composer\.(json|lock)$') { $needsComposerAudit = $true }
        if ($norm -match '^package(-lock)?\.json$') { $needsNpmAudit = $true }
    }

    $ageMins = [int][math]::Floor($lastPassedAge / 60)
    Write-Host "Smart Incremental Mode active (last full pass: ${ageMins}m ago, $($changedFiles.Count) changed file(s); pass -Full for all 7 steps)." -ForegroundColor Yellow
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

$needsDocker = (
    ((Should-RunStep 2) -and (-not $smartMode -or $changedPhp.Count -gt 0)) -or
    ((Should-RunStep 3) -and (-not $smartMode -or $changedPhpstan.Count -gt 0)) -or
    ((Should-RunStep 4) -and (-not $smartMode -or $changedPestTests.Count -gt 0)) -or
    ((Should-RunStep 6) -and (-not $smartMode -or $needsPlaywrightAll -or $changedE2e.Count -gt 0)) -or
    ((Should-RunStep 7) -and (-not $smartMode -or $needsComposerAudit))
)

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

    if ($smartMode -and $changedFiles.Count -eq 0 -and $startStep -eq 1 -and $endStep -eq 7) {
        $currentStep = 0
        if (Test-Path $failedStateFile) { Remove-Item -Force $failedStateFile -ErrorAction SilentlyContinue }
        Write-Host "No files changed since the last passed check. Nothing to re-run (use -Full to force)." -ForegroundColor Green
        exit 0
    }

    if (Should-RunStep 2) {
        $currentStep = 2
        if ($smartMode) {
            if ($changedPhp.Count -gt 0) {
                Write-Host "[2/7] Auto-formatting PHP with Laravel Pint ($($changedPhp.Count) changed PHP file(s))..." -ForegroundColor Cyan
                Invoke-DockerCompose (@('exec', '-T', 'app', './vendor/bin/pint') + $changedPhp)
            } else {
                Write-Host "[2/7] Skipping Laravel Pint (no PHP files changed)." -ForegroundColor DarkGray
            }
        } else {
            Write-Host "[2/7] Auto-formatting PHP with Laravel Pint..." -ForegroundColor Cyan
            Invoke-DockerCompose @('exec', '-T', 'app', './vendor/bin/pint')
        }
    }

    if (Should-RunStep 3) {
        $currentStep = 3
        if ($smartMode) {
            if ($changedPhpstan.Count -gt 0) {
                Write-Host "[3/7] Running Larastan static analysis ($($changedPhpstan.Count) changed file(s))..." -ForegroundColor Cyan
                Invoke-DockerCompose (@('exec', '-T', 'app', './vendor/bin/phpstan', 'analyse', '--memory-limit=512M') + $changedPhpstan)
            } else {
                Write-Host "[3/7] Skipping Larastan (no app/config/database/routes PHP files changed)." -ForegroundColor DarkGray
            }
        } else {
            Write-Host "[3/7] Running Larastan static analysis (level 6)..." -ForegroundColor Cyan
            Invoke-DockerCompose @('exec', '-T', 'app', './vendor/bin/phpstan', 'analyse', '--memory-limit=512M')
        }
    }

    if (Should-RunStep 4) {
        $currentStep = 4
        if ($smartMode) {
            if ($changedPestTests.Count -gt 0) {
                Write-Host "[4/7] Running Pest tests ($($changedPestTests.Count) changed test file(s))..." -ForegroundColor Cyan
                Invoke-DockerCompose @('exec', '-T', 'app', 'php', 'artisan', 'optimize:clear')
                Invoke-DockerCompose (@('exec', '-T', 'app', 'php', '-d', 'memory_limit=512M', '-d', 'max_execution_time=0', './vendor/bin/pest') + $changedPestTests)
            } else {
                Write-Host "[4/7] Skipping Pest (no test files changed; use -Only 4 or -Full for the full suite)." -ForegroundColor DarkGray
            }
        } else {
            Write-Host "[4/7] Running Pest unit & feature tests..." -ForegroundColor Cyan
            Invoke-DockerCompose @('exec', '-T', 'app', 'php', 'artisan', 'optimize:clear')
            Invoke-DockerCompose @('exec', '-T', 'app', 'php', '-d', 'memory_limit=512M', '-d', 'max_execution_time=0', './vendor/bin/pest')
        }
    }

    if (Should-RunStep 5) {
        $currentStep = 5
        if ($smartMode -and -not $needsVite) {
            Write-Host "[5/7] Skipping Vite build (no frontend assets changed)." -ForegroundColor DarkGray
        } else {
            Write-Host "[5/7] Building frontend assets (Vite + Tailwind)..." -ForegroundColor Cyan
            npm run build
            if ($LASTEXITCODE -ne 0) { throw "Vite build failed." }
        }
    }

    if (Should-RunStep 6) {
        $currentStep = 6
        if ($smartMode) {
            if ($needsPlaywrightAll) {
                Write-Host "[6/7] Running Playwright E2E + Axe accessibility tests (frontend/routes changed)..." -ForegroundColor Cyan
                Invoke-DockerCompose @('exec', '-T', 'app', 'php', 'artisan', 'optimize:clear')
                Invoke-DockerCompose @('exec', '-T', 'app', 'php', 'artisan', 'view:cache')
                npx playwright test
                if ($LASTEXITCODE -ne 0) { throw "Playwright failed." }
            } elseif ($changedE2e.Count -gt 0) {
                Write-Host "[6/7] Running Playwright E2E ($($changedE2e.Count) changed spec file(s))..." -ForegroundColor Cyan
                Invoke-DockerCompose @('exec', '-T', 'app', 'php', 'artisan', 'optimize:clear')
                Invoke-DockerCompose @('exec', '-T', 'app', 'php', 'artisan', 'view:cache')
                & npx playwright test @changedE2e
                if ($LASTEXITCODE -ne 0) { throw "Playwright failed." }
            } else {
                Write-Host "[6/7] Skipping Playwright E2E (no views/routes/e2e specs changed)." -ForegroundColor DarkGray
            }
        } else {
            Write-Host "[6/7] Running Playwright E2E + Axe accessibility tests..." -ForegroundColor Cyan
            Invoke-DockerCompose @('exec', '-T', 'app', 'php', 'artisan', 'optimize:clear')
            Invoke-DockerCompose @('exec', '-T', 'app', 'php', 'artisan', 'view:cache')
            npx playwright test
            if ($LASTEXITCODE -ne 0) { throw "Playwright failed." }
        }
    }

    if (Should-RunStep 7) {
        $currentStep = 7
        if ($smartMode) {
            if (-not $needsComposerAudit -and -not $needsNpmAudit) {
                Write-Host "[7/7] Skipping security audits (no composer/npm dependency files changed)." -ForegroundColor DarkGray
            } else {
                Write-Host "[7/7] Running security audits for changed dependency files..." -ForegroundColor Cyan
                if ($needsComposerAudit) { Invoke-DockerCompose @('exec', '-T', 'app', 'composer', 'audit', '--no-interaction') }
                if ($needsNpmAudit) {
                    npm audit --audit-level=high
                    if ($LASTEXITCODE -ne 0) { throw "npm audit failed." }
                }
            }
        } else {
            Write-Host "[7/7] Running Composer & npm security audits..." -ForegroundColor Cyan
            Invoke-DockerCompose @('exec', '-T', 'app', 'composer', 'audit', '--no-interaction')
            npm audit --audit-level=high
            if ($LASTEXITCODE -ne 0) { throw "npm audit failed." }
        }
    }

    $currentStep = 0
    if ($endStep -eq 7 -and (Test-Path $failedStateFile)) {
        Remove-Item -Force $failedStateFile -ErrorAction SilentlyContinue
    }

    if (-not $smartMode -and $startStep -eq 1 -and $endStep -eq 7) {
        Save-PassedBaseline
        Write-Host "All local quality gate checks passed! (Baseline saved for Smart Incremental Mode.)" -ForegroundColor Green
    } elseif ($smartMode) {
        Write-Host "Smart Incremental quality gate passed!" -ForegroundColor Green
    } else {
        Write-Host "Requested quality gate steps [$startStep..$endStep] passed!" -ForegroundColor Green
    }
} catch {
    if ($currentStep -ge 1 -and $currentStep -le 7) {
        $stateDir = Split-Path -Parent $failedStateFile
        if (-not (Test-Path $stateDir)) { New-Item -ItemType Directory -Path $stateDir -Force | Out-Null }
        Set-Content -Path $failedStateFile -Value $currentStep -NoNewline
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
