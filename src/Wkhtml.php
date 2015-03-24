<?php

namespace Terah\Wkhtml;

use Psr\Log\NullLogger;
use Psr\Log\LoggerInterface;
use Terah\Assert\Assert;

class Wkhtml
{
    /** @var string */
    protected $tempPath     = '';

    /** @var string */
    protected $tempFile     = '';

    /** @var bool */
    protected $doCacheFile  = true;

    /** @var string */
    protected $wkhtmlBinary = '';

    /** @var string */
    protected $orientation  = 'portrait';

    /** @var LoggerInterface */
    protected $logger       = null;

    /** @var string */
    protected $uriSource    = '';

    /** @var string */
    protected $fileSource   = '';

    /** @var string */
    protected $stringSource = '';

    /** @var string */
    protected $content      = '';

    /** @var bool */
    protected $generated    = false;

    /** @var array */
    protected $xvfbLocations = [
        '/usr/bin/xvfb-run', // Ubuntu
    ];

    /** @var null|string */
    protected $xvfbBinary   = '/usr/bin/xvfb-run';

    /** @var null|string */
    protected $xvfbArgs     = '--server-args="-screen 0, 1024x768x24"';

    /** @var array */
    protected $wkhtmlLocations = [
        '/usr/bin/wkhtmltopdf', // Ubuntu
        '/usr/local/bin/wkhtmltopdf', // Mac
    ];

    /**
     * @param string            $wkhtmlBinary
     * @param LoggerInterface   $logger
     */
    public function __construct($wkhtmlBinary=null, $xvfbBinary=null, $xvfbArgs=null, LoggerInterface $logger=null)
    {
        $wkhtmlBinary = $this->findWkhtml($wkhtmlBinary);
        (new Assert($wkhtmlBinary))->notEmpty()->file();
        $this->wkhtmlBinary = $wkhtmlBinary;
        $this->xvfbBinary   = $this->findXvfb($xvfbBinary);
        $this->xvfbArgs     = $xvfbArgs;
        $this->logger       = $logger ? $logger : new NullLogger();
        $this->tempPath(sys_get_temp_dir());
        $this->tempFile(str_replace($this->tempPath, '', tempnam($this->tempPath, 'pdf')));
    }

    /**
     * @param string $wkhtmlBinary
     * @return string|null
     */
    protected function findWkhtml($wkhtmlBinary)
    {
        if ( ! is_null($wkhtmlBinary) && file_exists($wkhtmlBinary) )
        {
            return $wkhtmlBinary;
        }
        foreach ( $this->wkhtmlLocations as $path )
        {
            if ( file_exists($path) )
            {
                return $path;
            }
        }
        return null;
    }

    /**
     * @param string $xvfbBinary
     * @return string|null
     */
    protected function findXvfb($xvfbBinary=null)
    {
        if ( ! is_null($xvfbBinary) && file_exists($xvfbBinary) )
        {
            return $xvfbBinary;
        }
        foreach ( $this->xvfbLocations as $path )
        {
            if ( file_exists($path) )
            {
                return $path;
            }
        }
        return null;
    }

    /**
     * @param string $xvfbBinary
     * @return $this
     */
    public function xvfbBinary($xvfbBinary)
    {
        (new Assert($xvfbBinary))->file("The xvfb binary does not exist.");
        $this->xvfbBinary = $xvfbBinary;
        return $this;
    }

    /**
     * @param string $xvfbArgs
     * @return $this
     */
    public function xvfbArgs($xvfbArgs)
    {
        $this->xvfbArgs = $xvfbArgs;
        return $this;
    }

    /**
     * @param string $tempPath
     * @return $this
     */
    public function tempPath($tempPath)
    {
        (new Assert($tempPath))
            ->notEmpty('tmp_path cannot be empty')
            ->directory('tmp_path must be a directory')
            ->writeable('tmp_path must be writable.');
        $sep                = DIRECTORY_SEPARATOR;
        $this->tempPath     = str_replace($sep . $sep, $sep, $tempPath . $sep);
        $this->generated    = false;
        return $this;
    }

