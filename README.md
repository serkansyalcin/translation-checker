# Translation Checker

[![Latest Version](https://img.shields.io/packagist/v/serkansyalcin/translation-checker.svg)](https://packagist.org/packages/serkansyalcin/translation-checker)
[![Tests](https://github.com/serkansyalcin/translation-checker/actions/workflows/tests.yml/badge.svg)](https://github.com/serkansyalcin/translation-checker/actions/workflows/tests.yml)
[![Downloads](https://img.shields.io/packagist/dt/serkansyalcin/translation-checker.svg)](https://packagist.org/packages/serkansyalcin/translation-checker)
[![PHP Version](https://img.shields.io/packagist/php-v/serkansyalcin/translation-checker.svg)](https://packagist.org/packages/serkansyalcin/translation-checker)
[![License](https://img.shields.io/github/license/serkansyalcin/translation-checker.svg)](LICENSE)

Find missing, extra, empty, untranslated and unused translations in your Laravel `lang` files, fix the gaps automatically and fail your CI when a translation is forgotten.

```bash
php artisan lang:check-missing --check=all
```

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

- Works with PHP files (`lang/en/*.php`), JSON files (`lang/en.json`) and package overrides (`lang/vendor`)
- Detects missing, extra, empty and untranslated values, `:placeholder` mismatches and unused keys
- `--fix` adds the missing keys for you, `--dry-run` previews it
- CI friendly: exit code, JSON output and GitHub Actions annotations
- Supports Laravel 10, 11, 12 and PHP 8.1+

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
| `--scan=dir` | Directories scanned by the `unused` check (repeatable). |
| `--ignore=pattern` | Keys the `unused` check should skip, e.g. `messages.*` (repeatable). |
| `--fix` | Add missing files and keys. See [Fixing](#fixing-missing-translations). |
| `--dry-run` | Show what `--fix` would change without writing anything. |
| `--fill=default` | Value used by `--fix`: `default` copies the default language text, `empty` adds empty strings. |
| `--format=json` | Machine readable output (`text`, `json` or `github`). |

### Configuration

Publish the config file to set project defaults:

```bash
php artisan vendor:publish --tag=translation-checker-config
```

`config/translation-checker.php` lets you set the default language, lang path, default checks, languages to check, vendor checking, and the `scan` / `ignore` lists of the unused check. Command line options always override the config (`--ignore` is added to the configured list).

### GitHub Actions

`--format=github` prints workflow commands, so problems show up as annotations on the pull request (missing keys, placeholder mismatches, missing and invalid files are errors; the rest are warnings). The normal report is printed as well and the exit code is still `1` on problems.

```yaml
- run: php artisan lang:check-missing --check=missing --check=placeholders --format=github
```

Long key lists are cut after 20 entries per file; annotations point to the file, not to a line.

The command exits with code `1` when any problem is found (or the default language can't be found), so it can be used in CI.

### Checks

| Check | Reports |
| --- | --- |
| `missing` (default) | Keys and files that exist in the default language but not in the other one. |
| `extra` | Keys and files that exist in a language but not in the default one. |
| `empty` | Values that are empty or whitespace only while the default has text. |
| `untranslated` | Values identical to the default language (values made only of placeholders/numbers are ignored). |
| `placeholders` | `:placeholder` names that differ from the default language's value. |
| `all` | Every check above except `unused`. |

#### Unused keys

`--check=unused` lists keys of the default language that are never referenced in your code. It scans `app`, `resources`, `routes`, `config` and `modules` (override with `--scan=dir`, repeatable) for `__()`, `trans()`, `trans_choice()`, `Lang::get()`, `@lang` and `@choice` calls in `.php`, `.blade.php`, `.js`, `.ts`, `.vue` files.

- A key counts as used when it is referenced directly, when a parent group is referenced (`__('messages.group')`), or when its start matches a dynamic call (`__('status.' . $x)` and `__("status.$x")` keep every `status.*` key).
- Fully dynamic calls such as `__($key)` can't be seen, so review the result before deleting anything. Hence it is opt-in and not part of `all`.
- `validation.*`, `auth.*`, `passwords.*` and `pagination.*` are always skipped because the framework reads them itself. Skip more with `--ignore="messages.*"` (repeatable).
- Unused keys are reported under the default language; `lang/vendor` files are not checked.

```bash
php artisan lang:check-missing --check=missing --check=placeholders
php artisan lang:check-missing --check=all --lang=tr
```

### Fixing missing translations

```bash
php artisan lang:check-missing --dry-run            # preview
php artisan lang:check-missing --fix                # copy default language text into the gaps
php artisan lang:check-missing --fix --fill=empty   # add empty strings (find them later with --check=empty)
```

- Missing files are created and missing keys are appended to existing files (existing values and their order are kept). Works for PHP, JSON and `lang/vendor` files.
- Files that were changed are regenerated from their data: **comments and custom formatting in those files are lost**, so review the diff.
- PHP files that contain code (function calls, concatenation, ...) are skipped and reported.
- After fixing, the check runs again and the exit code reflects what is still left.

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

## Upgrading from 2.x

Version 3 requires PHP 8.1+ and Laravel 10+, and the command now **exits with `1` when problems are found**. See the [changelog](CHANGELOG.md) for details.

## Testing

```bash
composer install
composer test
```

## Contributing

Issues and pull requests are welcome. Please add tests for new behaviour and run `composer test` before opening a PR.

## License

The MIT License (MIT). See [LICENSE](LICENSE).
