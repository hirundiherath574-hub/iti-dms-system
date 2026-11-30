@echo off
rem ITI DMS - database backup. Schedule daily in Windows Task Scheduler.
set MYSQLDUMP=C:\xampp\mysql\bin\mysqldump.exe
set DBUSER=root
set DBNAME=iti_dms
set OUT=%~dp0output
if not exist "%OUT%" mkdir "%OUT%"
for /f %%i in ('powershell -NoProfile -Command "Get-Date -Format yyyyMMdd_HHmmss"') do set TS=%%i
"%MYSQLDUMP%" -u %DBUSER% --routines --single-transaction --result-file="%OUT%\db_%TS%.sql" %DBNAME%
rem delete DB backups older than 30 days
forfiles /p "%OUT%" /m db_*.sql /d -30 /c "cmd /c del @path" 2>nul
exit /b 0
