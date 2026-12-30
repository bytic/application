# Changelog

## 2.1.0 - Unreleased

### Added

- The services `twig`, `form.factory` and `validator` of Symfony bundles are available as `bundles.twig`,
  `bundles.form.factory` and `bundles.validator`. `bytic/view` and `bytic/form` use them.
- With `bytic/form` 2.2, the forms of FrameworkBundle accept the request of ByTIC controllers.

## 2.0.0 - 2026-12-30

### Added

- `Nip\Application\Kernel`, a Symfony HTTP kernel, and a `public/index.php` template
  for `symfony/runtime`.
- Symfony bundles, loaded from `config/bundles.php` and configured in
  `config/packages`. Their routes work next to the ByTIC ones.

### Changed

- PHP 8.2 is required. `symfony/http-foundation` and `symfony/http-kernel` 6, 7 or 8
  are now required too.

See [UPGRADE-2.0.md](UPGRADE-2.0.md).
