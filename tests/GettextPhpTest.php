<?php

use PHPUnit\Framework\TestCase;

class GettextPhpTest extends TestCase
{
    private $dir;

    // A fresh copy of the catalogue, so the reader's .ser cache can't hide a parse failure
    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir().'/spotweb-gettext-'.uniqid();
        mkdir($this->dir.'/nl_NL/LC_MESSAGES', 0777, true);
        copy(__DIR__.'/../locales/nl_NL/LC_MESSAGES/messages.mo', $this->dir.'/nl_NL/LC_MESSAGES/messages.mo');
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir.'/nl_NL/LC_MESSAGES/*') as $file) {
            unlink($file);
        }
        rmdir($this->dir.'/nl_NL/LC_MESSAGES');
        rmdir($this->dir.'/nl_NL');
        rmdir($this->dir);
    }

    // The fallback reader (used without the gettext extension) must read .mo files on 64-bit PHP
    public function testDutchCatalogueIsRead()
    {
        $gettext = new Gettext_PHP($this->dir, 'messages', 'nl_NL');

        $this->assertSame('Afbreken', $gettext->gettext('Cancel'));
    }

    public function testUnknownTextIsReturnedAsIs()
    {
        $gettext = new Gettext_PHP($this->dir, 'messages', 'nl_NL');

        $this->assertSame('No such text', $gettext->gettext('No such text'));
    }
}
