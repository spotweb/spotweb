<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../utils/transifex/messagesToPO.php';

class MessagesToPoTest extends TestCase
{
    private $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/spotweb-messages-po-' . bin2hex(random_bytes(6));
        mkdir($this->tempDir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->tempDir . '/*') as $file) {
            unlink($file);
        }
        rmdir($this->tempDir);
    }

    /**
     * @dataProvider untranslatedLines
     */
    public function testParseAndWriteLineReplacesTranslations($line, $expected)
    {
        $handle = fopen($this->tempDir . '/output.po', 'w+b');
        parseAndWriteLine($line, $handle, $this->tempDir . '/output.po');
        rewind($handle);
        $actual = stream_get_contents($handle);
        fclose($handle);

        $this->assertSame($expected, $actual);
    }

    public function untranslatedLines()
    {
        return [
            ['msgid "Hello"' . "\n", 'msgid "Hello"' . "\n"],
            ['msgid_plural "Hellos"' . "\n", 'msgid_plural "Hellos"' . "\n"],
            ['"Language: nl\n"', '"Language: nl\n"'],
            ['# comment' . "\n", '# comment' . "\n"],
            ["\"Plural-Forms: nplurals=2;\\n\"", "\"Plural-Forms: nplurals=2;\\n\"\n"],
            ["msgstr[0] \"One\"\n", "msgstr[0] \"\"\n"],
            ["msgstr[1] \"Many\"\n", "msgstr[1] \"\"\n\n"],
            ['msgstr "Vertaling"' . "\n", "msgstr \"\"\n\n"],
        ];
    }

    public function testCheckFileDetectsNewAndOldHeaders()
    {
        $this->assertFalse(checkFileIsNotNewFormat([
            'msgid ""' . "\n",
            '"Project-Id-Version: SpotWeb\n"',
        ]));
        $this->assertTrue(checkFileIsNotNewFormat(['msgid "Hello"' . "\n"]));
    }

    public function testConversionCreatesTemplateWithCurrentHeader()
    {
        $input = $this->tempDir . '/messages.po';
        $output = $this->tempDir . '/template.po';
        file_put_contents($input, "msgid \"Hello\"\nmsgstr \"Hallo\"\n");

        convertMessagesToPo($input, $output, false);

        $this->assertSame(
            "msgid \"Hello\"\nmsgstr \"\"\n\n",
            file_get_contents($output)
        );
    }

    public function testConversionCanReplaceOldHeader()
    {
        $input = $this->tempDir . '/messages.po';
        $output = $this->tempDir . '/template.po';
        file_put_contents(
            $input,
            "1\n2\n3\n4\n5\n6\n7\n8\nmsgid \"Hello\"\nmsgstr \"Hallo\"\n"
        );

        convertMessagesToPo($input, $output, true);

        $template = file_get_contents($output);
        $this->assertStringStartsWith('# This file is distributed', $template);
        $this->assertStringContainsString('msgid "Hello"', $template);
        $this->assertStringNotContainsString('msgstr "Hallo"', $template);
    }

    public function testConversionRejectsMissingInput()
    {
        $this->expectException(RuntimeException::class);
        convertMessagesToPo(
            $this->tempDir . '/missing.po',
            $this->tempDir . '/template.po',
            false
        );
    }
}
