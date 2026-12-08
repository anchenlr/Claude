# Speaker Hub — Build Playbook (in the order we actually built it)

How the PBS 9.0 Speaker Hub was built, Sept 15 – Oct 31, 2026, stage by stage
in the real order, from the commit history. Each stage lists only what was
needed **at that point** — nothing from later stages.

**Rule for the rebuild: do one stage, test it, then move on. Don't set up
anything from a later stage early.**

Where a stage includes something we tried and replaced, it's marked
**Skip** — go straight to the version that worked.

---

## At a glance

Timing is counted back from the summit start (9.0: **Mon 2 Nov**). The
speaker deadlines on the hub were: basic info **~5 weeks out** (30 Sep),
PowerPack **3 weeks out** (12 Oct), presentation **~2 weeks out** (20 Oct),
promo period **~2 weeks out → summit end** (20 Oct – 6 Nov).

| # | When (vs summit) | Hub sections that appear or change | What it needs |
|---|---|---|---|
| 1 | ~7 weeks out | **All main sections appear:** Do this next, Your details, Your open items, Your checklist (8 items), Key dates, Presentation guidance, PowerPack, Spread the word, Everything in one place, "couldn't find your hub". Buttons are placeholders. | **Fields:** Speaker Info basics + 8 `Hub - *` checkboxes. **Make:** new Get Data + Update Checklist webhooks. |
| 2 | ~7 weeks out | Section nav pill bar added; brand polish everywhere. | Nothing. |
| 3 | ~7 weeks out | Spread the word + Everything in one place: swipe copy, graphics and schedule show "coming soon". Presentation guidance moves onto the page. | **Hub Settings:** new table + record with Email Swipe Copy, Social Swipe Copy, Speaker Graphics, Summit Schedule links. **Make:** Get Data reads Hub Settings. |
| 4 | ~7 weeks out | Your details + Do this next: "Update my details" goes to the real form. | Fillout speaker form. **Make:** fresh Get Data (v2) webhook. |
| 5 | ~7 weeks out | Your open items: basic info + PowerPack status worked out on the page. PowerPack: rules, guide link, full pricing. | **Make:** Get Data returns the PowerPack contribution fields. PowerPack guide doc. |
| 6 | ~7 weeks out | Spread the word: 50/40 commission + ThriveCart signup button. | ThriveCart affiliate program + API token. **Make:** new Push ThriveCart Commission scenario. |
| 7 | ~7 weeks out | Key dates: calendar download. Checklist: community link under "Your setup". | Facebook community link. |
| 8 | ~7 weeks out | Your details + Do this next: edit link reopens the speaker's own row. | **Fields:** Fillout Update Link formula. Fillout set to Update record. **Make:** Get Data returns it. |
| 9 | ~6½ weeks out | Do this next, Your open items, Everything in one place: presentation and PowerPack buttons go to real forms. | Presentation submission page + Presentation Material table. PowerPack Fillout form. **Fields:** Fillout PowerPack Link formula. **Make:** Get Data returns it + presentation lookups. |
| 10 | ~6½ weeks out | Spread the word: 50% only shows once verified. | **Fields:** Verified - PowerPack Contribution. **Make:** Get Data returns it. |
| 11 | 6 weeks out | No hub change — the hub email goes out. | **Fields:** Speaker Hub Link formula, Hub Link Status, First/Last Name (+ Clean). ActiveCampaign field, tag, list, automation. **Make:** new Send Speaker Hub Link scenario. |
| 12 | ~6 weeks out | Checklist wording; Your open items, Do this next, PowerPack: opted-out speakers stop getting reminders. | **Fields:** PowerPack - Not Contributing. **Make:** Get Data returns it. |
| 13 | ~2½ → 2 weeks out | **New section:** Your presentation & live Q&A schedule. Do this next: confirm Q&A time, then a promo-period state. Checklist: Q&A confirm item. Spread the word: promo resource cards, promo toolkit, branding folder. | **Fields:** Time Slot filled for everyone, `Hub - Confirmed Live Q&A Time`, `Hub - Single Live Session`, `Hub - Not Doing Live Q&A`. **Hub Settings:** Promo Toolkit Doc Link. **Make:** Get Data returns the new fields; Update Checklist allows the new checkbox. Separate promo toolkit page. |
| 14 | 2 days out | Live Q&A section: StreamYard guest link. Checklist: "Redeem your free PowerPack" item. | **Fields:** Live Guest Link, `Hub - Redeemed PowerPack`. Speaker PowerPack coupon. **Make:** Get Data returns both; Update Checklist allows the new checkbox. |

**How sure is the Make column?** The page changes and dates come straight
from the commits. Make doesn't keep version history in git, so the Make
changes are worked out from what the page started reading at each stage.
The end result is confirmed against the live scenarios.

---

## Stage 1 — Page skeleton + checklist backend (Sept 15)
Commit `48ae8bb`

