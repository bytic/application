# Changelog

## 2.0.0 - Unreleased

### Added

- `Nip\Application\Kernel`, a Symfony HTTP kernel, and a `public/index.php` template
  for `symfony/runtime`.
- Symfony bundles, loaded from `config/bundles.php` and configured in
  `config/packages`. Their routes work next to the ByTIC ones.

### Changed

- PHP 8.2 is required. `symfony/http-foundation` and `symfony/http-kernel` 6, 7 or 8
  are now required too.

See [UPGRADE-2.0.md](UPGRADE-2.0.md).
