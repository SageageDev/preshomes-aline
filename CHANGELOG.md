# Changelog

All notable changes to this plugin are documented here.

## 0.2.0 — 2026-10-19

Rewritten for the new Presbyterian Homes site (`phc-presbyterian-homes-newbld`). Forms no longer need script blocks or hidden mapping fields. This version is **not** a drop-in update for the current live site: it uses a new add-on slug (`preshomes-aline`) and new settings, so feeds and API keys are set up fresh. See README.md.

### Changed
- **No form scripts.** The plugin loads `js/attribution.js` on every page. It keeps the visit's UTMs, click IDs (gclid, fbclid, msclkid) and external referrer in a first-party cookie (`pha_attr`, 90 days), so attribution survives browsing to another page before submitting. The values are saved on each entry (entry meta `pha_*`, available as entry list columns and in exports).
- **Community** comes from, in order: a mapped Community field (name, slug or NameUnique), the Events Manager event category, the community page in the URL or the page's parents, then a Default Community setting. The slug-to-NameUnique list is a setting.
- **Interested In** is one mapped field. A settings table turns each answer into Aline Care Level and Expansion Status (e.g. "Expansion" → Independent Living + "1. Active Interest"). If the mapped dropdown is hidden by conditional logic, the visible dropdown with the same label is used. This replaces the six hidden CareType fields.
- **Market Source** is worked out from the attribution using Presbyterian's Aline list: PPC Form Fills, Paid Social Media, Social Media/Facebook, Web: Programmatic Ads, EMAIL BLAST, Web: Organic Search, else WEBSITE. utm_source overrides (A Place for Mom, Caring.com, Conversion Logix) are a setting; a feed can also force a value.
- **Referral feeds**: a feed can make the referred person the prospect (Market Source "Referral: Resident"), with the referrer in the note.
- **"Don't send" cases** use the feed's own condition instead of a NOTrigger field and script.
- **Aline note** now carries the message, every other answered field, the event name and date, the page, and the tracking values.
- **Every lead is sent as a create.** In 232 logged live submissions the old look-up-by-email-then-update path never matched; Aline merges repeat people itself (`isduplicate`). Returning visitors' messages are now kept (the old update path dropped them).
- **Timeouts are not retried** (the lead may already exist in Aline); the entry gets an error note saying to check Aline. Refused keys and connection failures retry once with the secondary key.
- **Logging** uses Gravity Forms logging (Forms > Settings > Logging) instead of a `debug.log` in the plugin folder, which grew without limit and held every prospect's details (WP Engine blocks it from the web, but other hosts may not). Results are also written as entry notes.
- Settings moved to Forms > Settings > Aline CRM; API keys use password fields.

### Removed
- Inquiring For / loved-one handling (the live forms always sent "Myself"), Apartment Preference (it defaulted to "Apartments" for every lead), the NOTrigger field, the `var_dump` that printed the feed on submit, and the Timezone ID setting.

## 0.1.3 — 2026-08-27

### Fixed
- **Duplicate CRM entries on API timeout.** `wp_remote_get`/`wp_remote_post` calls to the Enquire/Aline API had no explicit `timeout`, so they fell back to WordPress's 5-second default. The API routinely took longer than that to respond, which was logged as a failure even when the request had actually succeeded server-side. The plugin's automatic retry-with-secondary-key logic would then resend the same "create individual" request, creating a duplicate record (e.g. Ann Grice appearing twice). All requests now use a 30-second timeout, and a failed "create" POST re-checks by email before retrying, so a slow-but-successful request is no longer duplicated.

### Changed
- All debug logging now goes through a single `logDebug()` helper that prefixes each line with a timestamp (`current_time('mysql')`). Previously, `error_log(..., 3, $file)` wrote raw untimestamped text, and a few calls were missing the file argument entirely, sending them to PHP's default error log instead of `debug.log` — both made past incidents hard to trace.
- `debug.log` is now automatically rotated once it exceeds 5MB (moved to `debug.log.1`, one backup kept) instead of growing unbounded. The pre-existing 27MB log was rotated to `debug.log.1` as part of this release.
- **Renamed and rebranded for this repo.** This plugin (repo: `preshomes-aline`) is specifically for Presbyterian Homes; a separate community has its own copy under a different name. Renamed `gravity-api-trap.php` → `preshomes-aline.php` and `class-gfapitrap.php` → `class-preshomes-aline.php`, and renamed the PHP class/function/constant names (`GFAPITrap` → `PresHomesAlineFeed`, etc.) so the two plugins can't collide if ever active on the same WordPress install. The Gravity Forms addon `_slug` (`gravity-api-trap`) and the `gravity_api_trap_*` option names were deliberately left unchanged, since this plugin is already live — changing either would orphan the existing feed configuration and saved API credentials on deployment.
- `debug.log` and `debug.log.1` are now gitignored — they contain real prospect PII (names, emails, phone numbers) and shouldn't be committed to version control.

## 0.1.2 and earlier

No changelog was kept prior to 0.1.3.
