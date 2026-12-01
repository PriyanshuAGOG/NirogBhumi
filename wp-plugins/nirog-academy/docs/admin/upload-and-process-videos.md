---
id: admin-upload-and-process-videos
title: Uploading and processing videos
summary: Upload a video in the Studio, check the transcript and translation, and use it in a lesson.
audience: admin
order: 10
last_reviewed: 2026-12-01
related: admin-processing-computer, admin-create-a-programme
---
# In short

1. **Course Studio → Videos → Upload a video.** Choose the file, give it a title, choose the spoken language (or let it find out) and whether to make an AI voice in the other language.
2. Wait. The processing computer **listens** to the video and **translates** it. The list shows how far it is.
3. When it says **Ready to check**, press **Check translation**. Read every line, correct what is wrong, then press **Approve and make the video**.
4. The processing computer makes the **voice** and the **protected video**. When it says **Ready**, choose it in any lesson (Programmes → the lesson → Video).

Nothing reaches participants until you approve it and choose the video in a lesson.

# What each step means

| Status in the list | What is happening | What you do |
| --- | --- | --- |
| Uploading… | The file is going from your computer to the website. | Keep the page open. A short break in the internet is fine; it carries on. |
| Waiting for the processing computer | The video is in the queue. | Make sure the processing computer is running (the line above the list says so). |
| Listening and translating | Whisper writes down every word; MADLAD-400 translates. Takes about 1–2 minutes per minute of video on a normal computer. | Nothing. |
| **Ready to check** | The transcript and translation are ready. | Check them (below). |
| Making the video | The Hindi (or English) voice is made, and the video is encrypted in several sizes. | Nothing. |
| **Ready** | The video can be used in lessons. | Choose it in a lesson. |
| Stopped | Something went wrong. The reason is shown. | Press **Try again**. If it stops again, see "If this doesn't work". |

# Checking the translation

On the check page, the video plays on the left. Each sentence has its time, the original and the translation. Press the time to hear that moment.

- **Read every line.** In our tests, free translation models made mistakes that matter: "dizzy" became "headache"; "continue for a few more rounds" became "stay at home".
- Lines marked **⚑** contain a key word that may be wrong (for example *dizzy → चक्कर*). The key words are listed under **Videos → Processing computer → Key words**; add your own.
- You can also correct the original, for example a word the AI misheard.
- Keep sentences about as long as the original. A much longer translation makes the AI voice speak faster.
- Changes save by themselves.

After the video is ready you can still correct the transcript and captions here; they change at once. The AI voice only changes when you press **Remake the video with these words**. That needs the original file, so keep "Keep the original file" on in Settings, or upload the video again.

# Videos from YouTube

**Add a YouTube link** puts a YouTube video in the library. YouTube videos are not protected: anyone with the link can watch them. You can add English and Hindi captions to them (**+ English** / **+ हिन्दी** on the video's row, with a `.vtt` or `.srt` file), and participants then get the transcript under the video.

# Replacing a video in a lesson

Upload the new video, wait until it is **Ready**, then open the lesson in Programmes and choose the new video. Participants' progress on the lesson is kept. A video that is no longer in any lesson can be deleted from its **⋯** menu.

# Space on the hosting

Each video is stored in up to four sizes plus the original. The original can be deleted from the video's **⋯** menu once you are happy with it (the video keeps working, but cannot be remade). To never keep originals, turn off **Settings → Original videos**.

# If this doesn't work

| What you see | What to do |
| --- | --- |
| "Waiting for the processing computer (it is not running)" | Start it: on that computer run `.\lesson-ai.ps1 worker` in the helper's folder. |
| The upload stops at the same percentage | Your hosting may limit request sizes. Ask Hostinger support to raise *post_max_size* to at least 16 MB; uploads adapt to the limit automatically. |
| Stopped: "out of space" | The hosting storage is full. Delete originals or unused videos. |
| The translation is very poor | Check that the spoken language was right. Upload again with the language chosen instead of "Find out by itself". |
