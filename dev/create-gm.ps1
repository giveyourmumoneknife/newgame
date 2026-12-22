param(
    [int]$DatabasePort = 3307,
    [string]$Runtime = (Join-Path $env:LOCALAPPDATA 'XiyouDev')
)

$ErrorActionPreference = 'Stop'
$php = Join-Path $Runtime 'php-5.6.40\php.exe'
$phpConfig = Join-Path $Runtime 'php.ini'
foreach ($path in @($php, $phpConfig)) {
    if (-not (Test-Path -LiteralPath $path)) {
        Write-Host "缺少本地 PHP 运行文件 $path" -ForegroundColor Red
        exit 1
    }
}

$username = Read-Host 'GM账号（3-32位字母、数字、点、下划线或连字符）'
if ($username -notmatch '^[a-zA-Z0-9_.-]{3,32}$') {
    Write-Host 'GM账号格式不正确。' -ForegroundColor Red
    exit 1
}
$password = Read-Host 'GM密码（不能为空，最多72字节）' -AsSecureString
if ($null -eq $password -or $password.Length -eq 0) {
    Write-Host '密码不能为空。' -ForegroundColor Red
    if ($null -ne $password) {
        $password.Dispose()
    }
    exit 1
}
$confirmation = Read-Host '再次输入GM密码' -AsSecureString
if ($null -eq $confirmation) {
    $password.Dispose()
    Write-Host '两次密码不一致。' -ForegroundColor Red
    exit 1
}
$passwordPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($password)
$confirmationPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($confirmation)
$previousConsoleEncoding = [Console]::OutputEncoding
try {
    $plain = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($passwordPointer)
    $confirmed = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($confirmationPointer)
    if ($plain -cne $confirmed) {
        Write-Host '两次密码不一致。' -ForegroundColor Red
        exit 1
    }
    $byteCount = [Text.Encoding]::UTF8.GetByteCount($plain)
    if ($byteCount -eq 0 -or $byteCount -gt 72) {
        Write-Host '密码不能为空，UTF-8编码后的长度不得超过72字节。' -ForegroundColor Red
        exit 1
    }
    $env:XIYOU_DB_HOST = "127.0.0.1:$DatabasePort"
    $env:XIYOU_DB_USER = 'root'
    $env:XIYOU_DB_PASSWORD = ''
    $env:XIYOU_COMMUNITY_DB = 'xxjyuser'
    $OutputEncoding = New-Object System.Text.UTF8Encoding($false)
    [Console]::OutputEncoding = $OutputEncoding
    @{ username = $username; password = $plain } | ConvertTo-Json -Compress |
        & $php -c $phpConfig (Join-Path $PSScriptRoot 'create-gm.php')
    if ($LASTEXITCODE -ne 0) {
        exit $LASTEXITCODE
    }
} finally {
    [Console]::OutputEncoding = $previousConsoleEncoding
    [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($passwordPointer)
    [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($confirmationPointer)
    $password.Dispose()
    $confirmation.Dispose()
    $plain = $confirmed = $null
}
