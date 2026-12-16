# Translation Checker

A Laravel package that finds missing translation keys and files by comparing every language in your `lang` directory with a default language.

## Requirements

- PHP 8.1+
- Laravel 10, 11 or 12

## Installation

```bash
composer require serkansyalcin/translation-checker --dev
```

The service provider is auto-discovered.

## Usage

```bash
php artisan lang:check-missing
```

| Option | Description |
| --- | --- |
| `--default=en` | Language to compare against (default: `en`). |
| `--lang=tr --lang=de` | Only check the given languages. |
| `--path=/custom/lang` | Custom lang directory (default: the application's lang path). |
| `--skip-vendor` | Do not check package overrides in `lang/vendor`. |
| `--format=json` | Machine readable output (`text` or `json`). |

The command exits with code `1` when anything is missing (or the default language can't be found), so it can be used in CI.

### Example output

```
Missing translations in [tr]:
- instructor.php:
  - about
  - profile-photo
- auth.php: File is missing.

Summary:
- [tr]: 2 missing key(s), 1 missing file(s)
```

## Features

- Scans all language folders and nested files.
- Checks JSON translation files (`lang/en.json`), including projects that only use JSON.
- Checks package overrides in `lang/vendor/{package}/{lang}` (only languages present in that package folder are compared).
- Supports nested keys (reported in dot notation).
- Reports missing files, missing keys and files that don't return an array.
- JSON output and a CI friendly exit code.

## Testing

```bash
composer install
composer test
```
