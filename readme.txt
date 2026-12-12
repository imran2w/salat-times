=== Salat Times ===
Contributors: imran2w
Donate link: https://imran.link/
Tags: salat, namaz, prayer times, islam, ramadan
Requires at least: 6.3
Tested up to: 7.2
Stable tag: 4.0.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Daily prayer times and a monthly timetable for any place, with 15 calculation methods, Jama'ah times, a next-prayer countdown and seven languages.

== Description ==

Salat Times shows today's prayer (salat, namaz) times on your site, and a printable monthly timetable. The times are calculated on your own server, so your visitors' pages call no outside service. You can also enter your mosque's own timetable instead.

= Features =

* **Any place:** search 162 listed cities as you type, search any town or address on a map and drag the pin to your mosque, or click "Use my current location". The timezone is filled in for you, and daylight saving time is followed automatically.
* **15 calculation methods:** Muslim World League, ISNA, Egypt, Umm al-Qura (Makkah), Karachi, Tehran, Ja'fari, Gulf, Kuwait, Qatar, Dubai, Singapore, Diyanet (Turkey), France and Russia, plus your own angles.
* **Standard or Hanafi Asr**, rules for high latitudes, and a minute adjustment for each prayer.
* **Optional rows:** Sunrise, Imsak (10 minutes before Fajr) and midnight.
* **Your mosque's timetable:** upload a CSV or Excel (.xlsx) file, starting from a template of calculated times, with or without Jama'ah times. Days it does not cover are calculated.
* **Jama'ah times:** a fixed time or "minutes after it begins" for each prayer, and Jumu'ah times on Fridays.
* **Next prayer** highlighted, with a live countdown.
* **Three layouts:** table, card and a one-line bar. Eight colour schemes, or your theme's colours.
* **Monthly timetable** with Hijri dates, today highlighted, month buttons and a print button.
* **Hijri date** from the Umm al-Qura calendar, with a day adjustment and an option to change it at Maghrib.
* **Seven languages:** English, Arabic, Bangla, Urdu, Indonesian, Malay and Turkish, with their own digits. Change any prayer name or heading on the Wording tab, e.g. Zuhr instead of Dhuhr. Bangla can show time-of-day words (ভোর ৫:১০, বিকাল ৩:৩৫).
* **Blocks, widget and shortcodes**, a dashboard widget, and a live preview on the settings page.
* **Works with page caching:** a cached page fetches fresh times after midnight.

= Shortcodes =

* `[salat_times]`: today's times.
* `[salat_times layout="card" lang="bn" scheme="green"]`: layout `table`, `card` or `bar`; language `en`, `ar`, `bn`, `ur`, `id`, `ms` or `tr`; colours `teal`, `blue`, `sky`, `green`, `orange`, `gray`, `black` or `theme`.
* `[salat_times date="2027-03-01"]`: the times of one day.
* `[salat_timetable]`: this month's timetable. Options: `month="2027-02"`, `nav="no"`, `lang="ar"`.

The version 3 shortcode `[daily_salat_times]` still works.

= For developers =

`salat_times_get( '2027-03-01' )` returns a day's times as HH:MM strings. Filters: `salat_times_cities`, `salat_times_languages`, `salat_times_html`, `salat_times_timetable_html`.

= Credits =

