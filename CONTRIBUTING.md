# Contributing

Thanks for your interest in contributing! :tada:

## Issues

Found a bug or have a feature request? [Create an issue](https://github.com/Open-WP-Club/wp-hopiday-card/issues/new).

### Bug Reports
Please include:
- WordPress version
- Plugin version
- Steps to reproduce
- Expected vs actual behavior
- Any error messages or logs

### Feature Requests
Describe the feature and explain why it would be useful.

## Pull Requests

1. **Fork** the repository
2. **Create a branch** for your changes: `git checkout -b feature-name`
3. **Make your changes** following our coding standards
4. **Test** your changes: run the tests below and check the card on a WordPress installation
5. **Commit** with clear messages describing your changes
6. **Push** to your fork and submit a pull request

### Code Standards

- Follow the [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/): tabs for indentation in PHP, JavaScript and CSS
- Sanitize every input, escape every output
- Wrap every user-facing string in a gettext call with the `wp-hopiday-card` text domain
- Keep the card's look: `assets/css/card.css` and the markup in `views/card.php` change only on purpose

## Project layout

```
wp-hopiday-card.php      Plugin header, constants and hooks
uninstall.php            Removes the settings when the plugin is deleted
includes/i18n.php        Text domain and rendering in the card language
includes/settings.php    Defaults, validation and the card texts
includes/admin.php       Settings page and plugin list links
includes/frontend.php    Assets, shortcode and sitewide card
views/                   Settings page and card templates
assets/js/card.js        Calendar and estimates (also loaded by the Node tests)
assets/images/holidays/  Bundled illustrations
languages/               Translation template and the Bulgarian translation
```

The card is shown in Bulgarian or English whatever the site language is.
`in_language()` renders a callback with the plugin's strings in the chosen
language, reading Bulgarian from `languages/wp-hopiday-card-bg_BG.l10n.php`.
The calendar script gets its strings from PHP, in `config.text`.

## Tests

The unit tests run without WordPress: `tests/bootstrap.php` stands in for the
WordPress functions the plugin calls. CI runs them on PHP 8.6 (PHPUnit 13
needs 8.4+) and lints every plugin file on PHP 8.2, the minimum supported
version.

```bash
composer install
composer test
node --test tests/js/*.test.cjs
```

A test fails when a translatable string has no Bulgarian translation.

### Quality checks

`composer install` also installs git hooks from
[openwpclub/dev-tools](https://github.com/Open-WP-Club/dev-tools): the
pre-commit hook checks the staged files (coding standard and security sniffs,
secrets, `ABSPATH` guards), the pre-push hook runs every check, PHPStan and the
tests included. Run them yourself with `composer check`, and let PHPCS fix the
formatting with `vendor/bin/owc-check --fix`. CI runs the same checks.

## Translations

After changing strings, update the template and the Bulgarian translation
with [WP-CLI](https://developer.wordpress.org/cli/commands/i18n/):

```bash
wp i18n make-pot . languages/wp-hopiday-card.pot --exclude=vendor,tests
wp i18n update-po languages/wp-hopiday-card.pot languages/
# translate the new strings in languages/wp-hopiday-card-bg_BG.po, then:
wp i18n make-mo languages/
wp i18n make-php languages/
```

## Questions?

Feel free to open an issue for any questions about contributing.
