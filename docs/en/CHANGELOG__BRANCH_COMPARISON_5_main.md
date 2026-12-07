# Breaking changes: 5 -> main

Compared: `5` (842b794) -> `main` (6ac1770), generated 2026-12-07.

## Summary

`main` only supports Silverstripe framework 6.3.10+ and replaces the `http_build_url()` dependency with a stricter internal URL builder. Several public method signatures and the URL validation behaviour have changed.

## Breaking changes

### PHP

- `ExternalURLField::validate()` now has the signature `validate(): ValidationResult`. It no longer takes a `$validator` argument and returns a `ValidationResult` instead of a bool. Code that calls it or overrides it must be updated.
- `ExternalURL::scaffoldFormField()` is now `scaffoldFormField(?string $title = null, array $params = []): ?FormField`. Subclasses that override it need to match the new signature.
- `ExternalURL::forTemplate(): string` and `ExternalURL::saveInto($dataObject): void` now declare return types. Overrides must match.
- `ExternalURL::scaffoldFormField()` now creates the field with `ExternalURLField::create()`, so Injector overrides of `ExternalURLField` apply.
- URL building now goes through the new `final` class `URLBuilder`, instead of `http_build_url()`. It returns `''` for these URLs, which were accepted before:
  - schemes other than http(s);
  - a scheme with no host;
  - hosts containing unusual characters;
  - ports outside 1–65535;
  - any part containing whitespace or control characters.
- It also lowercases the scheme and host, and percent-encodes unsafe characters such as `"<>\^`{|}'`. Stored and output URLs can therefore differ from before.
- `ExternalURL::DomainShort()` now uses `parse_url($url, PHP_URL_HOST)`. It no longer falls back to `''` when the host is missing, so a URL without a host gives `null` or `false` (unconfirmed).
- `ExternalURLFinder`: for hosts without `www.`, the generated `www` variant is now `www.` + domain. Before, it was the buggy `www` + domain. Searches now match different records.

### Configuration

- The HTML5 validation `pattern` attribute on `ExternalURLField` changed from `https?://.+` to `https?://[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}(/.*)?`. Browsers now reject URLs such as `http://localhost`, IP addresses and internationalised domains when `html5validation` is on. Disable `html5validation` or adjust the field if you need those.

### Composer

- `silverstripe/framework` is now `^6.3.10`. Silverstripe 4 and 5 are no longer supported. PHP 8.3 or newer is implied, because the code uses typed class constants (unconfirmed).
- `jakeasmith/http_build_url` was removed. Code that relied on it being installed through this module must require it itself.
- The dev requirements `phpunit/phpunit` and `squizlabs/php_codesniffer` were removed.
