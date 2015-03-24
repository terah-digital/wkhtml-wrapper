<?php

namespace Terah\Wkhtml;

class WkhtmlTest extends \PHPUnit_Framework_TestCase
{
    /** @var Wkhtml */
    public $wkhtml = null;

    public function setUp()
    {
        $this->wkhtml = (new Wkhtml('/usr/bin/wkhtmltopdf', '/usr/bin/xvfb-run',  '-e /dev/stdout --server-args="-screen 0, 1024x768x24"'))->tempPath('/tmp/');
    }

    public function testGeneratePdfFromUrl()
    {
        if ( file_exists('/tmp/testing-pdf-logger.pdf') )
        {
            @unlink('/tmp/testing-pdf-logger.pdf');
            @unlink('/tmp/testing-pdf-logger-out.pdf');
        }
        $success = $this->wkhtml
            ->fromUri('http://google.com/')
            ->tempFile('testing-pdf-logger.pdf')
            ->orientation('landscape')
            ->toFile('/tmp/testing-pdf-logger-out.pdf');
        $this->assertTrue($success);
    }

    public function testGeneratePdfFromString()
    {
        if ( file_exists('/tmp/testing-pdf-logger.pdf') )
        {
            @unlink('/tmp/testing-pdf-logger.pdf');
            @unlink('/tmp/testing-pdf-logger-out.pdf');
        }
        $myPdfFile = $this->wkhtml
            ->fromString('<html><body><h1>Hello world</h1></body></html>')
            ->tempPath('/tmp/')
            ->tempFile('testing-pdf-logger.pdf')
            ->orientation('landscape')
            ->toString();
        $this->assertNotEmpty($myPdfFile);
    }
}
