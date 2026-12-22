# Contributing to PHP Logo Interpreter

Start from a checkout of the repository, not the downloadable runtime ZIP.
Keep the standalone PHP entry points working without a Composer autoloader.

## Set up

Use PHP 8.2–8.5 with GD (PNG), DOM, SimpleXML, XML, XMLWriter and mbstring.
Coverage also requires Xdebug 3 with branch support. On Debian or Ubuntu,
install the matching versions of `php-cli`, `php-gd`, `php-xml`, `php-mbstring`
and `php-xdebug`. Confirm that the CLI loads the extensions:

```sh
php -v
php --ri gd
php --ri xdebug
```

Install Composer 2 and Node.js 22 or later. If you use nvm, `nvm use` selects
the version in [.nvmrc](.nvmrc).

```sh
composer install
npm ci
npm run check
```

Use `npm run format` to apply PHP CS Fixer and Prettier, then inspect the
changes. `npm run lint` checks without writing. Use `composer test` for a
quick PHP-only run, or `vendor/bin/phpunit --filter testEraser` for focused
feedback. Neither requires Xdebug.

## Tests and coverage

Add a small program that demonstrates the change. For drawing behavior,
assert representative pixels and turtle state. For diagnostics, check the
return code and location. Avoid snapshots of the sample image because its
timing and memory text varies.

`npm run coverage` sets `XDEBUG_MODE=coverage` and runs PHPUnit with branch
tracking. The [source filter](phpunit.xml.dist) covers everything in `src/`:
the interpreter, canvas, expression parser, variable store and utility
functions. The sample and CLI are tested in separate PHP processes. They are
not part of the library totals.

The [coverage check](tools/coverage.php) enforces **80% per category** across
the library before rounding. PHPUnit's Clover exporter counts executable
lines as statements. The function count includes free functions and methods
whose executable lines were all covered. Branches come from Xdebug, not an
estimate from line coverage. PCOV alone cannot provide the branch data.

The Markdown summary and XML files stay under `coverage/`. CI writes a job
summary and updates one bot comment on same-repository pull requests when
write access is available. Fork and Dependabot PRs use the job summary only.
No coverage files are uploaded to a reporting service.

## Tutorial and downloads

Edit the [HTML, CSS and JavaScript](docs/) and the [Logo examples](examples/).
For a translation, copy [en.json](lang/en.json) to a canonical language tag
such as `fr.json`. Translate the values, including the search `description`
and `keywords`, keep Logo commands unchanged and use the language's own name
for `name`. The build rejects missing or empty strings.

```sh
npm run build
php -S 127.0.0.1:8000 -t dist/site
```

Open [the preview](http://127.0.0.1:8000/). Check small screens, dark mode,
language switching, copy and download links. The build uses the CLI to render
each example and writes the standalone PHP ZIP to `dist/php-logo-interpreter.zip`.
Do not commit `dist/`, `coverage/`, `node_modules/` or `vendor/`.

For a dated build, update the `YYYY.M.D` version in [package.json](package.json)
and its lockfile, then add a dated [changelog](CHANGELOG.md) entry. The
tutorial displays the date and the short Git revision when built from a checkout.

## Pull requests

Describe the behavior before and after the change, include a minimal example
and list the checks you ran. Run `npm run check` before submitting. Report
security concerns privately using the [security policy](SECURITY.md).

## Maintainer setup

Select **Settings → Pages → Build and deployment → GitHub Actions** once.
The [deployment workflow](.github/workflows/deploy.yaml) publishes only
`dist/site/` from `main`. The [language badge workflow](.github/workflows/badges.yml)
needs permission to create and update `badges`, not to push to `main`.
It reads GitHub's language byte counts and commits only changed badge data.
Both workflows can be run manually on `main`.

[docs/site.json](docs/site.json) sets the tutorial's published address and
third-party scripts. `url` (an HTTPS URL ending in `/`) builds the sitemap and
each page's canonical, language and preview links. Set `analytics.enabled` or
`adsense.enabled` to `false` to leave a script out, or change `analytics.src`
(an HTTPS URL) or `adsense.client` (`ca-pub-` followed by digits). The build
rejects other values. The shared Analytics tag does not count pages served over
HTTP, such as local previews. Update [PRIVACY.md](PRIVACY.md) when you change
these services.
