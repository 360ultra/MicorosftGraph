@echo off
echo Starting Email Campaign Manager...
echo.
echo Installing dependencies...
pip install -r requirements.txt
if errorlevel 1 (
  echo Failed to install dependencies.
  pause
  exit /b 1
)

if "%SECRET_KEY%"=="" (
  for /f "usebackq delims=" %%i in (`python -c "import secrets; print(secrets.token_urlsafe(48))"`) do set "SECRET_KEY=%%i"
)

if "%ADMIN_USERNAME%"=="" (
  set "ADMIN_USERNAME=admin"
)

if "%ADMIN_PASSWORD_HASH%"=="" (
  for /f "usebackq delims=" %%i in (`python -c "import bcrypt; print(bcrypt.hashpw('admin'.encode('utf-8'), bcrypt.gensalt()).decode())"`) do set "ADMIN_PASSWORD_HASH=%%i"
  echo.
  echo [security] ADMIN_PASSWORD_HASH was not set. Using local default login:
  echo [security] Username: admin
  echo [security] Password: admin
  echo [security] Set ADMIN_USERNAME and ADMIN_PASSWORD_HASH to override these defaults.
)

echo.
echo Starting the application...
echo Open your browser and go to: http://localhost:5000
echo.
echo Press Ctrl+C to stop the application
echo.
python app.py
pause
