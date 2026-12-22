# Changelog

## 2026-12-22

### Added

- Open the related [LogoTurtle](https://doctorlai.github.io/LogoTurtle/)
  Chrome extension from the tutorial footer and the README.
- Publish a `sitemap.xml` that lists every tutorial translation.
- Explain advertising cookies and how to opt out in [PRIVACY.md](PRIVACY.md).

## 2026-12-21

### Added

- Release the project under the [MIT License](LICENSE). The runtime ZIP
  includes the license.
- Open the [original online demo](https://steakovercooked.com/Software.Logo)
  from the tutorial footer.
- Give each tutorial page a localized search description and keywords,
  canonical and `hreflang` links between translations, and a social preview.

### Changed

- Moved the library into [src/](src/). Load `src/class.logo.parser.php` when
  not using Composer. The Composer classmap and the runtime ZIP use the new paths.
- Declared PHP 8 parameter, return and property types in the canvas, parser,
  variable store and helper functions, and replaced the message `switch` with
  `match`. Arguments that PHP cannot coerce, such as `null` distances, now
  raise a `TypeError`.

### Fixed

- `%`, `&`, `|`, `<<` and `>>` reject operands outside the integer range
  instead of wrapping them silently and warning on PHP 8.5.
- Removed a doubled space from the procedure limit error.

## 2026-12-20

### Added

- Render a Logo file or standard input with [the CLI](bin/logo.php).
- Set line and arc width with `SETPENSIZE` and erase with `PE`.
- Read nonfatal parser diagnostics with `getWarnings()` without drawing them.
- Build a runtime ZIP and a static tutorial from three [examples](examples/)
  and 25 translations. The published tutorial loads Google Analytics and
  AdSense, both configured in [docs/site.json](docs/site.json).
- Run PHPUnit on PHP 8.2–8.5, enforce coverage minimums and report results on
  pull requests. Added Composer and npm development commands.

### Changed

- The supported PHP range is now 8.2 through 8.x with GD. Existing PHP
  filenames and standalone loading remain available.
- Logo expressions use a numeric parser instead of PHP `eval()`. Malformed
  expressions and division by zero return interpreter diagnostics.
- Subsequent `parse()` calls retain the canvas and global variables, but not
  partial commands, procedure definitions or warnings from previous input.
- `parse()` always returns an integer status, including `LOGO_OK` for empty
  input. Diagnostics no longer end with internal source line numbers, and
  several messages were reworded.

### Fixed

- Removed invalid call-time references, duplicate includes, global error
  reporting changes and stray output that could corrupt PNGs.
- Corrected loop timing, nested `REPCOUNT`, procedure-local bindings, `STOP`,
  numeric variable precision and block comments at the end of input.
- Fixed clipping and wrapping, palette colors changing previous strokes,
  edge pixel reads, explicit text font offsets and fill coordinates.
- Preserve zero values when encoding stored variables in query strings.
