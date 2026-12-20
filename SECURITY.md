# Security policy

Report security concerns against the current `main` branch. Use a PHP release
that still receives [upstream security fixes](https://www.php.net/supported-versions.php)
and keep GD and its image libraries up to date. There are no separate
maintenance branches for historical PHP versions.

## Private reporting

Use [GitHub private vulnerability reporting](https://github.com/doctorlai/PHPLogoInterpreter/security/advisories/new)
if enabled. Otherwise contact the [maintainer](https://github.com/doctorlai)
privately. If no private channel is listed, open an issue asking for a private
contact method **without describing the security problem**.

Include the affected revision, PHP and GD versions, expected behavior, observed
impact and a minimal, non-sensitive reproduction. Do not put private details
in public issues, pull requests, screenshots or CI logs.

## Running programs

The interpreter is intended for trusted Logo programs. Its timeout is checked
between interpreter steps, not during every GD operation. Do not treat it as
an isolation boundary. Applications accepting external input need their own
limits on input size, image dimensions, time and memory. Escape diagnostics
before embedding them in HTML because they can include source text.

The static tutorial serves pre-rendered examples. It does not provide a PHP
execution endpoint. Keep the development server bound to localhost.
