@echo off
setlocal
chcp 65001 >nul
cd /d "%~dp0"

if /i "%~1"=="start" goto direct_start
if /i "%~1"=="stop" goto direct_stop
if /i "%~1"=="status" goto direct_status
if /i "%~1"=="gm" goto direct_gm
if not "%~1"=="" goto usage

:menu
cls
echo ===================================
echo           小轩西游 本地服务
echo ===================================
echo  [1] 启动游戏和数据库
echo  [2] 停止游戏和数据库
echo  [3] 查看运行状态
echo  [4] 创建GM账号
echo  [0] 退出工具
echo.
choice /c 12340 /n /m "请选择 (1/2/3/4/0): "
if errorlevel 255 goto menu
if errorlevel 5 exit /b 0
if errorlevel 4 goto menu_gm
if errorlevel 3 goto menu_status
if errorlevel 2 goto menu_stop
if errorlevel 1 goto menu_start
exit /b 0

:menu_start
set "action=Start"
goto menu_run

:menu_stop
set "action=Stop"
goto menu_run

:menu_status
set "action=Status"
goto menu_run

:menu_gm
set "action=CreateGM"
goto menu_run

:menu_run
echo.
call :run
if errorlevel 1 echo 操作失败，请查看上方错误信息。
echo.
pause
goto menu

:direct_start
set "action=Start"
goto direct

:direct_stop
set "action=Stop"
goto direct

:direct_status
set "action=Status"
goto direct

:direct_gm
set "action=CreateGM"
goto direct

:direct
call :run
exit /b %errorlevel%

:run
if /i "%action%"=="CreateGM" goto create_gm
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0dev\start.ps1" -Action "%action%"
exit /b %errorlevel%

:create_gm
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0dev\create-gm.ps1"
exit /b %errorlevel%

:usage
echo Usage: %~nx0 [start^|stop^|status^|gm]
exit /b 2
