@echo off
REM Run after editing borger-portal — copies engine into site/
cd /d "%~dp0\.."
robocopy borger-portal\includes site\includes /E /NFL /NDL /NJH /NJS
robocopy borger-portal\assets site\assets /E /NFL /NDL /NJH /NJS
echo Done. Re-upload site\ to your host.
pause