# PHP Netgsm Client

Bu paket, v3 (HTTPS, Bearer token), XML ve Http API ile çalışan kullanımı kolay bir Netgsm servisi sağlar.

This package provides an easy to use Netgsm service which can be used with the v3 (HTTPS, Bearer token), XML and Http apis.
For the English version: [README](README.md)

## Contents

- [Gereksinimler](#gereksinimler)
- [Kurulum](#kurulum)
    - [Netgsm Servisinin Kurulmasi](#Netgsm-servisinin-kurulmasi)
- [Kullanim](#kullanim)
    - [Metotlar](#metotlar)
- [Degisiklik Listesi](#degisiklik-listesi)
- [Test](#test)
- [Guvenlik](#guvenlik)
- [Katkida Bulunmak](#katkida-bulunmak)
- [Jenerik](#jenerik)
- [Lisans](#lisans)

## Gereksinimler

- PHP 7.2 veya üzeri (PHP 8.4'e kadar test edildi)
- Guzzle 7

## Kurulum

Bu paket, composer kullanılarak kurulabilir.

``` bash
composer require bahricanli/netgsm-php
```

### Netgsm Servisinin Kurulmasi

Netgsm servisini kullanabilmek için kayıt olunmalı ve kontör satın alınmalı. 

## Kullanim

Önce, NetgsmService sınıfı, istenilen istemci uyarlaması kullanarak çalıştırılır.

- **NetgsmV3Client** (önerilen)
- **NetgsmXmlClient**
- **NetgsmHttpClient** (Bu daha ziyade Rest servisi gibi ama HTTP demeyi tercih etmiş.)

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

v3 istemcisi:

```php
use BahriCanli\Netgsm\Http\Clients\NetgsmV3Client;

$service = new NetgsmService(new NetgsmV3Client(
    new GuzzleHttp\Client(['timeout' => 30]),
    'api-key',   // API alt kullanıcısının API anahtarı
    'outboxname' // Kayıtlı gönderici adı (msgheader), büyük/küçük harf duyarlı
), new ShortMessageFactory(), new ShortMessageCollectionFactory());
```

v3 istemcisi önerilen istemcidir: Netgsm eski HTTP/XML API'lerini kapatmaktadır.
API anahtarıyla alınan Bearer token ile kimlik doğrular ve 401 sonrası bir kez yeniler.
İsteğe bağlı olarak `$baseUrl`, `$authUrl`, özel bir `TokenStoreInterface` (token'ı süreçler arasında paylaşmak için) ve
`$encoding` (`DEFAULT`, `TURKISH` veya `UNICODE`) verilebilir.

### Metotlar

NetgsmService örneğini başarıyla çalıştırdıktan sonra; aşağıda bulunan metotlardan birini kullanarak SMS(ler) göndermeye başlayabilirsiniz.

#### Tek Mesaj - Bir ya da Daha Çok Alıcı

```php
$response = $service->sendShortMessage(['5530000000', '5420000000'], 'Bu bir test mesajıdır.');

if($response->isSuccessful()) {
    // storeGroupIdForLaterReference fonksiyonu pakete dahil değildir.
    storeGroupIdForLaterReference($response->groupId());
} else {
    var_dump($response->message());
    var_dump($response->statusCode());
    var_dump($response->status());
}
```

#### Çoklu Mesaj - Çoklu Alıcı:

Eğer bu yöntemi kullanıyorsanız, her mesajın yalnızca bir alıcısı olmalıdır. _(Bu da hacklemediğim bir API kısıtıdır.)_

```php
$response2 = $service->sendShortMessages([[
    'recipient' => '5530000000',
    'message' => 'This is a test.',
], [
    'recipient' => '5420000000',
    'message' => 'This is another test.',
]]);

if($response2->isSuccessful()) {
    // storeGroupIdForLaterReference fonksiyonu pakete dahil değildir.
    storeGroupIdForLaterReference($response2->groupId());
} else {
    var_dump($response2->message());
    var_dump($response2->statusCode());
    var_dump($response2->status());
}
```

### Dipnot

Eğer istemci olarak `NetgsmHttpClient` sınıfı kullanılıyorsa `$response->groupId()` çağrısı istisnaya sebep olur.
Eğer istemci olarak `NetgsmXmlClient` sınıfı kullanılıyorsa `$response->messageReportIdentifiers()` çağrısı istisnaya sebep olur.

İstemci uyarlamasını değiştirirken temkinli olun.

## Degisiklik Listesi

Lütfen son değişiklikleri görmek için [Değişiklik Listesi](DEGISIKLIKLER.md) dosyasını ziyaret ediniz.


## Test

``` bash
$ composer test
```

## Güvenlik

Bu paket, Netgsm tarafından sağlanan servisleri kullanmaktadır. Eğer istemci taraflı bir güvenlik açığı bulduysanız; lütfen
yeni bir ticket açmak yerine geliştiriciye e-posta atın.

## Katkıda Bulunun

Eğer katkıda bulunmak isterseniz lütfen [Katkıda Bulunun](KATKI.md) dosyasını inceleyin.

## Tanıtımlar

- [Bahri Meriç Canlı](https://github.com/bahricanli)

## Lisans

The MIT License (MIT). Detaylar için lütfen [Lisans Dosyasını](LISANS.md) inceleyin.
