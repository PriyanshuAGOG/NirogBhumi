# Nirog Bhumi new website: launch steps and WoW guide

Theme version 1.6.12. File to upload: `nirog-bhumi-theme-upload.zip` (about 45 MB; 17 MB is the WoW video and 20 MB is the booklet PDF already used on the site).

## 1. Put it live

1. Take a full backup of the site (files and database).
2. Go to `Appearance > Themes > Add New > Upload Theme` and choose the zip.
3. WordPress says the theme is already installed. Choose **Replace installed with uploaded**.
4. If the upload is refused because of its size, unzip it on your computer and upload the `nirog-bhumi` folder to `wp-content/themes/` with the Hostinger File Manager.
5. Open the home page once. The theme creates the new pages (WoW, Join, Circle, My WoW page, Our philosophy) by itself. Pages you already have are kept. The Education page is only renamed "Learn", and its address stays `/education/`.
6. Open `Settings > Permalinks` and press **Save**.
7. Clear the cache in WP Super Cache.

To go back, upload the earlier theme zip in the same way. Consultation entries and orders are not touched by either step.

## 2. Fill these in: `WoW > Settings`

| Setting | Why |
|---|---|
| WhatsApp group link | Appears on each person's page after they pay. A batch can also have its own. |
| Places already taken outside the website | Only real people. The site shows "18 people have joined" style counts once 10 have joined. |
| WoW video link | Leave it empty: your WoW video now comes with the theme. Fill it only to show a different one (YouTube, Vimeo or mp4). |
| Gautam's qualifications | The space on the WoW and Founder pages appears once this is filled. |
| GST % and SAC code | 18% and 999293 are our starting values. Please confirm both with your accountant. |

### The programme and its batches: `WoW > Programme and batches`

1. **Choose the programme.** Make it in Courses first, then pick it here. People who have already paid are added too, and a refund closes their lessons.
2. **Founding batch** is ready with 50 places and no date. Until you set one, people read: "Your payment is confirmed and you are enrolled in WoW. We plan to begin in the first week of February. We will email you as soon as the exact date is fixed."
3. **Set the date** when you are sure. Everyone in the batch gets an email, the batch is made in Courses, and lessons open day by day from then. The 7-day guarantee counts from this day.
4. **Add the next batch** before the first one is full. New people then go into it by themselves, and a Circle is never split. If there is no next batch, joining closes.
5. **Move someone** to another batch from their page in `WoW > People`.

Also open Courses to participants (`Courses > Settings`) before the first lesson. Login emails wait until you do.

## 3. Test with real money once

PhonePe could not be tested outside your live site. Before you announce anything:

1. Join WoW yourself and pay.
2. Check the welcome email, the invoice and your own WoW page.
3. Ask for a refund on that page, then approve it in `WoW > Today`.
4. Check that PhonePe returned the money.
5. Book one consultation as well.

If PhonePe refuses a refund from the website, send it from the PhonePe dashboard and press **I have sent it myself**.

## 4. How someone joins

1. `/wow/join/`: choose "Just me" or "A Circle" with any number from two. Name, WhatsApp number, email, two ticks.
2. Straight to PhonePe. There is no cart and no second form.
3. Their own page opens: "Your payment is confirmed", batch, start date, receipt, group link, Circle link, refund button.
4. They get a welcome email with the invoice. The team gets an email too.
5. If payment fails, their details are kept and the page shows one button to pay again. A reminder goes after an hour and the next day, in the daytime only.

## 5. The Circle rules

A Circle can have any number of people from two. Prices for each person, during the founding price and after it:

| People | Founding price | Regular price |
|---|---|---|
| 1 or 2 | ₹990 | ₹1,499 |
| 3 or 4 | ₹891 | ₹1,349 |
| 5 or more | ₹841 | ₹1,274 |

**Paying.** Either each person pays their own share through the Circle link, or one person pays for everyone and the others only add their details. Someone who paid for everyone can add and pay for more places later.

**Inviting.** Anyone in a Circle can share the link on WhatsApp, copy it, or give us names and emails. We send one invitation and at most one reminder. They see who has been invited, who has joined, and who said no.

**Leaving.** Nobody's refund is ever refused because of a Circle, and every refund waits for your approval. A Circle stays open until lessons begin, and we look at its size only once, after the first week.

| What happens | What the website does |
|---|---|
| More people join and the price falls | Earlier people get the difference back after the first week. You approve it in `WoW > Today`. |
| One person leaves a complete Circle | Nothing changes for the others. This is our goodwill. |
| Two or more leave, or the Circle never filled | After the first week, each person chooses once: invite someone, pay the small difference, or take a full refund. Two leaving five means ₹50 each. One person left alone pays ₹149, which brings them to ₹990. |
| Nobody chooses in time | Lessons rest until they choose. |
| Others leave after someone has paid the difference | That person is not asked again. |
| One person paid ₹4,205 for five and four leave | ₹4,205 less one place at ₹990, so ₹3,215 goes back. |
| Someone used the guarantee after lessons began, then joins again | `WoW` shows this to you, and the guarantee is used once per person. |

You can always be kinder than the rule: on a Circle or person you can give 7 more days, or let them keep the price.

## 6. Every day: `WoW > Today`

- **Refunds to approve**: you see the amount, how it was worked out, and how long the person has waited. **Write to them first** opens WhatsApp. **Approve and send** returns the money. You get a daily reminder while one is waiting.
- **Say welcome on WhatsApp**: the message is written for you. Open it, press send, mark it as sent. WordPress cannot send WhatsApp messages by itself. That needs a paid WhatsApp Business service, which can be connected later with the "Webhook link" setting.
- **Messages** tab: change the words of any email.
- **Add a person**: for UPI, cash or bank transfer.
- **People** tab: download everyone as a spreadsheet.

Reminders rely on WordPress's timer, which only runs when someone visits. In Hostinger, add a cron job that opens `https://nirogbhumi.com/wp-cron.php` every 15 minutes.

## 7. What is hidden

**Consultation** is linked only from the "Coming next" page. Its own page, payment, calendar and emails work as before at `/consultation/`, and search engines are asked to leave it out. The diabetes reversal and yoga programmes are described on "Coming next", and their old addresses lead there. Questions about them are kept in `inc/faqs.php`, marked `later`.

The store and the older programme pages send visitors to a current page. (You still see the store while logged in as an administrator, so check in a private window.) All links to the expedition are gone, but `expedition.nirogbhumi.com` is a separate site and stays online until you switch it off in Hostinger. Nothing is deleted. Bring the store or programme pages back with the two boxes in `WoW > Settings > On the website`.
