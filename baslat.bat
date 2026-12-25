@echo off
cd /d "%~dp0"
set PHP=php
if exist "C:\xampp\php\php.exe" set PHP=C:\xampp\php\php.exe
start "" http://localhost:8080
echo Site: http://localhost:8080   Yonetim: http://localhost:8080/yonetim
echo Kapatmak icin bu pencereyi kapatin.
"%PHP%" -S localhost:8080 index.php
