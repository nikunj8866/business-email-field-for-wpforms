# Business Email Field for WPForms

[![CI](https://github.com/nikunj8866/business-email-field-for-wpforms/actions/workflows/ci.yml/badge.svg)](https://github.com/nikunj8866/business-email-field-for-wpforms/actions/workflows/ci.yml)

Adds a **Business Email Only** option to the [WPForms](https://wordpress.org/plugins/wpforms-lite/) Email field that rejects free, personal and disposable email addresses (Gmail, Yahoo, Outlook, Mailinator and about 37,000 more). Works with WPForms Lite and Pro.

![Rejected Gmail address](.wordpress-org/screenshot-1.png)

User documentation, FAQ and the full list of developer hooks are in [readme.txt](readme.txt).

## Requirements

- WordPress 6.6+
- PHP 7.4+
- WPForms Lite or Pro 1.9.1+

## How it works

| Hook | What the plugin does |
|---|---|
| `wpforms_field_options_bottom_basic-options` | Adds the **Business Email Only** toggle to Email fields |
| `wpforms_field_options_bottom_advanced-options` | Adds **Always Allow** domains and a per-field error message |
| `wpforms_settings_defaults` | Adds the **Business Email** message to Settings > Validation |
| `wpforms_process_validate_email` (priority 20) | Checks the address after WPForms' own email checks |

The settings are stored in each form's field settings (`befwpf_business_only`, `befwpf_allowed_domains`, `befwpf_message`) and in WPForms' own settings option (`befwpf-validation-business-email`). `uninstall.php` removes the latter.

## Development

```bash
composer install
composer lint        # WordPress Coding Standards (must report no errors or warnings)
composer lint:fix    # fix what can be fixed automatically
composer test        # PHPUnit
composer package     # build build/business-email-field-for-wpforms.zip (uses .distignore)
```

## Project layout

| Path | Purpose |
|---|---|
| `business-email-field-for-wpforms.php` | Plugin header and bootstrap |
| `includes/` | WPForms integration: builder options, validation, messages, hooks |
| `includes/core/` | Copy of [business-email-core](https://github.com/nikunj8866/business-email-core): email checks, domain rules and the blocked-domain list. Do not edit here. |
| `uninstall.php` | Removes the plugin's message from WPForms' settings |
| `.wordpress-org/` | WordPress.org screenshots (SVN `assets/`) |
| `tests/` | PHPUnit tests |

Only the files not listed in `.distignore` ship in the plugin zip.

## Releasing

1. To ship a newer domain list or core fix, update [business-email-core](https://github.com/nikunj8866/business-email-core), then copy it in from the core folder with `php bin/sync.php ../business-email-field-for-wpforms BusinessEmailFieldForWPForms`, and run `composer test`.
2. Bump the version in three places, all to the same value:
   - `Version:` in `business-email-field-for-wpforms.php`
   - `BEFWPF_VERSION` in `business-email-field-for-wpforms.php`
   - `Stable tag:` in `readme.txt`
3. Add a changelog entry to `readme.txt` and update `Tested up to` if needed.
4. Commit and push to `main`, and wait for CI to pass.
5. On GitHub, publish a release with a tag equal to the version, for example `1.0.1`.

Publishing the release runs `.github/workflows/deploy.yml`, which checks the versions match, deploys to WordPress.org SVN and attaches the zip to the release.

The first version must be uploaded through the WordPress.org review process. After approval, add the `SVN_USERNAME` and `SVN_PASSWORD` secrets and set the `WPORG_DEPLOY_ENABLED` variable to `true`, as for the Contact Form 7 plugin.

## License

GPL-2.0-or-later. The blocked-domain list includes data from [free-email-domains](https://github.com/Kikobeats/free-email-domains) (MIT) and [disposable-email-domains](https://github.com/disposable-email-domains/disposable-email-domains) (CC0 1.0).

WPForms is a trademark of its owners. This plugin is not affiliated with or endorsed by WPForms.
