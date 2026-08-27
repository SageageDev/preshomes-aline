# Changelog

All notable changes to this plugin are documented here.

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
