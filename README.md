# Salat Times

[![WordPress Plugin Version](https://img.shields.io/wordpress/plugin/v/salat-times)](https://wordpress.org/plugins/salat-times/)
[![WordPress Plugin Active Installs](https://img.shields.io/wordpress/plugin/installs/salat-times)](https://wordpress.org/plugins/salat-times/)
[![WordPress Plugin Rating](https://img.shields.io/wordpress/plugin/stars/salat-times)](https://wordpress.org/plugins/salat-times/#reviews)
[![WordPress Tested](https://img.shields.io/wordpress/plugin/tested/salat-times)](https://wordpress.org/plugins/salat-times/)
[![PHP](https://img.shields.io/badge/php-%3E%3D7.4-777bb4)](https://www.php.net/)
[![License: GPL v2+](https://img.shields.io/badge/license-GPLv2%2B-blue)](https://www.gnu.org/licenses/gpl-2.0.html)

![Salat Times banner](.wordpress-org/banner-772x250.jpg)

A WordPress plugin that shows daily prayer (salat, namaz) times and a printable monthly timetable for any place. It supports 15 calculation methods, Jama'ah times, a countdown to the next prayer and seven languages.

Times are calculated on your own server, so your visitors' pages never call an outside service. You can also upload your mosque's own timetable instead.

**[Download from WordPress.org](https://wordpress.org/plugins/salat-times/)**

## Features

- **Any place.** Search 162 listed cities as you type, find any town or address on a map and drag the pin to your mosque, or click "Use my current location". The timezone is filled in for you and daylight saving time is followed automatically.
- **15 calculation methods.** Muslim World League, ISNA, Egypt, Umm al-Qura (Makkah), Karachi, Tehran, Ja'fari, Gulf, Kuwait, Qatar, Dubai, Singapore, Diyanet (Turkey), France and Russia, or your own angles.
- **Standard or Hanafi Asr**, high-latitude rules, and a minute adjustment for each prayer.
- **Optional rows:** Sunrise, Imsak (10 minutes before Fajr) and midnight.
- **Your mosque's timetable.** Upload a CSV or Excel (.xlsx) file, starting from a template of calculated times, with or without Jama'ah times. Days the file doesn't cover are calculated.
- **Jama'ah times**, as a fixed time or "minutes after it begins" for each prayer, plus Jumu'ah times on Fridays.
- **Next prayer** highlighted, with a live countdown.
- **Three layouts** (table, card and a one-line bar) and eight colour schemes, or your theme's colours.
- **Monthly timetable** with Hijri dates, today highlighted, month navigation and a print button.
- **Hijri date** from the Umm al-Qura calendar, with a day adjustment and an option to change the date at Maghrib.
- **Seven languages:** English, Arabic, Bangla, Urdu, Indonesian, Malay and Turkish, each with its own digits. Any prayer name or heading can be renamed (e.g. Zuhr instead of Dhuhr).
- **Blocks, a widget and shortcodes**, a dashboard widget, and a live preview on the settings page.
- **Works with page caching.** A cached page fetches fresh times after midnight.

## Screenshots

| Layouts | Monthly timetable |
| --- | --- |
| ![Table, card and bar layouts](.wordpress-org/screenshot-1.png) | ![Monthly timetable in Bangla](.wordpress-org/screenshot-2.png) |
| **Settings with map picker** | **Manual timetable upload** |
| ![Settings page with map and live preview](.wordpress-org/screenshot-3.png) | ![Uploading a mosque timetable](.wordpress-org/screenshot-4.png) |

## Requirements

- WordPress 6.3 or later
- PHP 7.4 or later

## Installation

**From WordPress.org (recommended):** in your dashboard go to *Plugins → Add New*, search for "Salat Times", then install and activate it.

**From this repository:**

```bash
cd wp-content/plugins
git clone https://github.com/imran2w/salat-times.git
```

Then activate **Salat Times** under *Plugins*.

### Setup

1. Go to *Settings → Salat Times*.
2. Choose whether times are calculated or come from your mosque's timetable, set your place (or timezone), and save.
3. Add the **Prayer Times** or **Monthly Prayer Timetable** block, the **Salat Times** widget, or a shortcode.

## Usage

### Blocks

| Block | Name |
| --- | --- |
| Prayer Times | `salat-times/prayer-times` |
| Monthly Prayer Timetable | `salat-times/timetable` |

### Shortcodes

```text
[salat_times]                                          Today's times
[salat_times layout="card" lang="bn" scheme="green"]   With options
[salat_times date="2027-03-01"]                        A specific day
[salat_timetable]                                      This month's timetable
[salat_timetable month="2027-02" nav="no" lang="ar"]   With options
```

| Attribute | Shortcode | Values |
| --- | --- | --- |
| `layout` | `salat_times` | `table`, `card`, `bar` |
| `lang` | both | `en`, `ar`, `bn`, `ur`, `id`, `ms`, `tr` |
| `scheme` | `salat_times` | `teal`, `blue`, `sky`, `green`, `orange`, `gray`, `black`, `theme` |
| `date` | `salat_times` | `YYYY-MM-DD` |
| `month` | `salat_timetable` | `YYYY-MM` |
| `nav` | `salat_timetable` | `yes`, `no` |

The version 3 shortcode `[daily_salat_times]` still works.

## For developers

### Get a day's times

```php
$times = salat_times_get( '2027-03-01' ); // Omit the date for today.

// [
//   'date'     => '2027-03-01',
//   'fajr'     => '05:10',
//   'sunrise'  => '06:25',
//   'dhuhr'    => '12:15',
//   'asr'      => '15:35',
//   'maghrib'  => '18:05',
//   'isha'     => '19:20',
//   'imsak'    => '05:00',  // or null when disabled
//   'midnight' => '00:12',  // or null when disabled
//   'jamaah'   => [ ... ],  // Jama'ah times by prayer
//   'jumuah'   => [ ... ],  // Jumu'ah times
// ]
```

Times are `HH:MM` strings in the configured timezone.

### Filters

| Filter | Arguments | Purpose |
| --- | --- | --- |
| `salat_times_cities` | `$cities` | Add or change cities in the city list |
| `salat_times_languages` | `$presets` | Add or change language presets |
| `salat_times_html` | `$html, $day, $args` | Change the daily times output |
| `salat_times_timetable_html` | `$html, $year, $month` | Change the monthly timetable output |

Example:

```php
add_filter( 'salat_times_html', function ( $html, $day, $args ) {
	return '<div class="my-wrapper">' . $html . '</div>';
}, 10, 3 );
```

### Project structure

```text
salat-times.php                          Plugin bootstrap
includes/
  class-salat-times.php                  Main plugin class (rendering, shortcodes, REST)
  class-salat-times-calculator.php       Prayer time calculation
  class-salat-times-hijri.php            Umm al-Qura Hijri calendar
  class-salat-times-import.php           CSV / XLSX timetable import
  class-salat-times-widget.php           Classic widget
  admin.php                              Settings page
  cities.php, languages.php              City list and language presets
  functions.php                          Public helper functions
blocks/                                  Block metadata (block.json)
assets/                                  CSS, JS and vendored Leaflet
.wordpress-org/                          WordPress.org banner, icons and screenshots
```

## Privacy and external services

Nothing is loaded from other sites on the front end, and visitors' locations are never used or sent.

On the settings page only, and only after an administrator clicks "Pick on map" or "Use my current location", the plugin uses OpenStreetMap:

- **Map tiles** from `tile.openstreetmap.org`
- **Place search and reverse geocoding** from `nominatim.openstreetmap.org`

See the OpenStreetMap Foundation's [terms of use](https://osmfoundation.org/wiki/Terms_of_Use), [tile usage policy](https://operations.osmfoundation.org/policies/tiles/), [Nominatim usage policy](https://operations.osmfoundation.org/policies/nominatim/) and [privacy policy](https://osmfoundation.org/wiki/Privacy_Policy).

## FAQ

<details>
<summary><strong>Which calculation method should I use?</strong></summary>

The one used by your country or local mosque. Karachi is common in Bangladesh, India and Pakistan, ISNA in North America, and Muslim World League in Europe. If the times are a minute or two off from your mosque, use "Adjust by minutes".
</details>

<details>
<summary><strong>How do I enter my mosque's timetable?</strong></summary>

Go to *Settings → Salat Times → Manual timetable*, download the template, fill in your times in Excel, Google Sheets or LibreOffice, and upload it as CSV or .xlsx. Then choose "My mosque's timetable" on the Settings tab and check the timezone and place name.
</details>

<details>
<summary><strong>The Hijri date is a day off.</strong></summary>

Where months start after a local moon sighting, choose "−1 day" under Hijri date.
</details>

<details>
<summary><strong>I updated from version 3. Do I need to do anything?</strong></summary>

Your settings and manual timetable are moved over on first load, and a notice reminds you to check *Settings → Salat Times* once. Back up your site before updating, as with any major update. The old "Daily Salat Times" widget keeps working; you can replace it with the new widget or block.
</details>

## Contributing

Bug reports and pull requests are welcome. Please [open an issue](https://github.com/imran2w/salat-times/issues) first for larger changes.

Releases are deployed to WordPress.org automatically when a GitHub release is published, and changes to `readme.txt` on `main` are synced to the WordPress.org listing.

## Changelog

See the [changelog in readme.txt](readme.txt) or the [WordPress.org changelog](https://wordpress.org/plugins/salat-times/#developers).

## Credits

- Calculation formulas after [PrayTimes.org](http://praytimes.org/) by Hamid Zarrabi-Zadeh
- Maps by [Leaflet](https://leafletjs.com/) (BSD-2-Clause) and © [OpenStreetMap](https://www.openstreetmap.org/copyright) contributors
- Developed by [ALI IMRAN](https://imran.link/)

## License

[GPLv2 or later](https://www.gnu.org/licenses/gpl-2.0.html).