    /**
     * @param string $tempFile
     * @param bool $doCacheFile
     * @return $this
     */
    public function tempFile($tempFile, $doCacheFile=true)
    {
        $tempFile = str_replace(DIRECTORY_SEPARATOR, '', $tempFile);
        (new Assert($tempFile))->notEmpty('tmp_path cannot be empty');
        (new Assert($doCacheFile))->boolean();
        $this->tempFile     = $tempFile;
        $this->doCacheFile  = false;
        $this->generated    = false;
        return $this;
    }

    /**
     * @param string $source
     * @return $this
     */
    public function fromUri($source)
    {
        $this->uriSource    = $source;
        $this->fileSource   = '';
        $this->stringSource = '';
        $this->generated    = false;
        return $this;
    }

    /**
     * @param string $source
     * @return $this
     */
    public function fromFile($source)
    {
        $this->uriSource    = '';
        $this->fileSource   = $source;
        $this->stringSource = '';
        $this->generated    = false;
        return $this;
    }

    /**
     * @param string $source
     * @return $this
     */
    public function fromString($source)
    {
        $this->uriSource    = '';
        $this->fileSource   = '';
        $this->stringSource = $source;
        $this->generated    = false;
        return $this;
    }

    /**
     * @param string $orientation
     * @return $this
     */
    public function orientation($orientation)
    {
        $orientation = ucfirst(strtolower($orientation));
        (new Assert($orientation))->inArray(['Landscape', 'Portrait'], "The orientation must be either landscape or portrait.");
        $this->orientation = $orientation;
        $this->generated    = false;
        return $this;
    }

    /**
     * @return $this|bool
     * @throws \Exception
     */
    public function generate()
    {
        if ( $this->generated )
        {
            return true;
        }
        $fullTempPath = $this->getTempFullPath();
        (new Assert($fullTempPath))->notEmpty();
        $this->saveStringSourceToFile($fullTempPath);
        (new Assert($this->fileSource . $this->uriSource))->notEmpty('A PDF source must be set.');

        $orientation    = '--orientation ' . escapeshellarg($this->orientation);
        $source         = escapeshellarg($this->fileSource . $this->uriSource);
        $tempPath       = escapeshellarg($fullTempPath);
        $command        = "{$this->xvfbBinary} {$this->xvfbArgs} {$this->wkhtmlBinary} {$orientation} {$source} {$tempPath}";
        exec($command, $output, $result);
        if ( $result !== 0 )
        {
            $this->error('Failed to generate PDF', $output);
        }
        $this->generated = true;
        return $this;
    }

    /**
     * @param string $fullTempPath
     * @return bool
     * @throws \Exception
     */
    protected function saveStringSourceToFile($fullTempPath)
    {
        if ( ! empty($this->stringSource) )
        {
            $this->fileSource = $fullTempPath . '.html';
            if ( ! file_put_contents($this->fileSource, $this->stringSource) )
            {
                $this->error("Failed to save tmp file ({$this->fileSource}).");
            }
        }
        return true;
    }

    /**
     * @param string|null $fileName
     */
    public function toBrowser($fileName=null)
    {
        $this->generate();
        $fileName = $fileName ? $fileName : $this->tempFile;
        header("Content-Disposition:attachment;filename='{$fileName}'");
        header('Content-type: application/pdf');
        readfile($this->getTempFullPath());
        exit;
    }

    /**
     * @param string $fullPath
     * @return bool
     * @throws \Exception
     */
    public function toFile($fullPath)
    {
        $this->generate();
        $tempFile = $this->getTempFullPath();
        if ( ! copy($tempFile, $fullPath) )
        {
            $this->error("Failed to copy PDF from {$tempFile} to {$fullPath}");
        }
        return true;
    }

    /**
     * @return string
     * @throws \Exception
     */
    public function toString()
    {
        $this->generate();
        $tempFile = $this->getTempFullPath();
        return file_get_contents($tempFile);
    }

    /**
     * @return string
     */
    protected function getTempFullPath()
    {
        return $this->tempPath . $this->tempFile;
    }

    /**
     * @param string $message
     * @param array $context
     * @throws \Exception
     */
    protected function error($message, array $context=[])
    {
        $this->logger->error($message, $context);
        $context = $context ? ": " . print_r($context, true) : '';
        throw new \Exception($message . $context);
    }
}