**Built:** the whole hub page as a skeleton. It loads a speaker by
`?id=<Airtable record id>`, shows their details, the 3 milestone dates
(basic info / PowerPack / presentation), a timeline, an 8-item checklist that
saves ticks, and sections for presentation, PowerPack and affiliate.
**Every external link was a `#TODO` placeholder** (update details, submit
presentation, submit PowerPack, PowerPack guide, calendar, swipe copy,
graphics, affiliate signup, speaker info page, schedule, community).

**Needed at this point:**
- Airtable `Speaker Info` with the basics: name, company, job title, website,
  bio, headshot, topic, presentation title + description, presentation
  received, video uploaded.
- 8 checklist checkboxes (exact names): `Hub - Add dates to calendar`,
  `Hub - Join speaker community`, `Hub - Decide promotion strategy`,
  `Hub - Set up affiliate account`, `Hub - Schedule emails`,
  `Hub - Schedule social posts`, `Hub - Show up in chat`,
  `Hub - Check out other speakers`.
- Make: **Get Data** webhook (reads the record, returns JSON) and
  **Update Checklist** webhook (filter: only those checkbox names allowed →
  PATCH that one field → respond `{"ok":"true"}`).

**Test:** `/speaker-hub/?id=<test record>` shows real details; a tick stays
ticked after refresh.

---

## Stage 2 — Brand polish (Sept 15)
Commits `2b93972` `94da93e` `c593f4b` `a5234f1` `9b36976` `da33c9a`

**Built:** brand feedback rounds, the section nav pill bar under the hero,
real logo and hero photo.

**Needed at this point:** nothing new outside the page.

---

## Stage 3 — Hub Settings + "coming soon" (Sept 15)
Commits `11875fb` `9ca6a83`

**Built:** email swipe copy, social swipe copy, speaker graphics and summit
schedule links read from a settings table. An empty field shows
"coming soon". Presentation guidance moved inline on the page (no link
needed).

**Needed at this point:**
- New Airtable table **Hub Settings** with one record.
- Get Data reads that record (onerror: Ignore).

---

## Stage 4 — First real form: "Update my details" + fresh webhook (Sept 15)
Commits `2169110` `981746b` `430d7fe`

**Built:** "Update my details" points at the real Fillout speaker form.

**Needed at this point:**
- The Fillout speaker form (`.../pagebuilder-speaker-form`).
- A **new** Get Data webhook + scenario (v2). The first one started
  answering "Accepted" instead of JSON after lots of edits.

**Skip:** don't keep patching a broken webhook. Make a fresh one.

---

## Stage 5 — Status logic + PowerPack rules on the page (Sept 16)
Commits `3e701a3` `5deeaae` `042e0a6` `f36e857` `f81719f` `dbf0159` `cc9c884`

**Built:**
- The page works out "basic info received" itself (bio + headshot + website).
- The page works out "PowerPack received" itself (description + value, files
  or image).
- PowerPack contribution rules, the real **PowerPack guide** link (Drive doc),
  and the full PowerPack pricing structure.

**Needed at this point:**
- Get Data also returns the PowerPack contribution fields (name, value,
  description, files, image).
- The PowerPack guide doc.

**Skip:** replacing the presentation guidance with the guidelines doc
(`042e0a6`) was undone the next commit. Keep the original guidance and add
only what's missing.

---

## Stage 6 — Affiliate / ThriveCart (Sept 15–16)
Commits `d232be3` `c1a72bc` `3e406cc` `4312630` `06b252e`

**Built:**
- Commission shown as a fixed 50% / 40% split worked out on the page.
- The real **ThriveCart affiliate signup** link, made a prominent button.
- **Push ThriveCart Commission** scenario (created Sept 16).

**Needed at this point:**
- ThriveCart affiliate program + signup page + API token.
- Make: Push ThriveCart Commission (iOS button → find verified speakers →
  loop the PowerPack product IDs → 2-sec pause → set custom commission).

**Skip:**
- editable or hardcoded commission percentages;
- an "affiliate dashboard" link, which doesn't exist.

**Not sure from the commits:** when Get Data started looking up each
speaker's affiliate link from ThriveCart. The page asked for it from day one.

---

## Stage 7 — Calendar download + nav polish (Sept 16)
Commits `1facda1` `1ce7044` `e1977a7` `aaff60e`

**Built:** "Add all dates to my calendar" downloads a .ics made in the browser
(3 deadlines, promo period, summit). Community link moved under "Your
setup". Swipe indicator on the nav.

**Needed at this point:** the Facebook community link. Nothing else outside
the page.

---

## Stage 8 — "Update my details" done properly (Sept 16–17)
Commits `175393a` → `2784b77`

**Built:** the edit link resumes the speaker's existing row instead of
creating a new one.

**Needed at this point:**
- Fillout's **Update record** mode on the speaker form.
- Airtable formula field **Fillout Update Link**:
  `"https://simplydigitalshops.fillout.com/pagebuilder-speaker-form?id=" & RECORD_ID()`

**Skip:** Fillout's edit token (`_t=`, the `Fillout Edit Token` field and its
automation). Go straight to `?id=RECORD_ID()`.

---

## Stage 9 — Presentation form + PowerPack form (Sept 17)
Commit `9041fcd`

**Built:** the submit buttons now go to real forms.

