# Changelog

## 1.17.3 — 2026-12-18

- **Your own sentence next to the safety tick box.** In a programme's Settings → *Health and safety note* there are now two new boxes, English and Hindi, for the sentence people confirm (for example "I am 18 or older. I do not currently have any medical condition…"). Leave them empty to keep "I have read this and I understand it." Changing the sentence asks everyone to accept again. Import files accept `"safety_confirm"` and `"safety_confirm_hi"`.

## 1.17.2 — 2026-12-18

- **Emails now always show your sender name.** The name set in Courses → Settings → *Email sender name* (default "Nirog Bhumi") is applied at the last moment before sending, so the site title, the theme or another plugin can no longer replace it. The sender *address* is still set by your site or mail plugin.

## 1.17.1 — 2026-12-18

- **A livelier join page, made for phones.** Programme cover, three clear steps (Email, Code, Start), large inputs, a big code box that sends itself the moment the sixth digit is typed, a masked email so people can see where the code went, and a tidy *Send again* button that waits 30 seconds (with a countdown) before it can be used again, next to *Change email*.
- **Codes that fail now say so.** If the server cannot send the email, the person sees a clear message (not a false "we sent it") and the reason is saved in the activity log. A team account that asks for a code is emailed a note saying to log in with its password, instead of getting nothing.
- **Email check.** Courses → Settings has a new *Email check* box: *Send me a test email* shows whether your site can send email, and the exact reason if it cannot.
- **The Open to everyone setting is easier to find.** It now has its own *Who can join* section at the top of a programme's Settings, with the join link to copy.

## 1.17.0 — 2026-12-18

- **Join an open programme with an email code.** For a programme set to *Open to everyone*, Course Studio now shows a **join link** (Programme → Settings). Share it anywhere. A visitor types their name and email, receives a 6-digit code, enters it, and their account is created and they are taken into the programme. No password, no purchase, no manual enrolment. Anyone who follows a lesson or programme link of an open programme while logged out is sent to this page. Codes last 10 minutes, work once, allow 5 tries, and sending is limited per email and per address. People who already have an account get the same code and are logged in. Team (staff) accounts are not allowed to use it and keep using their own login. The one-device rule applies as usual from the first login.

## 1.16.0 — 2026-12-18

