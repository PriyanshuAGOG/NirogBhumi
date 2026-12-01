---
id: admin-prepare-and-upload-videos
title: Protected video folders made by hand (advanced)
summary: Making the protected folder on your own computer and uploading it with File Manager. Most videos are simpler to upload in the Studio.
audience: admin
order: 30
last_reviewed: 2026-11-24
related: admin-create-a-programme, admin-security-and-backups
---
# In short

> The simplest way is now **Course Studio → Videos → Upload a video** (see "Uploading and processing videos"). This guide is for making the protected folder yourself.

Each lesson video is converted **on your computer** into an encrypted format (HLS), uploaded as a folder, then registered with one click. The original MP4 never goes on the website. This is free; it uses your hosting's storage and bandwidth.

# One-time setup on your computer

- **Windows:** open PowerShell and run `winget install Gyan.FFmpeg`. Copy `tools/encode-lesson.ps1` from the plugin to a folder for your videos.
- **Mac:** install Homebrew, then `brew install ffmpeg`. Copy `tools/encode-lesson.sh`.

# Convert a video

1. Put the edited MP4 in your videos folder. Use a clear name, for example `week-1-breath-awareness.mp4`.
2. Run:
   - Windows: `.\encode-lesson.ps1 week-1-breath-awareness.mp4`
   - Mac: `./encode-lesson.sh week-1-breath-awareness.mp4`
   - Audio-only lesson (Yoga Nidra, pranayama): add `-Audio` (Windows) or `--audio` (Mac).
3. A folder with the same name appears, containing `master.m3u8`, three quality folders (360p, 540p, 720p) and `enc.key`.

A 20-minute lesson takes a few minutes to convert and is roughly 300–400 MB in total.

# Upload

1. hPanel → **Files → File Manager** (or an SFTP app such as FileZilla).
2. Open `public_html/wp-content/uploads/nirog-academy/media/`.
3. Upload the **whole folder** (zip it, upload, then "Extract" in File Manager).
4. **Courses → Course Studio → Video library → Find newly uploaded videos** (or Courses → Import Videos).
5. The video appears in the Studio's **Video library** with status **Ready**. The key has been moved to a private folder.

# Add it to a lesson

In the Course Studio, open the lesson → **From the video library** → choose the video. It saves automatically.

# Other sources

In the Studio's **Video library → Or link a video** you can also add:

- **YouTube** (Public or Unlisted) — free and fast. Paste the link and the title is filled in from YouTube. The video plays inside the lesson, viewing is tracked and the lesson remembers where the participant stopped. It is *not protected*: anyone with the link can watch, and the one-device rule does not apply to it. Good for videos you already share publicly; use protected videos for paid content. The video must allow embedding (YouTube Studio → video → Show more → **Allow embedding**).

Quickest way: in a video lesson in the Studio, paste the YouTube link into **Or paste a YouTube link** and press **Use**.
- **External video service** — an HLS or MP4 link from a paid service such as Bunny Stream, if hosting bandwidth becomes a problem. Lessons do not need to change; only the Video Library entry.

# Transcript, captions and a second spoken language

For a transcript, English and Hindi captions and a Hindi (or English) AI voice, use
**`tools/ai-lesson`** instead of `encode-lesson`. It makes the same kind of protected
folder, with the languages inside. It runs on your own computer with free models; see
`tools/ai-lesson/README.md` for installation.

1. `.\lesson-ai.ps1 prepare "video.mp4"`: listens to the video and translates it.
2. Open `work\<name>\review.csv` in Excel. **A person who knows both languages must read
   every line**: free translation models still make mistakes that matter (in our tests,
   "dizzy" became "headache", and "continue for a few more rounds" became "stay at home").
   Lines with a key word that may be wrong are marked in the *check* column
   (key words are in `glossary.csv`; add your own).
3. `.\lesson-ai.ps1 build <name>`: makes the voice and the folder `out\<name>`. Upload and
   import it as usual.

**Captions only, any video (YouTube too):** in **Course Studio → Video library**, use
*+ English captions* / *+ हिन्दी captions* on the video's row and choose a `.vtt` or
`.srt` file. A protected folder may also contain `en.vtt` and `hi.vtt` (or a `subs/`
folder) before you upload it.

**Upright (9:16) phone videos** are fine: both tools keep them sharp, and lessons show them
in a tall frame with the study panel beside the video on computers.

# Hosting limits (Hostinger)

- Shared plans limit the **number of files** (inodes). The script writes each quality as one file, so a lesson is only about 8 files.
- "Unlimited" bandwidth plans still have fair-use rules. Check with Hostinger support before large launches; if video traffic becomes a problem, move busy videos to an external service.

# If this doesn't work

| Status / problem | Fix |
| --- | --- |
| "No master.m3u8 inside" | You uploaded the parent folder or a single file. Upload the lesson folder itself. |
| "No enc.key found" | Re-run the script; do not delete enc.key before importing. |
| "Folder names may only use letters, numbers, - and _" | Rename the folder, e.g. `week-1-breath`. |
| Video plays for staff but not participants | Check the lesson is released and the participant's access is active. |
