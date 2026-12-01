# Nirog Bhumi Courses - AI lesson helper for Windows.
#
#   .\lesson-ai.ps1 prepare "C:\Videos\Week 1 - Breath awareness.mp4"
#   (open work\<name>\review.csv in Excel, correct the Hindi, save as CSV UTF-8)
#   .\lesson-ai.ps1 build week-1-breath-awareness
#
# The first run creates a private Python environment in this folder and
# downloads the free models (about 15 GB). Later runs start at once.
$ErrorActionPreference = "Stop"
$here = Split-Path -Parent $MyInvocation.MyCommand.Path
$venv = Join-Path $here ".venv"
if (-not (Get-Command ffmpeg -ErrorAction SilentlyContinue)) { Write-Error "ffmpeg is not installed. Run: winget install Gyan.FFmpeg  (then open a new window)" }
if (-not (Test-Path "C:\Program Files\eSpeak NG\espeak-ng.exe")) { Write-Warning "eSpeak NG is not installed. The Hindi voice needs it: winget install eSpeak-NG.eSpeak-NG" }
if (-not (Test-Path (Join-Path $venv "Scripts\python.exe"))) {
  Write-Host "First run: setting up (this takes a while)..."
  py -3.12 -m venv $venv
  & (Join-Path $venv "Scripts\python.exe") -m pip install --upgrade pip
  & (Join-Path $venv "Scripts\python.exe") -m pip install -r (Join-Path $here "requirements.txt")
}
$env:PHONEMIZER_ESPEAK_LIBRARY = "C:\Program Files\eSpeak NG\libespeak-ng.dll"
$env:PYTHONUTF8 = "1"
& (Join-Path $venv "Scripts\python.exe") (Join-Path $here "lesson_ai.py") @args
