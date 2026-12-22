param(
    [ValidateSet('menu', 'start', 'stop', 'status', 'gm', 'lan')]
    [string]$Action = 'menu'
)

function Invoke-XiyouMenuAction([string]$SelectedAction) {
    if ($SelectedAction -eq 'gm') {
        & powershell.exe -NoProfile -ExecutionPolicy Bypass -File (Join-Path $PSScriptRoot 'create-gm.ps1')
    } elseif ($SelectedAction -eq 'lan') {
        & powershell.exe -NoProfile -ExecutionPolicy Bypass -File (Join-Path $PSScriptRoot 'start.ps1') -Action Start -Lan
    } else {
        & powershell.exe -NoProfile -ExecutionPolicy Bypass -File (Join-Path $PSScriptRoot 'start.ps1') -Action $SelectedAction
    }
    $script:menuExitCode = $LASTEXITCODE
}

if ($Action -ne 'menu') {
    Invoke-XiyouMenuAction $Action
    exit $script:menuExitCode
}

$choices = @{
    '1' = 'start'
    '2' = 'stop'
    '3' = 'status'
    '4' = 'gm'
    '5' = 'lan'
}

while ($true) {
    if (-not [Console]::IsOutputRedirected) {
        Clear-Host
    }
    Write-Host '==================================='
    Write-Host '          小轩西游 本地服务'
    Write-Host '==================================='
    Write-Host ' [1] 启动游戏和数据库'
    Write-Host ' [2] 停止游戏和数据库'
    Write-Host ' [3] 查看运行状态'
    Write-Host ' [4] 创建GM账号'
    Write-Host ' [5] 启动局域网游戏服务'
    Write-Host ' [0] 退出工具'
    Write-Host ''
    $choice = Read-Host '请选择 (1/2/3/4/5/0)'
    if ($null -eq $choice -or $choice -eq '0') {
        exit 0
    }
    if (-not $choices.ContainsKey($choice)) {
        continue
    }
    Write-Host ''
    Invoke-XiyouMenuAction $choices[$choice]
    if ($script:menuExitCode -ne 0) {
        Write-Host '操作失败，请查看上方原因。' -ForegroundColor Yellow
    }
    [void](Read-Host '按回车返回菜单')
}
