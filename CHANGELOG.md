# Changelog

All notable changes to `Netgsm-php` will be documented in this file

## 1.1.1

- Adds a GitHub Actions workflow that runs the test suite on PHP 7.2 - 8.4.
- Updates the README for the v3 client and PHP 8.4; the main README is now English only and links to the Turkish `BENIOKU.md`.
- Cleans up `phpunit.xml.dist` (removes options PHPUnit no longer accepts).

## 1.1.0

- Adds `NetgsmV3Client` for the Netgsm SMS API v3 (HTTPS, Bearer token) with a pluggable token store, and `ShortMessageCollection::items()`. The old HTTP/XML clients are unchanged; Netgsm is shutting those down.
- Requires PHP >= 7.2 (Guzzle 7 already did).

## 1.2.0 - 2018-02-28
- Adds the ability to use short message and short message collection objects with service methods.

## 1.1.0 - 2018-02-17
- Adds before and after callbacks for single and multiple sms methods.

## 1.0.0 - 2018-02-15
- First release of the package.