- **Open to everyone.** In Course Studio → a programme → Settings, tick *Open to everyone*. Any logged-in person then sees the programme under *Open to everyone* on their Today page and is enrolled automatically the first time they open it, with progress, opening days, check-ins and the access length working as usual. No purchase or manual enrolment is needed. Visitors who are not logged in still have to log in (progress and the one-device rule need an account). Untick it to stop new people joining; people already in keep their access. Import files accept `"open_access": true`. Use Self-paced or All at once for open programmes.
- **Check-ins can be opened by you at any time.** Each check-in now has an **Open now** choice (besides *After the week's lessons* and *On a day*), and a quick button on every check-in in the list to open it for everyone enrolled, or to close that early access again. People who have not answered are notified. Import files accept `"opens": "now"`.
- **A real page-turn sound** in the booklet: a short recording of a page being turned (public-domain, credited in `assets/audio/CREDITS.txt`), played with slight variation each time. If it cannot load, a soft generated sound is used instead.

## 1.15.1 — 2026-12-18

- **Work on many lessons at once in a programme.** In Course Studio → a programme → Weeks (and Bonus), every item has a tick box, and each week, *Not in a week* and the Bonus list have a box to tick all of their items. Shift-click ticks a range. A bar at the bottom of the screen then offers **Move to…** a week, **Publish**, **Make draft** and **Delete** for all ticked items in one go.

## 1.15.0 — 2026-12-18

- **Day 0 is the default.** Every programme now counts its first day as Day 0, a welcome day for introducing the programme. Existing programmes switch over on update; untick *Start counting at Day 0* in Programme → Settings (or set `"day_zero": false` in an import) to call the first day Day 1.
- **No watermark on videos and booklets.** The moving name and phone ending are gone, so nothing distracts from the practice. The Watermark setting is removed.
- **Audio lessons with words on screen (Yoga Nidra).** Audio lessons open in a calm dark player with large play, back/forward 15 seconds, a position bar and full screen. When the audio has captions, the words appear line by line as the voice speaks, like a teleprompter; tap a line to go there, or hide the words to listen with eyes closed. The screen stays awake while the words show.
- **Library: work on many items at once.** *Select all* for what the tab, folder or search shows, shift-click to tick a range, and bulk **Move to…**, **Rename…** (replace a word in every title or add text at the start), **Mark as live recordings / video lessons** and **Delete** (items used in lessons are skipped).

## 1.14.0 — 2026-12-13

- **Day 0.** A programme can start counting at Day 0, a welcome day before Day 1 (Programme → Settings → *Start counting at Day 0*, or `"day_zero": true` in an import). The week list headings and the "Day N" on Today follow it.
- Import instructions explain `day_zero`, `autonext_seconds` and lesson `notes`.

## 1.13.0 — 2026-12-13

- **Our own video controls.** Recorded videos now use Nirog Bhumi's own controls inside the video frame, in place of the browser's: play/pause, back and forward 10 seconds, a position bar you can drag, time, speed (1×, 1.25×, 1.5×, 2×, 0.75×), captions and full screen. A tap shows them; they fade while the video plays. Keyboard: space, ←/→, F, C.
- **Full screen keeps everything.** Full screen now takes the whole player, so the Nirog Bhumi logo with the lesson title, the participant's name watermark, captions and the up-next countdown all stay on screen. On iPhones (which cannot do this) the player fills the screen instead, and Back returns to the page.
- **Captions drawn by the player**, the same in every browser, and they move up while the controls show.
- YouTube lessons keep YouTube's own controls.

## 1.12.0 — 2026-12-13

- **Up next countdown.** A programme can start the next lesson on its own when a video or audio ends (Programme → Settings → *When a video or audio ends*: stay, or 5, 8, 10 or 15 seconds). A ring counts down with the next lesson's name, **Play now** and **Stay here**; the countdown waits while the phone screen is off.
- **The video's own controls only.** The extra row under the video (−10 s, speed, +10 s, CC, full screen) is gone; the same things are in the video's own controls, as on any video site.
- **Captions start off.** Participants turn them on with CC in the video's controls; *Read in* still picks English or हिन्दी.
- **Text under the video.** A lesson's description, precautions (gold box) and sources now sit right below the video, above the transcript. In Course Studio the field is called *About this lesson, precautions and sources*.
- **Day headings.** When several lessons open on the same day, the week list groups them under *Day 1*, *Day 2*, … and numbers them within the day.
- The lesson breadcrumb no longer repeats "Week 1 · Week 1" when a week has no name of its own.

## 1.11.1 — 2026-12-07

- Staff role names are brought up to date on sites first installed under the old name, so **Users → Role** shows Course Manager, Course Coach and Course Participant (not "Academy …").

## 1.11.0 — 2026-12-04

- **Weekly check-ins designed by the programme team** replace the feedback box under every lesson.
  - Each programme has a Check-ins tab with a form builder: rating 1–5, one choice, several choices, yes/no, scale 0–10, short and long answers, with Hindi.
  - A form opens after the week's lessons are finished (optionally at the latest on a day) or on a set day.
  - Starter questions include how the week felt, whether it was hard enough, and whether the mind wandered during meditation. A form can be copied to every week.
  - Participants get a card on Today, a row in the week and a notification, and see a phone-first form.
  - Answers show averages, counts and written answers, with a spreadsheet download.
  - Database version 5 (form responses table).
- **Import a programme from JSON** (Programmes → Import from JSON):
  - copy an instruction for ChatGPT or Claude, paste the JSON it writes, and check a preview that shows which Library videos, booklets, readings and downloads were found;
  - then create a draft programme with weeks, lessons, live sessions, YouTube links and check-ins, or add weeks to an existing programme.
- **Fewer steps on phones:**
  - booklets open straight in the reader from the Library, programme, Today and notifications, and Back returns to where you were;
  - the per-lesson "Ask & feedback" tab and the end-of-video feedback prompt are gone.
- **Full screen** button under every video: the frame with captions and watermark fills the screen (iPhone uses its own player). Full screen now keeps upright videos upright instead of turning the phone sideways.
- **Mobile audit** of every participant page at 360 px and 390 px widths: no sideways scrolling; labels at least 12 px; links and buttons at least 44 px tall on phones (crumbs, Next lesson, Download, Menu, Show password, language switch); the language selector under videos has a proper margin; the reader's Back button no longer shows a focus ring after a tap.
- Questions asked under lessons before this version stay in Courses → Questions & feedback.

## 1.10.0 — 2026-12-02

**The Library** (Course Studio → Library) replaces the video list.

- **What it holds:** every video, audio, live recording, booklet, reading and file, in nested folders.
- **Tabs:** All · Videos · Booklets · Readings · Live recordings · Files. A type tab shows everything of that type in the open folder and below.
- **Finding things:** a folder tree in a sidebar, with the address (breadcrumbs) above the list, and search.
- **Uploads:**
  - files, a whole folder (its folders are kept), or a ZIP;
  - a ZIP is unpacked on the server a few files at a time, safely: unknown types, hidden files and paths leading out of the folder are skipped;
  - files can also be dragged and dropped onto the page, folders included;
  - each file goes to the right type by its extension; uploads are resumable and sized to the host's limits.
- **Organising:**
  - move items by drag and drop onto folders, by selecting several and choosing "Move to…", or from each item's menu;
  - move folders by dragging;
  - rename items and folders;
  - deleting a folder moves its contents up a level, merging same-named folders;
  - items used in lessons are protected from deletion.
- **Folders for a programme:** one click makes Programme / Week n / Videos, Live sessions, Booklets, Readings, Files, plus a Bonus folder.
- **Readings** can be written in the Library. Booklet covers and video lengths are completed by the Studio after an upload.
- **Choose from the Library** in each lesson: for the video, the booklet, the reading text and the downloads. A booklet or reading used in a lesson stays linked, so editing it in the Library updates every lesson using it; "Stop following the Library" ends the link.
- Fixed: uploading a worksheet or chart to a lesson in the Studio could exhaust memory, because finding the private folder re-ran the same upload-folder hook endlessly. The same fix applies to lesson uploads on the classic WordPress screens.
- New team guide: *The Library*.

## 1.9.0 — 2026-12-02

Videos and subtitles work on the website alone. A processing computer is no longer needed.

- **Uploaded videos play directly.** After the upload finishes, the video is ready to use: a private file streamed only to participants who may watch the lesson. The browser reads the length and shape before uploading, and warns when the file may not play everywhere (HEVC).
- **Subtitle editor for every video** (Videos → Subtitles), for uploaded, protected and YouTube videos alike:
  - the video plays beside the lines; each line has a start and end time, English and Hindi;
  - import a `.srt` or `.vtt` per language, or write lines while watching ("+ Add a line at this moment", "start = now");
  - copy all English lines to translate them, then paste the Hindi back line for line, keeping the same times;
  - counters show how many lines are done per language; filters show lines missing Hindi and lines that need a look (overlaps, too long for a phone, or times that did not match on import);
  - saves by itself and is live for participants at once. Participants choose English or हिन्दी with CC, and read the same lines as the transcript.
- Automatic transcripts, translation and the AI voice are now optional (**Settings → Automatic transcripts**, off by default); without them, the Studio shows no processing steps.
- The team guide "Uploading videos and adding subtitles" replaces "Uploading and processing videos".

## 1.8.0 — 2026-12-01

The Course Studio becomes the one place to run the courses, with a clear menu: **Programmes · Videos · Questions · Wording · Help centre · Participants · Settings**.

- **Videos: upload in the browser.**
  - Upload any video file, phone videos included, in pieces; a break in the connection is resumed.
  - Each video then goes through: listening and translating → **check the translation** → making the voice and the protected video → ready.
  - The list shows each video's status and progress, with filters (To check, Being processed, Not in a lesson) and search.
- **Check the translation:**
  - The original plays beside every sentence; press a sentence's time to hear it.
  - English and Hindi can be corrected side by side, and lines with a key word that may be wrong are marked ⚑. Changes save by themselves.
  - Approve to make the video, choosing the AI voice (woman or man).
  - After a video is ready, corrections change its captions and transcript at once, and "Remake the video" makes a new voice.
- **Processing computer.**
  - The AI work runs on a team computer or a server, because normal hosting cannot run AI models.
  - Run `lesson_ai.py worker`; it collects videos from the website, processes them and sends them back. It is connected with a key made in the Studio (only a fingerprint of the key is stored on the site).
  - The Studio shows whether that computer is online. The list of key words to check is edited in the Studio.
- **Wording.**
  - Change any of the 434 sentences participants read, on course pages and in emails, in English and Hindi.
  - Sentences are grouped by screen and can be searched; "only what we changed" lists your edits, and any edit can be put back to the built-in text.
  - Markers such as `%s` are checked so a sentence cannot break.
  - Your wording survives plugin updates.
- **Help centre.**
  - Articles for participants (Help on the course pages, now grouped in sections, with search through the article text and "More in this section") and guides for the team, read in the Studio.
  - Built-in guides can be edited (with "Back to the original") or hidden.
  - You can write your own articles, in Markdown with preview, and add a Hindi version.
  - New team guides: *Using the Course Studio*, *Uploading and processing videos*, *The processing computer*.
- Videos not used in any lesson can be deleted with all their files. The original upload can be deleted to save space; a new setting decides whether originals are kept.
- Numbered steps in guides keep their numbers after a code block.

## 1.7.0 — 2026-12-01

A study panel under every lesson, captions and a second spoken language, and better support for upright phone videos.

- **Study panel** under the video, full width, in place of the uneven notes box on the right. Tabs: **Transcript**, **My notes**, **Ask & feedback** and **Downloads**. It is one box, the same on phones and computers.
- **Transcript** that follows the video: the line being spoken is highlighted and kept in view. Tap a line to jump there (YouTube videos start at that moment). You can search it, choose the language and download it as a text file.
- **Captions:** a **CC** button under the player. Protected videos use the browser's own captions, so they also show in full screen. YouTube lessons show the site's captions over the video.
- **Choose the spoken language:** protected videos with two audio languages show *Listen in: English / हिन्दी*. Hindi screens start in Hindi, and the choice is remembered.
- **Notes pinned to a moment:** "Note at 3:21" saves what to remember with the time; tapping the time plays from there. Free notes stay too (older notes are kept). Notes can be downloaded.
- **Feedback and questions after each lesson:**
  - questions: how useful (1–5), easy to understand (yes/partly/no), what could be explained better, and an optional question for the team;
  - when the video ends, a small invitation appears;
  - new questions are emailed to the support address;
  - staff read and answer them under **Courses → Questions & feedback**. That page shows a count of waiting questions, ratings per lesson and a CSV export.
  - The answer appears under the lesson and as a notification.
- **Captions in the Studio:** in the video library, add English or Hindi captions (.vtt or .srt) to any video, YouTube included. Files are cleaned to plain text and stay private; participants get them through a signed link with the same access check as the video. Protected video folders may include `en.vtt` / `hi.vtt` (or `subs/`), which are picked up by "Find newly uploaded videos".
- **AI lesson helper** (`tools/ai-lesson`, runs on your own computer, free and open models that may be used commercially):
  - Whisper writes the transcript;
  - MADLAD-400 translates English ↔ Hindi;
  - Kokoro reads the translation in a Hindi or English voice over the original sound, turned down;
  - the output is an encrypted folder with both languages and captions.
  - It stops after translating so a person can check the translation in Excel, with a key-word check (`glossary.csv`), because free translation models still make mistakes that matter in health instructions.
- **Upright (9:16) videos:**
  - shown in a tall frame;
  - on computers, the video sits on the left with the study panel beside it;
  - `encode-lesson` now sizes qualities by the short side, so upright videos stay sharp (previously a 9:16 video became 202 px wide at "360p").
- Database version 4 (new feedback table).

## 1.6.1 — 2026-12-01

Lighthouse (mobile) now scores 100 for Performance, Accessibility, Best Practices and SEO on the log-in, Today, programme, lesson, booklet, library and help pages.

- **Search engines:** the public pages (log in, help) may be indexed and have a meta description, canonical address and share preview (WhatsApp/Facebook picture and text). Participant pages need a login, so search engines never see them; they no longer carry a "noindex" rule. Password links, the device screen and notices keep "noindex". While the courses are Closed nothing is indexable.
- **Accessibility:** darker green for "Done"/"Live" labels and darker grey for lessons that open later (contrast now above 4.5:1); the device link on the log-in page says what it is about.
- **Faster pages:** minified CSS and JavaScript (readable files still used when WordPress's SCRIPT_DEBUG is on; `tools/build-assets.sh` rebuilds them); the plugin's own files may be cached by browsers for a year (versioned URLs, `assets/.htaccess`); correctly sized logo (WebP) and booklet covers (srcset); the main picture of a page is requested first.
- **YouTube lessons:** the lesson shows the video's picture with a play button, stored on the site in several sizes; YouTube's player (about 1 MB, with its own cookies) is created only when someone presses play, and starts playing straight away.
- Referrer policy is now `strict-origin-when-cross-origin`, which YouTube needs to play embedded videos.


## 1.6.0 — 2026-11-30

- **Two booklet readers, chosen per device.** Laptops and computers get the interactive 3D book. Phones, tablets and lighter devices get a simple, fast reader: one page at a time, swiped like photos (the browser does the movement), only nearby pages kept in memory, and the 3D library is never downloaded. Measured on an emulated phone with a 4× slower processor and a 40-page photo booklet: 60 frames per second while swiping, first page in about half a second.
- **Smoother 3D book.** Pages are no longer drawn while a page is turning (this caused the stutter); upcoming pages are prepared in advance in a quick version, sharpened once the reader stops on a page; fewer pixels while moving, full sharpness when still; lighter paper material; automatic resolution drop on slow devices. Measured frame time during turns on an emulated phone: 217 ms → 33 ms.
- **Faster under load.** The frequent lesson reports (watch progress, pages read, playing now) are answered by a fast lane before WordPress builds every plugin's REST routes: about 104 ms → 29 ms each. Watch progress is sent every 30 s instead of 15 s (pause, end and leaving the page still report straight away). The per-report rate counter is kept only when a memory cache (Redis/Memcached) is available, removing two database writes per report.
- Load-tested with 2,000 enrolled participants (see docs/developer/testing-and-release.md).


## 1.5.0 — 2026-11-30

- **Booklets as real 3D books.** Opening a booklet now shows it full screen as a book: it glides in sideways, settles, and the cover opens. Pages curl over the spine when turned — tap the page edge, drag the page with a finger or the mouse, use the ‹ › buttons or the arrow keys — with a soft paper sound (made in the browser; can be turned off). On phones one page at a time, tapping moves to the facing page and then turns. A magnifier zooms in with sharper pages (drag or pinch to move; double-tap also zooms). The only controls are Back, page arrows, magnifier, sound and full screen, and they fade while reading. Devices without 3D graphics get a simple scrolling view.
- **Emails** show the Nirog Bhumi lotus mark.
- The old flipbook library is no longer bundled.


## 1.4.0 — 2026-11-25

- **New name: Nirog Bhumi Courses.** Participants and the team no longer see "Academy". The address is now `/courses/`; old `/academy/` links redirect automatically. The WordPress menu is **Courses**.
- **New log-in page**, phone first: a calm photo, "Welcome back", the form, "Log in without a password" folded away, and what is inside the course. The photo can be changed in Settings.
- **Booklet reader**: the booklet page now shows just the book. Tapping it opens a full-screen reader — **Scroll** (pages one under another, − / + to enlarge; the usual choice on phones) or **Book** (real page turns, two-page spreads on computers). Back button closes it, an end card leads to the next lesson, progress and resume as before. "Read the booklet" on Today opens the reader directly.
- **YouTube lessons**: paste a YouTube link in a video lesson and press Use — the title comes from YouTube. YouTube lessons are now tracked (progress, completion, resume) through YouTube's player. The demo programme uses the Nirog Bhumi channel's videos.
- **Google Meet**: connect the clinic's Google account once (Settings → Google Meet); every live session then has **Create Google Meet link**, which creates a calendar event with a Meet link, invites the host, and follows later changes to the title and time. Session pages tell participants that the class opens in Google Meet.
- **Mobile first**: a tab bar at the bottom on phones (Today, Programme, Library, Live, Inbox); video lessons show the video first, edge to edge; big −10 s / speed / +10 s buttons under every video and audio (also for YouTube); full screen turns the phone sideways.
- **For the team**: the Course Studio home shows active participants, people waiting for a batch, device requests, open/closed status and the live sessions of the next 7 days with "Link ready / No link yet". Live session titles are no longer cut short in the list.
- Hindi added for all new participant text. Database version 3 (settings moved to the new name and address).


## 1.3.0 — 2026-11-25

- **Demo programme**: one button (Course Studio or Settings) loads a complete, published demo — four weeks of sample videos, audio, booklets and readings, bonus content, a downloadable worksheet, live sessions of every kind (starting soon, later this week, YouTube Live, past with recording), Hindi names, an Inbox message and a demo participant whose access started nine days ago. One button removes everything it created. The demo participant can log in while the Academy is closed, may use several devices and never gets emails.
- **Fixed: the bottom of Academy pages for logged-in admins.** Academy pages no longer print WordPress's admin toolbar or any theme/plugin head and footer code, which showed up as an unstyled list below the footer. Academy pages are now fully self-contained. The team sees a small team bar instead (open/closed status, Course Studio, Live desk, Dashboard).
- Live sessions in week lists match the rest of the design (no blue tint); past sessions show "Recording" or "Done" in grey, cancelled ones are struck through.
- Booklet pages no longer show the generic "Take your time with this practice" line; the booklet card on Today has room for its title.


## 1.2.0 — 2026-11-25

- **Launch lock**: while the Academy is Closed, every Academy address shows "page not found" to everyone except staff, and no participant emails are sent. Welcome emails for enrollments made meanwhile are held and sent when the Academy opens.
- **Live sessions for a team**: meeting link (Zoom/Meet/Teams) or YouTube Live played inside the Academy; a page for each session with countdown, Join and recording; host, private team notes, attendance, "send reminder now", cancel/restore with automatic notices. New **Live desk** screen for hosts.
- **Booklets as books**: 3D books on the shelf (real cover from the PDF's first page, spine coloured from the cover, thickness from page count), a booklet page with a draggable book, and a **flipbook reader** with real page turns (spreads on computers, single pages on phones), All pages, full screen and keyboard.
- **Design**: header shows only the Nirog Bhumi logo; no green italic accents; Today shows a plain "Up next" panel with the week's progress instead of the decorative arch.
- Hindi added for all new participant text. Database version 2 (attendance table), upgraded automatically.

## 1.1.0 — 2026-11-24

- **Course Studio**: a dedicated app inside WordPress (Academy → Course Studio) for building programmes — weeks, recorded lessons, audio practices, booklets, readings, bonus content and live sessions — with drag and drop, a side panel editor, autosave, PDF and worksheet uploads, a video library and programme settings. The old form screens are no longer in the menu.
- **Booklets**: weekly PDF booklets read inside the Academy (PDF.js, bundled), page-by-page progress, resume on last page, watermark on every page, optional download.
- **Participant area redesigned** in the Nirog Bhumi website's style: plain top menu, large serif headings, numbered rows, booklet covers. New Today page, Library (booklets, bonus, downloads), live sessions shown inside their week, mobile menu.
- **Hindi rewritten** in simple everyday Hindi, keeping common English words (programme, lesson, video, booklet, device…).
- Week names no longer repeat "Week 1" next to the week number.

## 1.0.0 — 2026-11-24

First release.

- Programmes, modules, lessons (video, audio, reading), bonus library, live sessions, private downloads.
- Lesson release: all at once, self-paced, or by batch; optional sequential order.
- Batches with automatic placement, places and coaches.
- WooCommerce/Razorpay: automatic enrollment on payment, revocation on refund/cancel, partial-refund review flag, renewals extend access, payment links for consult-first programmes, guest checkout accounts.
- Single access gate for pages, REST, downloads, playlists and keys.
- One-device rule with self-service email-code change, staff requests, single session and single stream.
- Encrypted HLS (single-file byte-range renditions for low file counts on shared hosting), signed expiring URLs, moving watermark; ffmpeg encode scripts for Mac/Linux and Windows; folder importer.
- Watch tracking in 5-second buckets with server-side time budget; resume; notes.
- Notifications: in-app bell; welcome, lesson unlocked digest, nudges, live reminders, expiry warnings, device and announcement emails; participant email preferences.
- Admin: overview, enrollments, participant page, batches, device requests, announcements, reports with CSV, video import, audit log, settings with health check, in-product guides, sample programme.
- English and Hindi interface; Hindi content fields with English fallback.
- WP-CLI commands; integration and end-to-end tests; participant, team and developer documentation.
