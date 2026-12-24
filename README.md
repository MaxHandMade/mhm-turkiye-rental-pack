# MHM Türkiye Rental Pack

A free add-on that gives [MHM Rentiva](https://wordpress.org/plugins/mhm-rentiva/) a Türkiye profile: business details on rental documents, suggested settings with the article each one comes from, and reminders for missing details on handover and return records.

What it does, and what it does not do, is described in [readme.txt](readme.txt).

- Requires WordPress 7.0, PHP 8.2 and MHM Rentiva 6.6.0.
- Everything hangs on MHM Rentiva's `mhmrentiva_country_profiles` filter. With another profile chosen, or none, the plugin adds nothing to the site.

## Development

Check the plugin out beside `mhm-rentiva` in `wp-content/plugins`; the tests and the static analysis read the real one.

```
composer install
composer test
composer phpcs
composer phpstan
```
