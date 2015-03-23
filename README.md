# wkhtml-wrapper

[![Latest Version](https://img.shields.io/github/release/terah/wkhtml-wrapper.svg?style=flat-square)](https://github.com/terah/wkhtml-wrapper/releases)
[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE.md)
[![Build Status](https://img.shields.io/travis/terah/wkhtml-wrapper/master.svg?style=flat-square)](https://travis-ci.org/terah/wkhtml-wrapper)
[![Coverage Status](https://img.shields.io/scrutinizer/coverage/g/terah/wkhtml-wrapper.svg?style=flat-square)](https://scrutinizer-ci.com/g/terah/wkhtml-wrapper/code-structure)
[![Quality Score](https://img.shields.io/scrutinizer/g/terah/wkhtml-wrapper.svg?style=flat-square)](https://scrutinizer-ci.com/g/terah/wkhtml-wrapper)
[![Total Downloads](https://img.shields.io/packagist/dt/terah/wkhtml-wrapper.svg?style=flat-square)](https://packagist.org/packages/terah/wkhtml-wrapper)

A simple class to provide a fluent interface to the wkhtmltopdf utility

## Install
Get the wkhtmltopdf binary from [http://wkhtmltopdf.org/](http://wkhtmltopdf.org/)

Get this library via Composer

``` bash
$ composer require terah/wkhtml-wrapper
```

## Usage

``` php

$pdf = new Terah\Wkhtml\Wkhtml('/path/to/your/wkhtmltopdf/binary', new Psr\Log\NullLogger());


```
###Super basic usage

```php

$pdf->fromUri('http://google.com/')->generate();


```

###Input Options - URI, file path or html string
```php

$pdf->fromUri('http://google.com/')->generate();

$pdf->fromFile('/path/to/html/report.html')->generate();

$pdf->fromString('http://google.com/')->generate();


```

###Output Options - File, Browser or pdf string
```php

$pdf->fromUri('http://google.com/')->toFile();

$pdf->fromFile('/path/to/html/report.html')->toBrowser('/path/to/new/pdffile.pdf');

$myPdfString = $pdf->fromString('http://google.com/')->toString();


```

###Other options - Orientation and temp file locations


```php

$pdf->source('http://google.com/')

	// With landscape orientation;
	->orienation('Landscape')
	// Set the path to where wkhtml saves the file
	->tempPath('/my/tmp/dir/')
	// Set the filename to where wkhtml saves the file
	->tempFile('my-awesome-report.pdf')
	// Ship it to the browser
	->toBrowser();


```

## Testing

``` bash
$ phpunit
```

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) for details.

## Security

If you discover any security related issues, please email terry@terah.com.au instead of using the issue tracker.

## Credits

- [Terry Cullen](https://github.com/terah)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
