---
id: admin-import-from-json
title: Importing a programme from JSON
summary: Let ChatGPT or Claude write the programme as JSON, paste it, check the preview, and create everything at once.
audience: admin
order: 6
last_reviewed: 2026-12-04
related: admin-the-library, admin-create-a-programme, admin-check-ins
---
# In short

Instead of adding weeks and lessons one by one, you can create a whole programme (weeks, lessons, live sessions and weekly check-ins) from one text in JSON format. An AI assistant such as ChatGPT or Claude writes that text from your plan. Videos, booklets, readings and downloads are matched with the **Library** by their names.

# Steps

1. **Upload the material to the Library first**, with clear names (for example *Gyan Mudra*, *Week 1 booklet*).
2. **Course Studio → Programmes → Import from JSON.**
3. Press **Copy the instruction**. Paste it into ChatGPT or Claude and add your programme below it: your plan, a list of weeks and lessons, or a document. It answers with JSON.
4. Copy that JSON and paste it into **Paste the JSON** (or open a saved .json file). Press **Check it**.
5. The preview shows every week and lesson and, for each, what was found in the Library (✓) and what was not (✕). Close matches are shown with the name that was matched.
6. Choose **A new programme** or **Add these weeks to** an existing programme, and press **Create**.

The programme is created as a **draft**: check it in Programmes, add anything that was not found, and publish it when it is ready.

# What can be in the JSON

| Part | What it does |
| --- | --- |
| `programme` | Title, Hindi title, summary, release (self-paced, batch or all at once), access days, the health and safety note |
| `weeks` | In order. Each week has a title and `items` |
| items with `type` video, audio, booklet, reading | Lessons. `day` = the day it opens (0 = start). `video`, `booklet`, `reading` = Library names; `text` = a reading written in the JSON; `downloads` = Library files; `youtube` = a YouTube link. For an audio lesson use `"type": "audio"` with the Library name in `audio` (or `video`) |
| items with `type` live | A live session with `starts_at` ("2027-01-10 19:00", India time) and `minutes` |
| `checkin` in a week | The week's check-in with its questions (see "Weekly check-ins") |
| `bonus` | Bonus lessons, with a `category` |

Press **Try with the example** on the import page to see every field.

# Good to know

- Names do not have to be exact: "Gyan mudra.mp4" finds *Gyan Mudra*. A name can also include the folder, for example `Programme A/Week 1/Videos/Gyan Mudra`.
- Lessons whose video or booklet was not found are still created; choose the item later with **Choose from the Library**.
- Importing twice creates two programmes. To add more weeks later, choose **Add these weeks to** the programme.
- Read the result before publishing: AI assistants can misread a plan.
