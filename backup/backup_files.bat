@echo off
rem ITI DMS - copy uploaded documents to an external drive. Change DEST to your drive.
set SRC=%~dp0..\storage\documents
set DEST=E:\ITI-DMS-Backup\documents
if not exist "%~dp0output" mkdir "%~dp0output"
robocopy "%SRC%" "%DEST%" /E /XO /R:2 /W:5 /NP /LOG+:"%~dp0output\files_backup.log"
rem robocopy exit codes below 8 mean success
if %ERRORLEVEL% LSS 8 (exit /b 0) else (exit /b 1)
