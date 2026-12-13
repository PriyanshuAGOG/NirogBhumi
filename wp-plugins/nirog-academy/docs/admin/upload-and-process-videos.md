---
id: admin-upload-and-process-videos
title: Uploading videos and adding subtitles
summary: Upload a video in the Studio, give it English and Hindi subtitles, and use it in a lesson.
audience: admin
order: 10
last_reviewed: 2026-12-02
related: admin-create-a-programme, admin-processing-computer
---
# In short

1. **Course Studio → Library → Upload.** Choose the file and give it a title. When the upload finishes, the video is ready: it plays as a private video that only participants of the lesson can open.
2. Press **Subtitles** on the video and add the English and Hindi lines (below).
3. Choose the video in a lesson: **Programmes → the lesson → Choose from the Library**.

Captions start off. Participants turn them on with **CC** in the video's own controls and choose **English** or **हिन्दी**. The same lines appear as the transcript under the video.

# Adding subtitles

The subtitle page shows the video on the left and the lines on the right: each line has a start and end time, the English text and the Hindi text. Press **▶** on a line to hear it. Everything saves by itself and is live for participants straight away.

There are three ways to fill it:

| Way | How |
| --- | --- |
| **Import a file** | **Import English file** or **Import Hindi file** with a `.srt` or `.vtt` subtitle file. |
| **Write them** | Play the video and at the start of each sentence press **+ Add a line at this moment**, then type. **start = now** moves a line's start to the current moment. |
| **Paste a translation** | When the English lines are ready, press **Copy all English lines**, translate them with any tool you trust (one line for each line), then **Paste हिन्दी lines**. The Hindi goes into the same lines, with the same times. |

The counters at the top show how many lines have English and Hindi. **Missing हिन्दी** lists lines without Hindi; **Needs a look** lists lines whose times overlap, that are too long for a phone, or that did not match when a file was imported.

## Getting English subtitles for free

YouTube makes automatic subtitles for videos uploaded to it, even private ones. In YouTube Studio open the video → **Subtitles** → the automatic English (or Hindi) track → **⋯ → Download → .srt**. Correct it here after importing. YouTube's automatic subtitles have no punctuation and some mistakes, so read them through.

## Precision

- Every line must be **read by a person** before it is used, especially health instructions. Machine translation can turn "dizzy" into "headache".
- A Hindi file **translated from the English file** keeps the same times and fills the lines one for one. A Hindi file made separately usually has other times; the lines that did not match are marked under **Needs a look**.
- Keep each line short enough to read in its time: about 2 short lines on a phone (under 110 characters).

# YouTube videos

**Add a YouTube link** puts a YouTube video in the library. Subtitles work the same way (press **Subtitles**). YouTube videos are not protected: anyone with the link can watch them.

# Which video files work best

Use **MP4 (H.264)**. Most phones and cameras record this. Some iPhones save **HEVC** videos that do not play in every browser; the upload window warns you when your browser cannot play the file. Then share or export the video as MP4 (for example with "Most compatible" in the iPhone camera settings) and upload that.

Uploaded videos are streamed through the website to each participant who may watch the lesson, and the link cannot be shared. They are not encrypted like videos made with `encode-lesson`; for your most valuable recordings you can still use that tool (see "Protected video folders made by hand").

# Replacing or deleting a video

Upload the new video, then choose it in the lesson. A video that is no longer in any lesson can be deleted from its **⋯** menu.

# Optional: automatic transcripts and an AI voice

If you later want transcripts, translations and a Hindi voice made automatically, turn on **Settings → Automatic transcripts** and set up a processing computer (see "The processing computer"). Until then, nothing else is needed.

# If this doesn't work

| What you see | What to do |
| --- | --- |
| The upload stops at the same percentage | Your hosting may limit request sizes. Ask Hostinger support to raise *post_max_size* to at least 16 MB. |
| The video does not play on some phones | It is probably HEVC. Upload an MP4 (H.264) version. |
| A long video takes a while to start | It was saved with its index at the end. Exporting it again from a video app usually fixes this. |
| Imported Hindi lines landed in the wrong places | The file's times differ from the English lines. Fix the lines under **Needs a look**, or translate from the English lines instead (Copy, then Paste). |
