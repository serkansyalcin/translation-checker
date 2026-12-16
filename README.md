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
| `--check=...` | Checks to run (repeatable or comma separated). See below. Default: `missing`. |
| `--format=json` | Machine readable output (`text` or `json`). |

The command exits with code `1` when any problem is found (or the default language can't be found), so it can be used in CI.

### Checks

| Check | Reports |
| --- | --- |
| `missing` (default) | Keys and files that exist in the default language but not in the other one. |
| `extra` | Keys and files that exist in a language but not in the default one. |
| `empty` | Values that are empty or whitespace only while the default has text. |
| `untranslated` | Values identical to the default language (values made only of placeholders/numbers are ignored). |
| `placeholders` | `:placeholder` names that differ from the default language's value. |
| `all` | Everything above. |

```bash
php artisan lang:check-missing --check=missing --check=placeholders
php artisan lang:check-missing --check=all --lang=tr
```

### Example output

```
Translation problems in [tr]:
- auth.php: File is missing.
- instructor.php:
  Missing keys:
  - about
  Placeholder mismatch:
  - welcome (missing :name)

Summary:
- [tr]: missing keys: 1, placeholder mismatch: 1, missing files: 1
```

## Features

- Scans all language folders and nested files.
- Checks JSON translation files (`lang/en.json`), including projects that only use JSON.
- Checks package overrides in `lang/vendor/{package}/{lang}` (only languages present in that package folder are compared).
- Supports nested keys (reported in dot notation).
- Reports missing/extra files and keys, empty values, untranslated values, placeholder mismatches and files that don't return an array.
- JSON output and a CI friendly exit code.

## Testing

```bash
composer install
composer test
```
