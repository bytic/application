# Upgrading to 2.0

2.0 keeps the 1.x API, so an application written for 1.x runs without changes on
PHP 8.2 or later. Set the constraint to `^2.0`:

```bash
composer require bytic/application:^2.0
```

Everything new is optional:

- **Front controller.** Existing front controllers keep working. To use
  `symfony/runtime`, follow "Front controller" in the [README](README.md).
- **Symfony bundles.** They are loaded only when `config/bundles.php` exists. See
  "Symfony bundles" in the README. The commands of the bundles appear in the ByTIC
  console from `bytic/console` 2.0.
