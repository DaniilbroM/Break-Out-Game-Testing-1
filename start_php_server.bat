@echo off
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0http_server.ps1"
if errorlevel 1 pause
