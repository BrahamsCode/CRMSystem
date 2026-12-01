@echo off
rem Levanta la UI anterior (:8090) si no esta arriba y abre en Chrome la pagina para cambiar entre la UI moderna y la anterior.
rem La UI moderna (:8081) la levanta Docker (INICIAR-CRM.bat). Doble clic.
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\ui-legacy.ps1"
start chrome "%~dp0scripts\cambiar-ui.html"
