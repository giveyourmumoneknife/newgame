param(
    [int]$Port = 8080,
    [int]$DatabasePort = 3307,
    [string]$Runtime = (Join-Path $env:LOCALAPPDATA 'XiyouDev'),
    [ValidateSet('Foreground', 'Start', 'Stop', 'Status')]
    [string]$Action = 'Foreground',
    [switch]$Lan,
    [string]$LanAddress = ''
)

$ErrorActionPreference = 'Stop'
$Runtime = [IO.Path]::GetFullPath($Runtime)
$project = Split-Path $PSScriptRoot -Parent
$router = Join-Path $PSScriptRoot 'router.php'
$php = Join-Path $Runtime 'php-5.6.40\php.exe'
$phpConfig = Join-Path $Runtime 'php.ini'
$mysqlRoot = Join-Path $Runtime 'mysql-5.7.22-winx64'
$data = Join-Path $Runtime 'mysql-data'
$mysqld = Join-Path $mysqlRoot 'bin\mysqld.exe'
$mysqladmin = Join-Path $mysqlRoot 'bin\mysqladmin.exe'
$webErrorLog = Join-Path $Runtime 'web-error.log'
$databaseLog = Join-Path $Runtime 'mysql.log'

# Match the executable and the exact project router or database directory.
$webService = @{
    Name = 'Web'
    Port = $Port
    Executable = $php
    IdentityPattern = '(?i)(?:^|\s)"?' + [regex]::Escape($router) + '"?(?:\s|$)'
}
$databaseService = @{
    Name = 'MySQL'
    Port = $DatabasePort
    Executable = $mysqld
    IdentityPattern = '(?i)(?:^|\s)"?--datadir(?:=|\s+)"?' + [regex]::Escape($data) + '"?(?:\s|$)'
}

function Get-XiyouListener($Service) {
    $connections = @(Get-NetTCPConnection -LocalPort $Service.Port -State Listen -ErrorAction SilentlyContinue)
    $processIds = @($connections | Select-Object -ExpandProperty OwningProcess -Unique)

    if ($processIds.Count -eq 0) {
        return [pscustomobject]@{ State = 'Stopped'; ProcessId = $null; Addresses = @() }
    }
    if ($processIds.Count -eq 1) {
        $process = Get-CimInstance Win32_Process -Filter ("ProcessId=" + $processIds[0]) -ErrorAction SilentlyContinue
        if ($process -and $process.ExecutablePath -ieq $Service.Executable -and
            $process.CommandLine -match $Service.IdentityPattern) {
            return [pscustomobject]@{
                State = 'Running'
                ProcessId = $processIds[0]
                Addresses = @($connections | Select-Object -ExpandProperty LocalAddress -Unique)
            }
        }
    }
    return [pscustomobject]@{ State = 'Port occupied by another process'; ProcessId = $null; Addresses = @() }
}

function Show-XiyouStatus {
    foreach ($service in @($webService, $databaseService)) {
        $listener = Get-XiyouListener $service
        Write-Host ("{0} ({1}): {2}" -f $service.Name, $service.Port, $listener.State)
        if ($listener.State -eq 'Running') {
            Write-Host ("  Listening: {0}" -f ($listener.Addresses -join ', '))
        }
    }
}

function Get-XiyouLanAddress {
    $addresses = @(Get-NetIPAddress -AddressFamily IPv4 -AddressState Preferred |
        Where-Object { $_.IPAddress -notlike '127.*' -and $_.IPAddress -notlike '169.254.*' } |
        Select-Object -ExpandProperty IPAddress -Unique)
    if ($LanAddress) {
        if ($addresses -notcontains $LanAddress) {
            throw "LAN address $LanAddress is not assigned to this computer."
        }
        return $LanAddress
    }
    $preferred = @(Get-NetIPConfiguration |
        Where-Object { $_.IPv4DefaultGateway -and $_.IPv4Address } |
        ForEach-Object { $_.IPv4Address.IPAddress } |
        Where-Object { $addresses -contains $_ } |
        Select-Object -Unique)
    $candidates = if ($preferred.Count -gt 0) { $preferred } else { $addresses }
    if (@($candidates).Count -eq 0) {
        throw 'No active LAN IPv4 address was found.'
    }
    if (@($candidates).Count -eq 1) {
        return @($candidates)[0]
    }
    Write-Host ("Local IPv4 addresses: {0}" -f ($addresses -join ', '))
    $selected = Read-Host 'Enter the LAN IPv4 address to use'
    if ($addresses -notcontains $selected) {
        throw 'The selected IPv4 address is not assigned to this computer.'
    }
    return $selected
}

