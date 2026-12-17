# PHP Netgsm Client

[![Latest Version on Packagist](https://img.shields.io/packagist/v/bahricanli/Netgsm-php.svg?style=flat-square)](https://packagist.org/packages/bahricanli/Netgsm-php)
[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE.md)
[![PHP Version](https://img.shields.io/badge/php-%5E7.2%20%7C%7C%20%5E8.0-blue.svg?style=flat-square)](composer.json)
[![StyleCI](https://styleci.io/repos/121802100/shield?branch=master)](https://styleci.io/repos/121802100)
[![Scrutinizer Code Quality](https://scrutinizer-ci.com/g/bahricanli/Netgsm-php/badges/quality-score.png?b=master)](https://scrutinizer-ci.com/g/bahricanli/Netgsm-php/?branch=master)
[![Code Coverage](https://img.shields.io/scrutinizer/coverage/g/bahricanli/Netgsm-php/master.svg?style=flat-square)](https://scrutinizer-ci.com/g/bahricanli/Netgsm-php/?branch=master)
[![Total Downloads](https://img.shields.io/packagist/dt/bahricanli/Netgsm-php.svg?style=flat-square)](https://packagist.org/packages/bahricanli/Netgsm-php)

This package provides an easy to use Netgsm service which can be used with the v3 (HTTPS, Bearer token), XML and Http apis.

Bu paket, v3 (HTTPS, Bearer token), XML ve Http API ile çalışan kullanımı kolay bir Netgsm servisi sağlar.

Dokümanın türkçe hali için: [BENIOKU](BENIOKU.md)

## Contents

- [Requirements](#requirements)
- [Installation](#installation)
    - [Setting up the Netgsm service](#setting-up-the-Netgsm-service)
- [Usage](#usage)
    - [Available methods](#available-methods)
- [Changelog](#changelog)
- [Testing](#testing)
- [Security](#security)
- [Contributing](#contributing)
- [Credits](#credits)
- [License](#license)

## Requirements

- PHP 7.2 or higher (tested up to PHP 8.4)
- Guzzle 7

## Installation

You can install this package via composer:

``` bash
composer require bahricanli/netgsm-php
```

### Setting up the Netgsm service

You will need to register to Netgsm to use this channel.

## Usage

First, boot the NetgsmService with your desired client implementation.
- **NetgsmV3Client** (recommended)
- **NetgsmXmlClient**
- **NetgsmHttpClient** (This is actually a Rest-Like client but the vendor names their API that way.)

```php
require __DIR__ . '/../vendor/autoload.php';

use BahriCanli\Netgsm\NetgsmService;
use BahriCanli\Netgsm\ShortMessageFactory;
use BahriCanli\Netgsm\Http\Clients\NetgsmXmlClient;
use BahriCanli\Netgsm\Http\Clients\NetgsmHttpClient;
use BahriCanli\Netgsm\ShortMessageCollectionFactory;

$service = new NetgsmService(new NetgsmXmlClient(
    'sms.Netgsm.net/xml',
    'username',
    'password',
    'outboxname'
), new ShortMessageFactory(), new ShortMessageCollectionFactory());

// ya da

$service = new NetgsmService(new NetgsmHttpClient(
    new GuzzleHttp\Client(),
    'https://sms.Netgsm.net/http',
    'username',
    'password',
    'outboxname'
), new ShortMessageFactory(), new ShortMessageCollectionFactory());
```

The v3 client:

```php
use BahriCanli\Netgsm\Http\Clients\NetgsmV3Client;

$service = new NetgsmService(new NetgsmV3Client(
    new GuzzleHttp\Client(['timeout' => 30]),
    'api-key',   // API key of the API sub-user
    'outboxname' // Registered sender (msgheader), case sensitive
), new ShortMessageFactory(), new ShortMessageCollectionFactory());
```

The v3 client is the recommended one: Netgsm is shutting down the old HTTP/XML APIs.
It authenticates with a Bearer token fetched using the API key and renews it once after a 401.
Optionally pass `$baseUrl`, `$authUrl`, a custom `TokenStoreInterface` (to share the token between processes) and
`$encoding` (`DEFAULT`, `TURKISH` or `UNICODE`).

### Available methods

After successfully booting your NetgsmService instance up; use one of the following methods to send SMS message(s).

#### One Message - Single or Multiple Recipients:

```php
$response = $service->sendShortMessage(['5530000000', '5420000000'], 'This is a test message.');

if($response->isSuccessful()) {
    // storeGroupIdForLaterReference is not included in the package.
    storeGroupIdForLaterReference($response->groupId());
} else {
    var_dump($response->message());
    var_dump($response->statusCode());
    var_dump($response->status());
}
```

#### Multiple Messages - Multiple Recipients:

Please not that if you have using that method, every message should only have one receiver. _(This is also an API limitation which I didn't hack.)_

```php
$response2 = $service->sendShortMessages([[
    'recipient' => '5530000000',
    'message' => 'This is a test.',
], [
    'recipient' => '5420000000',
    'message' => 'This is another test.',
]]);

if($response2->isSuccessful()) {
    // storeGroupIdForLaterReference is not included in the package.
    storeGroupIdForLaterReference($response2->groupId());
} else {
    var_dump($response2->message());
    var_dump($response2->statusCode());
    var_dump($response2->status());
}
```

### Cross Reference

`$response->groupId()` will throw BadMethodCallException if the client is `NetgsmHttpClient`.
`$response->messageReportIdentifiers()` will throw BadMethodCallException if the client is `NetgsmXmlClient`.

change client implementation with caution.

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information what has changed recently.

## Testing

``` bash
$ composer test
```

## Security

If you discover any security related issues, please email bahri@bahri.info instead of using the issue tracker.

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) for details.

## Credits

- [Bahri Meriç Canlı](https://github.com/bahricanli)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
