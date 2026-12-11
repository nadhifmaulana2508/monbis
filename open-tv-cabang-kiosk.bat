@echo off
setlocal

set "TV_URL=http://localhost/monbis/login?next=tv-cabang"
set "TV_PROFILE=%LOCALAPPDATA%\MONBIS-TV-Cabang"
set "CHROME_EXE="

if exist "%ProgramFiles%\Google\Chrome\Application\chrome.exe" set "CHROME_EXE=%ProgramFiles%\Google\Chrome\Application\chrome.exe"
if not defined CHROME_EXE if exist "%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe" set "CHROME_EXE=%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe"
if not defined CHROME_EXE if exist "%LOCALAPPDATA%\Google\Chrome\Application\chrome.exe" set "CHROME_EXE=%LOCALAPPDATA%\Google\Chrome\Application\chrome.exe"

if defined CHROME_EXE (
    start "" "%CHROME_EXE%" --kiosk --no-first-run --user-data-dir="%TV_PROFILE%" "%TV_URL%"
) else (
    start "" chrome.exe --kiosk --no-first-run --user-data-dir="%TV_PROFILE%" "%TV_URL%"
)