function Assert-XiyouPort($Service, $Listener) {
    if ($Listener.State -ne 'Stopped' -and $Listener.State -ne 'Running') {
        throw "$($Service.Name) port $($Service.Port) is occupied by another process."
    }
}

function Wait-XiyouListener($Service, $Process, [string]$LogPath) {
    $deadline = (Get-Date).AddSeconds(30)
    do {
        if ($Process.HasExited) {
            throw "$($Service.Name) exited during startup. Check $LogPath"
        }
        $listener = Get-XiyouListener $Service
        Assert-XiyouPort $Service $listener
        if ($listener.State -eq 'Running' -and $listener.ProcessId -eq $Process.Id) {
            return
        }
        Start-Sleep -Milliseconds 250
    } while ((Get-Date) -lt $deadline)
    throw "$($Service.Name) did not listen on port $($Service.Port). Check $LogPath"
}

function Stop-XiyouWeb {
    $listener = Get-XiyouListener $webService
    if ($listener.State -eq 'Stopped') {
        Write-Host 'Web is already stopped.'
        return
    }
    if ($listener.State -ne 'Running') {
        Write-Warning "Web port $Port belongs to another process. Skipped."
        return
    }
    $process = Get-Process -Id $listener.ProcessId -ErrorAction SilentlyContinue
    if ($process -and -not $process.HasExited) {
        Stop-Process -InputObject $process
        if (-not $process.WaitForExit(10000)) {
            throw 'Web did not stop within 10 seconds.'
        }
    }
    Write-Host 'Web stopped.'
}

function Stop-XiyouDatabase([int]$ExpectedProcessId = 0) {
    $listener = Get-XiyouListener $databaseService
    if ($ExpectedProcessId -ne 0 -and $listener.ProcessId -ne $ExpectedProcessId) {
        Write-Warning "MySQL startup may be incomplete. Check $databaseLog"
        return
    }
    if ($listener.State -eq 'Stopped') {
        Write-Host 'MySQL is already stopped.'
        return
    }
    if ($listener.State -ne 'Running') {
        Write-Warning "Database port $DatabasePort belongs to another process. Skipped."
        return
    }
    if (-not (Test-Path -LiteralPath $mysqladmin)) {
        throw "Missing MySQL shutdown utility: $mysqladmin"
    }
    $process = Get-Process -Id $listener.ProcessId -ErrorAction SilentlyContinue
    if ($process -and -not $process.HasExited) {
        & $mysqladmin '--no-defaults' '--protocol=TCP' '--host=127.0.0.1' "--port=$DatabasePort" '--user=root' '--connect-timeout=5' '--shutdown-timeout=30' shutdown
        if ($LASTEXITCODE -ne 0 -and -not $process.HasExited) {
            throw "MySQL shutdown failed. Check $databaseLog"
        }
        if (-not $process.WaitForExit(30000)) {
            throw "MySQL is still shutting down. Check $databaseLog"
        }
    }
    Write-Host 'MySQL stopped.'
}

if ($Action -eq 'Status') {
    Show-XiyouStatus
    return
}

