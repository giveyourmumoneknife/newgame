param(
    [int]$DatabasePort = 3307,
    [string]$Runtime = (Join-Path $env:LOCALAPPDATA 'XiyouDev')
)

$ErrorActionPreference = 'Stop'
$php = Join-Path $Runtime 'php-5.6.40\php.exe'
$phpConfig = Join-Path $Runtime 'php.ini'
foreach ($path in @($php, $phpConfig)) {
    if (-not (Test-Path -LiteralPath $path)) {
        throw "Missing local PHP runtime: $path"
    }
}

$username = Read-Host 'GM account name (3-32 letters, numbers, dots, underscores or hyphens)'
$password = Read-Host 'GM password (at least 8 characters)' -AsSecureString
$confirmation = Read-Host 'Confirm GM password' -AsSecureString
$passwordPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($password)
$confirmationPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($confirmation)
try {
    $plain = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($passwordPointer)
    $confirmed = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($confirmationPointer)
    if ($plain -cne $confirmed) {
        throw 'Passwords do not match.'
    }
    $env:XIYOU_DB_HOST = "127.0.0.1:$DatabasePort"
    $env:XIYOU_DB_USER = 'root'
    $env:XIYOU_DB_PASSWORD = ''
    $env:XIYOU_COMMUNITY_DB = 'xxjyuser'
    $OutputEncoding = New-Object System.Text.UTF8Encoding($false)
    @{ username = $username; password = $plain } | ConvertTo-Json -Compress |
        & $php -c $phpConfig (Join-Path $PSScriptRoot 'create-gm.php')
    if ($LASTEXITCODE -ne 0) {
        throw 'Could not create the GM account. Make sure the database service is running.'
    }
} finally {
    [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($passwordPointer)
    [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($confirmationPointer)
    $password.Dispose()
    $confirmation.Dispose()
    $plain = $confirmed = $null
}
