<?php

namespace Terah\Wkhtml;

class WkhtmlTest extends \PHPUnit_Framework_TestCase
{
    /** @var Wkhtml */
    public $wkhtml = null;

    public function setUp()
    {
        $this->wkhtml = (new Wkhtml('/usr/local/bin/wkhtmltopdf'))->tempPath('/tmp/');
    }

    public function testGeneratePdfFromUrl()
    {
        if ( file_exists('/tmp/testing-pdf-logger.pdf') )
        {
            @unlink('/tmp/testing-pdf-logger.pdf');
            @unlink('/tmp/testing-pdf-logger-out.pdf');
        }
        $pdf = $this->wkhtml->fromUri('http://google.com/')->tempFile('testing-pdf-logger.pdf')->orientation('landscape')->toFile('/tmp/testing-pdf-logger-out.pdf');
        $this->assertNotEmpty($pdf);
    }
}
