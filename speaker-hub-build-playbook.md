# Speaker Hub — Build Playbook (rebuild for a new summit)

How the PBS 9.0 Speaker Hub was built (Sept 15 – Oct 31, 2026), reconstructed
from the git history and the live Make / Airtable setup. Steps are in build
order. **Do one phase at a time — finish and test it before starting the next.**

Source of truth: commits `48ae8bb` → `fcbcc80` on `claude/zen-carson-35jvio`,
`speaker-hub-template.html`, `speaker-hub-email.html`, and the four Make
scenarios listed in Phase 3.

---

## Phase 0 — Before you start (what must already exist)

1. **Airtable base** with a `Speaker Info` table — one row per speaker (name,
   email, bio, headshot, website, company, job title, time zone, Time Slot,
   topic/description, PowerPack contribution fields, Live Q&A fields).
   9.0 used base `appopyUiFU6NMIdy8`, table `tblHXhUUNsZsFwvri`.
2. **Fillout speaker form** that writes into that table
   (9.0: `simplydigitalshops.fillout.com/pagebuilder-speaker-form`), plus a
   separate **PowerPack form** (9.0: `.../powerpack`). Both need Fillout's
   *Update record* Airtable integration, keyed off `?id=<record id>`, so a
   speaker editing from the hub updates their existing row instead of
   creating a new one.
3. **ThriveCart** affiliate program for the PowerPack, with an API token.
4. **ActiveCampaign**: a speakers list, a custom field for the hub link,
   a tag to mark "hub sent", and an automation that sends the hub email.

Done when: a test speaker can submit the Fillout form and a row appears in
Speaker Info.

---

## Phase 1 — Airtable fields the hub needs

Add these to `Speaker Info` (9.0 field IDs in brackets):

1. **Speaker Hub Link** (formula, `fld2ADluVvpx5Yrn8`)
   `"https://pagebuildersummit.com/speaker-hub/?id=" & RECORD_ID()`
2. **Fillout Update Link** (formula, `fldVHpTEf7PRqsEDP`)
   `"https://simplydigitalshops.fillout.com/pagebuilder-speaker-form?id=" & RECORD_ID()`
3. **Fillout PowerPack Link** (formula, `fldIP0PcOgD6IzZOD`)
   `"https://simplydigitalshops.fillout.com/powerpack?id=" & RECORD_ID()`
4. **First Name / Last Name** (AI text) + **First Name Clean / Last Name
   Clean** (formula — `REGEX_EXTRACT` the `"value":"…"` out of the AI field,
   fall back to the raw value). Used for the AC contact name.
5. **Hub Link Status** (single select: Not Sent Yet / Ready to Send / Sent).
6. **10 checklist checkboxes** (exact names matter — the Update Checklist
   scenario whitelists them):
   `Hub - Add dates to calendar`, `Hub - Join speaker community`,
   `Hub - Decide promotion strategy`, `Hub - Set up affiliate account`,
   `Hub - Schedule emails`, `Hub - Schedule social posts`,
   `Hub - Show up in chat`, `Hub - Check out other speakers`,
   `Hub - Confirmed Live Q&A Time`, `Hub - Redeemed PowerPack`.
7. **Verified - PowerPack Contribution** (checkbox — tick only once you've
   checked the submission is real; drives the 50% commission push).
8. **PowerPack - Not Contributing** (checkbox — stops the hub nagging
   speakers who opted out).
9. **ThriveCart Affiliate ID** (text — fallback when lookup by email fails).
10. **Live Q&A fields** (added later, Phase 6): `Live Guest Link`,
    `Hub - Not Doing Live Q&A`, `Hub - Single Live Session (no separate Q&A)`,
    and **Live Session Start** (formula: Time Slot + 45 min, or the Time Slot
    itself for single live sessions; blank if not doing a live Q&A).

