# Holiday Card

A WordPress plugin that shows a holiday message with an interactive calendar. Visitors pick the day they would order and see when the order ships and when it arrives at a pickup point or at their address.

**[Прочетете на български](README.bg.md)**

## Features

- **Three placements**: a sitewide banner, a sitewide floating button, or the `[holiday_card]` shortcode on the pages you choose.
- **Display period**: the card shows only between a start and an end date (both inclusive) in the site's time zone, so you can set it up ahead of the holiday.
- **Separate dispatch and delivery schedules**: weekly working days for each, plus dates with no dispatch or delivery and extra working days.
- **Delivery estimates**: business days to a pickup point and to an address, counted on the delivery schedule.
- **Holiday illustrations**: bundled scenes for Christmas, New Year, Easter, Valentine's Day, Labour Day, Halloween and Europe Day. Replace any of them with an image from the media library, or show the card without one.
- **Bulgarian and English**: the card follows the site language or a language you set, with its own texts for each.
- **Accessible**: a native `<dialog>` with keyboard support, focus return and live announcements of the estimates.

## Requirements

- WordPress 6.8 or later
- PHP 8.2 or later
- A theme that calls `wp_body_open()` for the sitewide placements (every current theme does)

## Installation

1. Download `wp-hopiday-card.zip` from the [latest release](https://github.com/Open-WP-Club/wp-hopiday-card/releases/latest).
2. Go to **Plugins → Add New → Upload Plugin**, choose the zip and click **Install Now**.
3. Activate the plugin and open **Settings → Holiday calendar**.

Or clone the repository into `wp-content/plugins/`:

```bash
git clone https://github.com/Open-WP-Club/wp-hopiday-card.git
```

## Setting up a holiday

The card is off after installation. On **Settings → Holiday calendar**:

1. **Display and dates**: choose the placement and the display period. Leave a date blank for no limit in that direction. **Automatic opening** opens the card once per browser tab; the banner or button opens it again.
2. **Language and copy**: set the card language and its button text, title, message and note. With **Follow the site language** both the Bulgarian and the English fields are shown.
3. **Order dispatch** and **Customer delivery**: tick the weekly working days and add the exception dates. When a date is both a day off and an extra working day, the day off wins. Set the business days to a pickup point and to an address.
4. **Holiday image**: choose the illustration, or upload your own for that holiday.

For the next holiday, update the period, texts and exceptions on the same page: the plugin runs one schedule at a time.

### How the estimates work

- The calendar starts today in the site's time zone. It covers at least two weeks and grows to include the end of the period, the exception dates and the week after dispatch resumes. The arrows page through it.
- An order ships on the first dispatch day on or after the selected date.
- Delivery days are counted on the delivery schedule from the day after dispatch. With 0 days, delivery is on the dispatch day if there is delivery that day, otherwise on the next delivery day.

## Translations

The plugin ships with a Bulgarian translation in `languages/`. The template for new translations is `languages/wp-hopiday-card.pot`.

## Development

```bash
composer install
composer test               # PHPUnit, PHP 8.4+
node --test tests/js/*.test.cjs       # calendar logic, Node 24+
```

See [CONTRIBUTING.md](CONTRIBUTING.md) for the project layout and how to update the translations.

<!-- OPENWPCLUB_SPONSORS_START -->
## Open-source supporters

These companies help keep Open WP Club plugins free and maintained.

<a href="https://openwpclub.com/sponsors/"><picture><source media="(prefers-color-scheme: dark)" srcset="https://openwpclub.com/sponsorship/supporters-dark.png"><img src="https://openwpclub.com/sponsorship/supporters.png" alt="Open WP Club supporters" width="960"></picture></a>

## Sponsored placements

Clearly labelled promotional campaigns, separate from our supporters.

<a href="https://openwpclub.com/advertise/"><picture><source media="(prefers-color-scheme: dark)" srcset="https://openwpclub.com/sponsorship/repos/wp-hopiday-card/campaigns-dark.png"><img src="https://openwpclub.com/sponsorship/repos/wp-hopiday-card/campaigns.png" alt="Open WP Club sponsored placements" width="960"></picture></a>

[Support our work](https://openwpclub.com/sponsors/) · [Discuss a campaign](https://openwpclub.com/advertise/)
<!-- OPENWPCLUB_SPONSORS_END -->

## License

GPL v2 or later. See [LICENSE](LICENSE).