# Prevent two launchers from changing the same local services at the same time.
$mutex = New-Object System.Threading.Mutex($false, "Local\XiyouDev-$Port-$DatabasePort")
$locked = $false
try {
    try {
        $locked = $mutex.WaitOne(0)
    } catch [System.Threading.AbandonedMutexException] {
        $locked = $true
    }
    if (-not $locked) {
        throw 'Another start or stop command is already running.'
    }

    if ($Action -eq 'Stop') {
        Stop-XiyouWeb
        Stop-XiyouDatabase
        Show-XiyouStatus
        return
    }

    $webAddress = '127.0.0.1'
    if ($Lan -or $LanAddress -ne '') {
        $webAddress = Get-XiyouLanAddress
    }
    $webEndpoint = "${webAddress}:$Port"

    foreach ($path in @($php, $phpConfig, $router, $mysqld, $mysqladmin, (Join-Path $data 'mysql'), (Join-Path $data 'xyy'), (Join-Path $data 'xxjyuser'))) {
        if (-not (Test-Path -LiteralPath $path)) {
            throw "Missing local runtime or database: $path"
        }
    }

    $web = Get-XiyouListener $webService
    $database = Get-XiyouListener $databaseService
    Assert-XiyouPort $webService $web
    Assert-XiyouPort $databaseService $database
    if ($Action -eq 'Foreground' -and $web.State -eq 'Running') {
        throw "Web is already running on $($web.Addresses -join ', '):$Port."
    }

    $startedDatabase = $null
    $startedWeb = $null
    try {
        if ($database.State -ne 'Running') {
            $arguments = @(
                '--no-defaults',
                "--basedir=`"$mysqlRoot`"",
                "--datadir=`"$data`"",
                "--port=$DatabasePort",
                '--bind-address=127.0.0.1',
                '--log_syslog=0',
                "--log-error=`"$databaseLog`"",
                '--character-set-server=utf8',
                '--collation-server=utf8_general_ci',
                '--sql-mode=NO_ENGINE_SUBSTITUTION'
            )
            Write-Host 'Starting MySQL...'
            $startedDatabase = Start-Process -FilePath $mysqld -ArgumentList $arguments -WindowStyle Hidden -PassThru
            Wait-XiyouListener $databaseService $startedDatabase $databaseLog
        }

        $env:XIYOU_HOST = $webEndpoint
        $env:XIYOU_DB_HOST = "127.0.0.1:$DatabasePort"
        $env:XIYOU_DB_USER = 'root'
        $env:XIYOU_DB_PASSWORD = ''
        $env:XIYOU_GAME_DB = 'xyy'
        $env:XIYOU_COMMUNITY_DB = 'xxjyuser'

        if ($Action -eq 'Foreground') {
            $mutex.ReleaseMutex()
            $locked = $false
            Push-Location $project
            try {
                Write-Host "Xiyou: http://$webEndpoint/ (Ctrl+C to stop the web server)"
                & $php -c $phpConfig -S $webEndpoint -t $project $router
                if ($LASTEXITCODE -ne 0) {
                    throw 'Web server exited with an error.'
                }
            } finally {
                Pop-Location
            }
            return
        }

        if ($web.State -eq 'Running' -and $web.Addresses -notcontains $webAddress) {
            Write-Host "Changing web listener to $webEndpoint..."
            Stop-XiyouWeb
            $web = Get-XiyouListener $webService
            Assert-XiyouPort $webService $web
        }
        if ($web.State -ne 'Running') {
            $arguments = @('-c', ('"{0}"' -f $phpConfig), '-S', $webEndpoint,
                '-t', ('"{0}"' -f $project), ('"{0}"' -f $router))
            Write-Host 'Starting web...'
            $startedWeb = Start-Process -FilePath $php -ArgumentList $arguments -WorkingDirectory $project -WindowStyle Hidden -PassThru -RedirectStandardOutput (Join-Path $Runtime 'web-out.log') -RedirectStandardError $webErrorLog
            Wait-XiyouListener $webService $startedWeb $webErrorLog
        }
        $web = Get-XiyouListener $webService
        if ($web.State -ne 'Running' -or $web.Addresses -notcontains $webAddress) {
            throw "Web is not listening on the requested address $webEndpoint."
        }
        Show-XiyouStatus
        Write-Host "Xiyou: http://$webEndpoint/"
    } catch {
        $startupError = $_
        if ($startedWeb -and -not $startedWeb.HasExited) {
            Stop-Process -InputObject $startedWeb -ErrorAction SilentlyContinue
        }
        if ($startedDatabase -and -not $startedDatabase.HasExited) {
            try {
                Stop-XiyouDatabase $startedDatabase.Id
            } catch {
                Write-Warning $_.Exception.Message
            }
        }
        throw $startupError
    }
} finally {
    if ($locked) {
        $mutex.ReleaseMutex()
    }
    $mutex.Dispose()
}