**Needed at this point:**
- **Presentation submission** page (`/presentation-info-submission/`). It's a
  separate Fillout form writing to the **Presentation Material** table,
  linked back to the speaker.
- **PowerPack Fillout form** (`/powerpack`), Update-record mode, writing to
  Speaker Info's PowerPack contribution fields.
- Airtable formula field **Fillout PowerPack Link**:
  `"https://simplydigitalshops.fillout.com/powerpack?id=" & RECORD_ID()`

---

## Stage 10 — Commission tied to verification (Sept 18)
Commit `a55d58c`

**Built:** 50% only shows once you've checked the PowerPack contribution.

**Needed at this point:**
- Checkbox **Verified - PowerPack Contribution**, which you tick by hand.
  The commission push uses the same field.
- Get Data returns it.

---

## Stage 11 — Delivery email (Sept 21)
Commits `53b361f` `88c2499`

**Built:** `speaker-hub-email.html` and the **Send Speaker Hub Link**
scenario (created Sept 21).

**Needed at this point:**
- Airtable: **Speaker Hub Link** formula
  (`"https://pagebuildersummit.com/speaker-hub/?id=" & RECORD_ID()`),
  **Hub Link Status** (Not Sent Yet / Ready to Send / Sent), and
  First / Last Name (+ Clean versions).
- ActiveCampaign: hub-link custom field (9.0: field 2), tag (9.0: 32
  "Speaker-hub-sent"), speakers list (9.0: list 1), and the Send Speaker Hub
  automation (9.0: 60) using the email.
- Make: iOS button → find "Ready to Send" rows → upsert AC contact with the
  hub link → add tag → subscribe to list → set row to Sent. Run one record
  at a time.

**Test:** one test row → button → email arrives → link opens the right hub.

**Not sure from the commits:** what starts automation 60 (the tag or the
list). Check in ActiveCampaign.

---

## Stage 12 — Copy + PowerPack opt-out (Sept 22)
Commits `50dab6d` `c03d565` `d958a54` `4c6cb77` `8d2b6bd` `1ae30b9` `ca09d30` `666f58e`

**Built:**
- "Live chat" wording changed to "live Q&A".
- Speakers who opted out of the PowerPack stop getting nagged.
- "Do this next" uses each speaker's own Fillout links.

**Needed at this point:** checkbox **PowerPack - Not Contributing**,
returned by Get Data.

---

## Stage 13 — Live Q&A + promo (Oct 17–21)
Commits `62d57f8` `f819a7b` `ed2101a` `71c16f7` `b903651` `5be370a` `afcc0a4`
`68f7b3b` `f1c589a` `c64b9f7` `2d0bb45`

**Built:**
- **Live Q&A section** (Oct 17) — the first time the schedule mattered.
  The Q&A time shows in NZ / US Pacific / US Eastern (Time Slot + 45 min).
  "Confirm my Q&A time" became a "do this next" action.
- Support for single live sessions and "not doing a live Q&A".
- `#live-qa` links scroll correctly when the page loads.
- No-cache tags so speakers don't see an old version.
- Promo resource cards, the promo toolkit doc, the
  `speaker-promo-toolkit.html` page, the branding folder, and a promo-period
  "do this next" state.

**Needed at this point:**
- **Time Slot** filled in for every speaker (the schedule).
- Checkboxes `Hub - Confirmed Live Q&A Time`,
  `Hub - Single Live Session (no separate Q&A)`, `Hub - Not Doing Live Q&A`.
- Hub Settings: **Promo Toolkit Doc Link**.
- The branding folder (Drive).

---

## Stage 14 — Free PowerPack + live guest links (Oct 31)
Commits `fcbcc80` `1ceaefa`

**Built:** speakers' free PowerPack redemption link (+ checklist item), and
their StreamYard guest link for the live session.

**Needed at this point:**
- Speaker coupon for the PowerPack (9.0: `PBSSPEAKER9`).
- Checkbox `Hub - Redeemed PowerPack`. The Update Checklist filter has to
  allow it too.
- Field **Live Guest Link**.

**Skip:** a "guest link pending" placeholder. Hide the link when a speaker
doesn't have one.

---

## Checklist: 9.0-specific values to change for the new summit

- **Airtable:** base/table IDs (in all Make scenarios), Hub Settings record
  ID, the hub URL in the Speaker Hub Link formula, Fillout form slugs.
- **Make:** new webhook URLs, AC tag/list/custom field IDs, ThriveCart
  product IDs (9.0: 16, 17, 18, 32, 33, 34), commission terms, iOS button.
- **ThriveCart API token:** typed straight into two Make scenarios
  (Get Data, Push Commission). Use a new one and keep it in a Make
  connection.
- **Page CONFIG:** webhook URLs, `SUMMIT_START`, all external links, speaker
  PowerPack coupon, mailto links.
- **Page dates:** milestones (basic info, PowerPack, presentation due) and the
  timeline (promo period, summit dates).
- **Page copy:** summit theme, PowerPack prices and their dates, 50/40
  commission wording, Live Q&A time zones.
- **Images and email:** logo, hero photo, email copy, the AC automation.
