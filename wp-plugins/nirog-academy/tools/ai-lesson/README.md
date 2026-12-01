# AI lesson helper: transcript, Hindi captions and a Hindi voice

This tool takes one lesson video and makes a protected video folder for the
Courses. The folder contains:

- a **transcript and captions** in the language spoken in the video,
- a **translation** into the other language (English ↔ Hindi),
- a **second spoken language**: an AI voice reads the translation, over the
  original sound turned down, so a participant can choose *Listen in: हिन्दी*,
- the same **encryption** as `encode-lesson` (the video cannot be downloaded
  as a file).

Everything runs on your own computer. No video, sound or text is sent to
any company, and there is no monthly cost.

## The free, open models it uses

| Step | Model | Licence | Notes |
|---|---|---|---|
| Listening (speech to text) | Whisper large-v3-turbo (OpenAI), run by faster-whisper | MIT | Good for English and Hindi, including Hinglish. |
| Translation | MADLAD-400 3B (Google) | Apache 2.0 | The best of the four free models we compared. |
| Translation, fast option | OPUS-MT (University of Helsinki) | CC-BY 4.0 | Smaller and quicker, weaker. Credit the authors if you use it. |
| Voice | Kokoro-82M | Apache 2.0 | Hindi voices: `hf_alpha`, `hf_beta` (women), `hm_omega`, `hm_psi` (men). |

All of these may be used commercially. We deliberately did **not** use
models such as NLLB or MMS-TTS, which are free for non-commercial use only.

## Important: a person must check the translation

In our tests, every free translation model made some mistakes. For example,
"If you feel **dizzy**, stop the practice" became "if you feel a
*headache*" (सिरदर्द) instead of "चक्कर आना". In health instructions this
matters. So the tool works in two steps and stops in between for a person
who knows both languages to read the translation. It also checks a list of
key words (`glossary.csv`) and marks lines where one may be wrong. Add your
own words to that list over time.

The AI voice is clear but plainly a machine voice. For your most important
lessons, a voice recorded by your own team will always sound warmer. You can
still use this tool for the transcript and captions only (`--no-voice`).

## Install on Windows (once)

1. Install **Python 3.12** from python.org (tick "Add python.exe to PATH").
2. Open *PowerShell* and run:
   ```
   winget install Gyan.FFmpeg
   winget install eSpeak-NG.eSpeak-NG
   ```
   If winget cannot find eSpeak NG, download the `.msi` installer from
   github.com/espeak-ng/espeak-ng/releases instead. The Hindi voice needs it.
3. Close and reopen PowerShell.

The first run sets up the rest and downloads the models (about 15 GB). Use a
computer with at least 16 GB of memory. An NVIDIA graphics card makes it
5–10 times faster but is not needed.

## Use it with the Course Studio (recommended)

Upload videos in **Course Studio → Videos** and let this computer do the work:

```
.\lesson-ai.ps1 worker --site https://your-site --key nbw_…
```

The key comes from **Course Studio → Videos → Processing computer → Create a key**. The website and key are remembered in `worker.json`, so afterwards just run `.\lesson-ai.ps1 worker`. Leave the window open: it checks the website every 20 seconds, transcribes and translates new videos, and after someone has checked the translation in the Studio, makes the voice and the protected video and sends it back. See the team guide "The processing computer".

## Use it on its own

```
cd path\to\nirog-academy\tools\ai-lesson
.\lesson-ai.ps1 prepare "C:\Users\you\Downloads\Upload_9x16\Breath awareness.mp4"
```

This listens to the video and translates it. On a normal laptop, expect
about 1–2 minutes of work per minute of video. When it finishes it shows
where the review sheet is, for example `work\breath-awareness\review.csv`.

**Check the translation:** open `review.csv` in Excel. Each row is one
sentence, with the time, the original, the translation and a *check* column.
Correct anything that is wrong (you can also fix the original text, for
example a misheard word). Save it as **CSV UTF-8**.

```
.\lesson-ai.ps1 build breath-awareness
```

This makes the voice and the protected folder `out\breath-awareness\`.
Upload that folder to `wp-content/uploads/nirog-academy/media/` (Hostinger
File Manager), then open **Courses → Course Studio → Video library** and press
**Find newly uploaded videos**. The captions and languages are found
automatically.

### Options

| Option | What it does |
|---|---|
| `--lang hi` | The video is in Hindi (normally detected by itself). |
| `--to hi` | Which language to add (default: Hindi for English videos, English for Hindi videos). |
| `--whisper large-v3` | More accurate listening, slower. `small` is fast for a quick try. |
| `--translator opus` | The fast, smaller translator. |
| `--voice hm_omega` | A man's voice for Hindi. |
| `--no-voice` | Captions and transcript only, no second spoken language. |
| `--original-volume 0.2` | Keep more of the original sound under the new voice (0 to 1). |

On a Mac or Linux the same commands work with `python3 lesson_ai.py …`
after `python3 -m pip install -r requirements.txt` and installing ffmpeg and
espeak-ng.

## What participants see

Under the video: **Transcript** (it follows the video; tap a line to jump
there; search it; download it), **My notes** (notes pinned to a moment in
the video, plus free notes), **Ask & feedback**, and **Downloads**. Under
the player, **CC** turns captions on, and *Listen in* / *Read in* choose the
languages.
