# Presbyterian Homes – Gravity Forms to Aline CRM

Sends Presbyterian Homes form submissions to Aline as prospects. Forms only need their visible fields: no script blocks and no hidden mapping fields.

## Setup

1. Install and activate the plugin (folder `preshomes-aline`). Gravity Forms 2.8+ is required.
2. **Forms > Settings > Aline CRM**: enter the Endpoint URL, Portal ID and API keys. Check the mapping lists:
   - **Communities**: `slug or name | Aline NameUnique`. Page slugs, Events Manager category slugs and names (e.g. "The Moorings of Arlington Heights") all match.
   - **Interested In**: `form answer | Care Level | Expansion Status`.
   - **Market Source by utm_source**: `text in utm_source | Market Source`.
3. On each form, **Settings > Aline CRM > Add New**:
   - Map First Name, Last Name, Email, Phone and Message.
   - Map **Interested In** to one of the "I'm Interested In" dropdowns. If a form has several shown by conditional logic, map any one; the visible one with the same label is used.
   - Map **Community** only if the form has a Community field (e.g. the blog layouts' `field_values="community=…"`, or the Event Form's Category). Otherwise the community comes from the event or the page the form is on.
   - Referral Form: choose "The person they are referring" and map the friend's fields.
   - Use **Condition** to skip leads that shouldn't go to Aline (careers, vendors, volunteers).

## What gets sent

- A new Aline individual (type prospect, Status Code "Not Yet Classified") with the webform activity, in the resolved community.
- Care Level, Expansion Status, UTM Source/Medium/Campaign/Id, GCLID and Market Source, sent only when they have a value.
- A note with the message, every other answered field, the event name and date, the page, and all tracking values.

Each entry gets a note with the result ("Sent to Aline (WestminsterPlace, Memory Care, PPC Form Fills): individual #…") or the error.

## Attribution

`js/attribution.js` runs on every page. A visit with UTMs or click IDs replaces the stored values; a visit from another site with no UTMs is stored only when nothing is stored yet; direct visits change nothing. The cookie is `pha_attr` (first-party, 90 days). Values are saved on the entry as `pha_*` entry meta, so they show as entry columns and in exports.

## Troubleshooting

Turn on **Forms > Settings > Logging** for "Presbyterian Homes - Aline CRM". The plugin never writes its own log file.