* Calculation formulas after PrayTimes.org by Hamid Zarrabi-Zadeh.
* Map: Leaflet and © OpenStreetMap contributors.
* Developer: [ALI IMRAN](https://imran.link/), imran4dev@gmail.com

== External services ==

This plugin uses OpenStreetMap services **only on its settings page, for administrators, and only after "Pick on map" or "Use my current location" is clicked.** Nothing is loaded from other sites on the front end of your site.

* **Map images** come from OpenStreetMap's tile servers (tile.openstreetmap.org). Your browser sends the visible map area.
* **Place search and place names** use OpenStreetMap Nominatim (nominatim.openstreetmap.org). Your browser sends the words you search for, or the coordinates of the place you picked, to get its name and country.

OpenStreetMap is run by the OpenStreetMap Foundation: [terms of use](https://osmfoundation.org/wiki/Terms_of_Use), [tile usage policy](https://operations.osmfoundation.org/policies/tiles/), [Nominatim usage policy](https://operations.osmfoundation.org/policies/nominatim/), [privacy policy](https://osmfoundation.org/wiki/Privacy_Policy).

The map library, Leaflet 1.9.4 (BSD-2-Clause), is included in the plugin. Prayer times, Hijri dates and timezones are worked out on your own server.

== Installation ==

1. Install and activate the plugin.
2. Go to Settings > Salat Times. Choose whether the times are calculated or come from your mosque's timetable, then set your place (or timezone) and save.
3. Add the "Prayer Times" or "Monthly Prayer Timetable" block, the "Salat Times" widget, or a shortcode.

== Frequently Asked Questions ==

= Which calculation method should I use? =

The one used by your country or local mosque. Karachi is common in Bangladesh, India and Pakistan, ISNA in North America, and Muslim World League in Europe. If the times are a minute or two off from your mosque, use "Adjust by minutes".

= How do I enter my mosque's timetable? =

Go to Settings > Salat Times > Manual timetable, download the template, enter your times in Excel, Google Sheets or LibreOffice, and upload it as CSV or .xlsx. Then choose "My mosque's timetable" on the Settings tab, and check the timezone and place name there.

= Is my location sent anywhere? =

Your visitors' locations are never used or sent. On the settings page only, the map and place search use OpenStreetMap (see External services). "Use my current location" uses your browser's location feature, which asks you first.

= The Hijri date is a day off. =

Where months start after a local moon sighting, choose "−1 day" under Hijri date.

= I updated from version 3. Do I need to do anything? =

Your settings and manual timetable are moved over on the first load, and a notice reminds you to check Settings > Salat Times once. Back up your site before updating, as for any major update. If you used the old "Daily Salat Times" widget, it keeps working; you can replace it with the new "Salat Times" widget or block.

== Screenshots ==

1. Table, card (Bangla) and card (Arabic) layouts, and the one-line bar.
2. The monthly timetable in Bangla.
3. Settings page: pick your place on a map, with a live preview.
4. Uploading your mosque's own timetable from a CSV or Excel file.

== Changelog ==

= 4.0.0 =
* Rewritten. New calculation code with 15 methods, custom angles, high-latitude rules and minute adjustments.
* Location picker: type-to-search city list, a map with place search and a draggable pin (OpenStreetMap), "Use my current location", and the timezone filled in automatically (daylight saving time is followed).
* Jama'ah and Jumu'ah times, next prayer with a countdown.
* Table, card and bar layouts; colour schemes; seven languages with editable names.
* Monthly timetable with a print button.
* Correct Hijri dates (Umm al-Qura).
* Prayer Times and Monthly Timetable blocks, a new widget and a dashboard widget.
* Manual timetable: upload a CSV or Excel (.xlsx) file, download a template or the saved table. Stored in the database and keyed by date, so leap years no longer shift it. Your version 3 file is imported.
* Optional Imsak and midnight rows.
* Settings > Salat Times: settings, Wording and Manual timetable tabs, with a live preview. Settings only show when they apply. Security fixes.
* A notice before updating (from WordPress.org's upgrade notice) and a reminder after updating from version 3 to check the settings.

= 3.7 =
* Ongoing improvements and bug fixes.

= 3.6 =
* Ongoing improvements and bug fixes.

= 1.1 - 3.5 =
* Many changes and improvements.

= 1.0 (13-Dec-2014) =
* First release.

== Upgrade Notice ==

= 4.0.0 =
Major update, rebuilt from scratch. Back up your site first. Settings and your manual timetable move over automatically, but the times may change by a minute or two: check Settings > Salat Times after updating. Needs WordPress 6.3+ and PHP 7.4+.
