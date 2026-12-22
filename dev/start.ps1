param(
    [int]$Port = 8080,
    [int]$DatabasePort = 3307,
    [string]$Runtime = (Join-Path $env:LOCALAPPDATA 'XiyouDev')
)

$ErrorActionPreference = 'Stop'
$project = Split-Path $PSScriptRoot -Parent
$php = Join-Path $Runtime 'php-5.6.40\php.exe'
$phpConfig = Join-Path $Runtime 'php.ini'
$mysqlRoot = Join-Path $Runtime 'mysql-5.7.22-winx64'
$data = Join-Path $Runtime 'mysql-data'
$mysqld = Join-Path $mysqlRoot 'bin\mysqld.exe'

foreach ($path in @($php, $phpConfig, $mysqld, (Join-Path $data 'mysql'), (Join-Path $data 'xyy'), (Join-Path $data 'xxjyuser'))) {
    if (-not (Test-Path -LiteralPath $path)) {
        throw "Missing local runtime or database: $path"
    }
}

function Test-LocalPort([int]$Number) {
    $client = New-Object System.Net.Sockets.TcpClient
    try {
        $client.Connect('127.0.0.1', $Number)
        return $true
    } catch {
        return $false
    } finally {
        $client.Dispose()
    }
}

if (Test-LocalPort $Port) {
    throw "Web port $Port is already in use."
}

if (-not (Test-LocalPort $DatabasePort)) {
    $arguments = @(
        '--no-defaults',
        "--basedir=`"$mysqlRoot`"",
        "--datadir=`"$data`"",
        "--port=$DatabasePort",
        '--bind-address=127.0.0.1',
        '--log_syslog=0',
        "--log-error=`"$(Join-Path $Runtime 'mysql.log')`"",
        '--character-set-server=utf8',
        '--collation-server=utf8_general_ci',
        '--sql-mode=NO_ENGINE_SUBSTITUTION'
    )
    $database = Start-Process -FilePath $mysqld -ArgumentList $arguments -WindowStyle Hidden -PassThru
    $deadline = (Get-Date).AddSeconds(30)
    while (-not (Test-LocalPort $DatabasePort)) {
        if ($database.HasExited -or (Get-Date) -ge $deadline) {
            throw 'MySQL could not start. Check mysql.log in the runtime directory.'
        }
        Start-Sleep -Milliseconds 250
    }
}

$env:XIYOU_HOST = "127.0.0.1:$Port"
$env:XIYOU_DB_HOST = "127.0.0.1:$DatabasePort"
$env:XIYOU_DB_USER = 'root'
$env:XIYOU_DB_PASSWORD = ''
$env:XIYOU_GAME_DB = 'xyy'
$env:XIYOU_COMMUNITY_DB = 'xxjyuser'

Push-Location $project
try {
    Write-Host "Xiyou: http://127.0.0.1:$Port/ (Ctrl+C to stop the web server)"
    & $php -c $phpConfig -S "127.0.0.1:$Port" -t $project (Join-Path $PSScriptRoot 'router.php')
} finally {
    Pop-Location
}