Then create a **Hub Settings** table (one record) holding the links that are
the same for every speaker: Email Swipe Copy Link, Social Swipe Copy Link,
Speaker Graphics Link, Summit Schedule Link, Promo Toolkit Doc Link.
(9.0: table `tblkMqDNe7VJiirvb`, record `recSOkAdQtmga0EiW`.) Empty = the hub
shows "coming soon" for that link.

Done when: a test row shows a working Speaker Hub Link and Fillout links.

---

## Phase 2 — The hub page (front end, built with mock data first)

File: `speaker-hub-template.html`, deployed as `/speaker-hub/index.html`.
9.0 built the page first against demo data, then wired it up.

1. **Build the page shell** — hero with logo + photo, brand colors/fonts.
   Do brand feedback rounds here, before wiring anything.
2. **Sections, top to bottom**: Do this next → Your details → What's due
   (milestone pills) → Your checklist → Timeline → Live Q&A (hidden until it
   has data) → Presentation guidance → PowerPack guidance → Affiliate & promo
   → All links → plus a "We couldn't find your hub" error state.
3. **Section nav**: a status-aware pill bar under the hero, with a fade mask
   and explicit "swipe" label when it overflows (desktop too).
4. **"Coming soon" gating** for swipe copy, graphics and the summit schedule
   — shown only when the Hub Settings link is empty. (Don't use "coming soon"
   for things that just don't apply to a speaker — hide those.)
5. **Computed in the browser, not in Make**: `basicInfoReceived`
   (bio + headshot + website) and `contributionInUpsell`
   (description + value + files or image). Keeps the Make scenario simple.
6. **Commission display**: shows 40%, switches to 50% only when
   `verifiedPowerpack` is true. Don't hardcode a guess.
7. **"Add all dates to my calendar"**: a working .ics download.
8. **No-cache meta tags** so speakers never see a stale version.

Done when: the page renders correctly from demo data on phone and desktop.

---

## Phase 3 — Make scenarios (backend)

Create these four. **Build each webhook fresh** — 9.0's first Get Data
scenario started answering "Accepted" instead of JSON after many blueprint
edits, so a brand new webhook + scenario (v2) replaced it.

1. **Speaker Hub - Get Data** (9.0 live: `6287724`, "v2")
   - Webhook receives `?id=<record id>`
   - Airtable *Get a record* → Speaker Info row
   - Airtable *Get a record* → the Hub Settings record (onerror: Ignore)
   - HTTP POST `https://thrivecart.com/api/external/affiliate` with
     `affiliate_id = <speaker email>` → speaker's affiliate link
     (onerror: Resume with empty products, so a missing affiliate doesn't
     break the hub)
   - *Webhook response* → JSON with the speaker's details, presentation +
     PowerPack status, Live Q&A fields, affiliate link, Fillout links, Hub
     Settings links, and the 10 `chk*` checklist booleans.
2. **Speaker Hub - Update Checklist** (9.0: `6279853`)
   - Webhook receives POST `{id, item, checked}`
   - **Filter**: `item` must equal one of the 10 `Hub - *` field names
     (this whitelist is the security guard — don't drop it)
   - Airtable *Make an API call*: PATCH that one checkbox on that record
   - *Webhook response* `{"ok":"true"}`
3. **Send Speaker Hub Link** (9.0: `6347253`, iOS button trigger)
   - Search Speaker Info where `Hub Link Status = 'Ready to Send'`
   - AC *upsert contact* (first name = First Name Clean, falling back to
     Name; hub link into the hub-link custom field)
   - AC *add tag* (9.0: tag 32 "Speaker-hub-sent")
   - AC *subscribe to list* (9.0: list 1 "Summit Speakers")
   - Airtable: set `Hub Link Status = Sent`
   - Run sequentially (one record at a time)
4. **Push ThriveCart Commission** (9.0: `6291105`, iOS button trigger)
   - Search where `Verified - PowerPack Contribution = TRUE()`
   - Iterate the PowerPack ThriveCart product IDs (9.0: 16, 17, 18, 32, 33, 34)
   - 2-second sleep between calls (rate limit)
   - POST `.../affiliates/<ThriveCart Affiliate ID or email>/custom_commissions`
     with 50% upfront + 50% bump, manual payout, 30-day balance delay

Then paste the Get Data and Update Checklist webhook URLs into the page's
`CONFIG.GET_DATA_URL` / `CONFIG.UPDATE_CHECKLIST_URL`.

Done when: `/speaker-hub/?id=<test record>` loads real data and ticking a
checklist item sticks after refresh.

---

## Phase 4 — Wire in the real links

In the page's `CONFIG`:
1. "Update my details" → the **Fillout Update Link** from Airtable (not
   Fillout's edit token — 9.0 tried that first and switched to `?id=`).
2. Submit presentation → presentation submission page.
3. Submit PowerPack → the **Fillout PowerPack Link**.
4. ThriveCart affiliate signup page (make this CTA prominent).
5. Speaker info page, speaker community (Facebook group), branding folder.
6. PowerPack guide doc, presentation guidelines.

Done when: every button in "All links" goes somewhere real.

---

## Phase 5 — Delivery email

1. Build `speaker-hub-email.html` (table-based email, logo, `%FIRSTNAME%`,
   hub button = `%SPEAKER_HUB_LINK%` custom field). Sign off "Anchen".
2. In ActiveCampaign, set up the "Send Speaker Hub" automation (9.0:
   automation 60) to send it. **Check what triggers it** (tag or list
   subscribe) — Make doesn't add contacts to this automation directly.
3. Test end to end: set one test row to Ready to Send → press the iOS
   button → email arrives → link opens the right hub → row shows Sent.

---

## Phase 6 — Later additions (add as the summit gets closer)

These came in Oct, once the schedule existed:
1. **Live Q&A section** — time shown in NZ / US Pacific / US Eastern,
   confirm-time checkbox, support for single live sessions and a
   "not doing a live Q&A" option. Direct `#live-qa` anchor links must
   scroll correctly on load.
2. **Promo resource cards** in Affiliate & promo (swipe copy, graphics,
   promo toolkit doc, branding folder) + a promo-period "Do this next" state.
3. **Speaker Promo Toolkit** page (`speaker-promo-toolkit.html`).
4. **Free PowerPack redemption** link for speakers + **live guest links**
   (StreamYard) — only shown when the speaker has one.
5. **Speaker update emails** through the run-up (`speaker-update-email*.html`).

---

## Checklist: every 9.0-specific value to change

- **Airtable**: base/table IDs (in all 4 scenarios), Hub Settings record ID,
  the hub URL inside the Speaker Hub Link formula, Fillout form slugs.
- **Make**: both webhook URLs (make new ones), AC tag/list/custom field IDs,
  ThriveCart product IDs, commission terms, iOS button + device.
- **ThriveCart API token**: currently pasted in plain text in two module
  headers (Get Data module 7, Push Commission module 3). Rotate it and use a
  Make connection/keychain in the new build.
- **Page CONFIG**: webhook URLs, `SUMMIT_START`, all external links,
  PowerPack redeem coupon (9.0: `PBSSPEAKER9`), mailto links.
- **Page dates**: `MILESTONES` (basic info, PowerPack, presentation due) and
  `TIMELINE` (promo period, summit dates).
- **Page copy**: summit theme ("What's Working Now"), PowerPack prices
  ($47 / $97 / $147 tiers and their dates), commission 50/40 wording,
  Live Q&A time zones.
- **Images**: logo + hero photo URLs.
- **Email**: copy, logo, and the AC automation.

## Not recorded anywhere I could read (check manually)

- What starts AC automation 60 (tag 32 or the list subscribe).
- The Fillout-side setup (field mappings, Update record integration).
- Which PowerPack tier each ThriveCart product ID (16–18, 32–34) is.
