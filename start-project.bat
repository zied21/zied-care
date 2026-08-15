@echo off
setlocal
cd /d "%~dp0"

if not exist "C:\xampp\php\php.exe" (
  echo XAMPP PHP was not found at C:\xampp\php\php.exe
  echo Install XAMPP or update this script with your php.exe path.
  pause
  exit /b 1
)

echo Starting Sbitar Dental Clinic on http://localhost:8000
echo.
echo Demo accounts:
echo   admin@example.com   / admin123
echo   dentist@example.com / dentist123
echo   patient@example.com / patient123
echo.
start "" "http://127.0.0.1:8000"
echo Press Ctrl+C to stop the server.
"C:\xampp\php\php.exe" -S 127.0.0.1:8000 -t "%~dp0"
pause
