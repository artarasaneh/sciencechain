@echo off
rem ArtaCMS - sync local copy with latest main (runs sync.ps1, bypassing the default script policy)
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0sync.ps1"
if "%~1"=="" pause
