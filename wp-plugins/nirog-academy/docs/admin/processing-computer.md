---
id: admin-processing-computer
title: The processing computer (optional)
summary: Only if you want automatic transcripts and an AI voice: the computer that does that work.
audience: admin
order: 20
last_reviewed: 2026-12-01
related: admin-upload-and-process-videos
---
# In short

Normal web hosting (such as Hostinger shared hosting) cannot run AI models. So one computer in your team, or a rented server, does that work for the website. It runs the **AI lesson helper** (`tools/ai-lesson` in the plugin) in *worker* mode: it asks the website for new videos every 20 seconds, processes them with free, open models, and sends the results back. Videos and text are not sent to any other company.

# What it needs

- Windows 10/11, macOS or Linux, with **at least 16 GB of memory** and about **20 GB of free disk** (the AI models are about 15 GB).
- An NVIDIA graphics card makes it 5–10 times faster but is not needed.
- It must be switched on and running the helper while videos are being processed. It does not need to be on all the time; videos wait in the queue.

# Set it up (once)

1. On that computer, install **Python 3.12** (python.org; tick "Add python.exe to PATH"), then in PowerShell:
   ```
   winget install Gyan.FFmpeg
   winget install eSpeak-NG.eSpeak-NG
   ```
2. Copy the plugin's `tools\ai-lesson` folder to the computer (for example to `Documents\ai-lesson`).
3. In **Course Studio → Videos**, press the line **Processing computer**, then **Create a key** (administrators only). Copy the command shown. The key is shown only once.
4. Open PowerShell in the `ai-lesson` folder and paste the command, for example:
   ```
   .\lesson-ai.ps1 worker --site https://nirogbhumi.com --key nbw_…
   ```
   The first time it installs what it needs and downloads the models (this takes a while). The website and key are remembered.
5. The Studio now shows **Processing computer: online**.

# Every day

Start it with `.\lesson-ai.ps1 worker` in the `ai-lesson` folder and leave the window open. Press **Ctrl + C** to stop it; a video it was working on goes back to the queue.

# Keys and safety

- The key lets the computer read uploaded videos and send finished ones. Treat it like a password.
- **Make a new key** in the Studio if a computer is lost or a team member leaves; the old key stops working at once.
- The key is kept in `worker.json` in the helper's folder on that computer.

# The models it uses

| Work | Model | Licence |
| --- | --- | --- |
| Listening (speech to text) | Whisper large-v3-turbo | MIT |
| Translation English ↔ Hindi | MADLAD-400 3B | Apache 2.0 |
| AI voice | Kokoro-82M | Apache 2.0 |

All may be used commercially. A person must still check every translation before it is published.

# If this doesn't work

| What you see | What to do |
| --- | --- |
| "The website refused the key" | Make a new key in the Studio and run the command with it. |
| The Studio says "not running" but the window is open | Check the computer's internet. The window prints what it is doing. |
| It stops with "out of memory" | Close other programs, or run with `--whisper small` (faster, less exact). |
| A video stops with an error | The error is shown in the Studio. Press **Try again**; if it repeats, send us the text shown in the window. |
