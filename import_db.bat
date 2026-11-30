@echo off
for /f "delims=" %%i in ('dir /b /s "C:\laragon\bin\mysql\mysql.exe" 2^>nul') do set "MYSQL_EXE=%%i" & goto :run
echo [ERROR] mysql.exe tidak ditemukan di C:\laragon\bin\mysql
exit /b 1

:run
"%MYSQL_EXE%" -u root < "%~dp0db_tiramku.sql"
if %errorlevel%==0 (
    echo [OK] db_tiramku.sql berhasil di-import ke MySQL!
) else (
    echo [GAGAL] Pastikan MySQL di Laragon sudah menyala.
)
