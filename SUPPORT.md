# Support

Start with the [quick start](README.md#render-a-png), [tutorial](https://doctorlai.github.io/PHPLogoInterpreter/)
or [command reference](README.md#logo-syntax).

## Common problems

- **No PNG:** Check `php --ri gd` for PNG support. `php --ini` shows which
  configuration the CLI uses. A web server may use a different configuration.
- **Text in the image:** [sample.php](sample.php) includes diagnostic text by
  design. Use `php bin/logo.php examples/star.logo > star.png` for plain output.
  Keep standard error separate from the PNG stream.
- **Unexpected position:** Logo starts at the center facing up. `SETXY` takes
  positive Y upwards; `Logo::getY()` returns the centered GD offset, positive down.
- **Expression rejected:** Keep operators and operands together, e.g. `fd :n*2`.
  A variable must have a value before the interpreter can use it.
- **No coverage driver:** Install Xdebug for the PHP CLI. See
  [development setup](CONTRIBUTING.md#set-up).

## Report a bug

Search [existing issues](https://github.com/doctorlai/PHPLogoInterpreter/issues).
If none match, [open an issue](https://github.com/doctorlai/PHPLogoInterpreter/issues/new)
with the PHP version, GD version, commit or build date, a short Logo program,
the expected drawing and the actual result. Include the diagnostic and row
and column if available. Remove private data from examples and screenshots.

For a confidential report, follow [SECURITY.md](SECURITY.md) instead.
