# Changelog

## 2.4.1 - Unreleased

### Fixed

- Bundles can choose the controller of a route in a listener, as Symfony UX Live Component does. The request then goes
  through the ByTIC middleware like others, so the session and the signed-in user are known. Before, it ended with "The
  request has no controller".

## 2.4.0 - 2026-12-31

### Added

- The channels of MonologBundle are available as `bundles.monolog.logger` and `bundles.monolog.logger.<channel>`, for
  the `symfony` driver of `bytic/logger` 2.1.

### Fixed

- With `bytic/notifier` 2.1.1, notifications by e-mail use `config/mail.php` when `framework.mailer` has no DSN.

## 2.3.0 - 2026-12-31

### Added

- With FrameworkBundle and `bytic/orm` 2.2, controllers can ask for a record of the route: `show(Post $post)`.

## 2.2.0 - 2026-12-31

### Added

- `bundles.messenger.default_bus` and `bundles.notifier`, for `bytic/queue` and `bytic/notifier`.
- With FrameworkBundle, Symfony Messenger runs the jobs of `bytic/queue` 1.1, and Symfony Scheduler the events of
  `bytic/scheduler` 2.1.

## 2.1.0 - 2026-12-30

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
