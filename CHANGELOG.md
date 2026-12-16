# Changelog

All notable changes to this project are documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and this project follows [Semantic Versioning](https://semver.org/).

## [3.0.0] - 2026-12-16

### Upgrade notes (breaking changes)

- **Requires PHP 8.1+ and Laravel 10, 11 or 12.** Laravel 7–9 and PHP 7.4/8.0 are no longer supported.
- **The command now exits with code `1` when problems are found** (it always exited with `0` before). Use it as a CI step, or ignore the exit code if you relied on the old behaviour.
- **The text output changed**: the heading is now `Translation problems in [xx]:`, problems are grouped by type and a summary is printed. The "no problems" message is `No translation problems found.`
- A missing default language is now an error instead of a silent "No missing translations found".

### Added

- JSON language files (`lang/en.json`) and package overrides (`lang/vendor/{package}/{lang}`, skip with `--skip-vendor`).
- `--check` option with `missing` (default), `extra`, `empty`, `untranslated`, `placeholders`, `unused` and `all`.
- `--fix`, `--dry-run` and `--fill=default|empty` to add missing files and keys automatically.
- Unused key detection by scanning code for `__()`, `trans()`, `trans_choice()`, `Lang::get()`, `@lang`, `@choice` (`--check=unused`, `--scan`, `--ignore`).
- `--lang`, `--path` and `--format=json|github` options; `github` prints GitHub Actions annotations.
- Publishable config file: `php artisan vendor:publish --tag=translation-checker-config`.
- PHPUnit/Testbench test suite and a CI matrix for PHP 8.1–8.4 × Laravel 10–12.

### Fixed

- `TypeError` when a translation file had a string where the default language has an array.
- `lang/vendor` was treated as a language.
- Files that don't return an array are now reported instead of crashing the command.

### Changed

- Logic moved out of the Artisan command into reusable classes (`MissingTranslationChecker`, `TranslationLoader`, `TranslationFixer`, `UnusedKeyFinder`, `Report`).

## [2.0.0] - 2024-11-19

### Added

- `--default` option to choose the language other languages are compared against.

## [1.1.8] - 2024-08-23

### Fixed

- Also look for the `lang` folder in the project root.

[3.0.0]: https://github.com/serkansyalcin/translation-checker/compare/v2.0.0...v3.0.0
[2.0.0]: https://github.com/serkansyalcin/translation-checker/compare/v1.1.8...v2.0.0
[1.1.8]: https://github.com/serkansyalcin/translation-checker/releases/tag/v1.1.8
