<?php

/**
 * Convert the Dutch translation catalog to an English translation template.
 *
 * Usage: php messagesToPO.php [-o]
 * -o: Treat the input as an old-format PO file.
 *
 * @category  Utility
 * @package   Spotweb
 * @author    James Stout <james@stouty.me>
 * @license   MIT https://github.com/spotweb/spotweb/blob/master/LICENSE
 */

function messagesToPoHeader(): string
{
    return <<<'EOF'
# This file is distributed under the same license as the SpotWeb package.
# Copyright (c) 2013, Spotweb
# All rights reserved.
#
msgid ""
msgstr ""

"Project-Id-Version: SpotWeb\n"
"Report-Msgid-Bugs-To: Test <test@gmail.com>\n"
"POT-Creation-Date: 2013-01-20 06:10+0800\n"
"PO-Revision-Date: 2013-01-20 06:10+0800\n"
"Last-Translator: Test <test@gmail.com>\n"
"Language-Team: English\n"
"MIME-Version: 1.0\n"
"Content-Type: text/plain; charset=UTF-8\n"
"Content-Transfer-Encoding: 8bit\n"
"Language: en\n"
"Plural-Forms: nplurals=2; plural=(n!=1);\n"

EOF;
}

/**
 * Convert a PO catalog into an untranslated template.
 *
 * @param string $inputFile  Source PO file
 * @param string $outputFile Destination PO file
 * @param bool   $oldFormat  Whether to replace an old-format header
 *
 * @return void
 */
function convertMessagesToPo(string $inputFile, string $outputFile, bool $oldFormat): void
{
    $handle = fopen($outputFile, 'w+b');
    if ($handle === false) {
        throw new RuntimeException("Cannot open $outputFile");
    }

    if (!is_readable($inputFile)) {
        fclose($handle);
        throw new RuntimeException("Cannot open $inputFile");
    }
    $lines = file($inputFile);
    if ($lines === false) {
        fclose($handle);
        throw new RuntimeException("Cannot open $inputFile");
    }

    if ($oldFormat) {
        $oldFormat = checkFileIsNotNewFormat($lines);
    }

    if ($oldFormat) {
        wrapFwrite($handle, messagesToPoHeader(), $outputFile);
    }

    $lineCount = 0;
    foreach ($lines as $line) {
        $lineCount++;
        if ($oldFormat && $lineCount < 8) {
            continue;
        }
        parseAndWriteLine($line, $handle, $outputFile);
    }

    fclose($handle);
}

/**
 * Check a PO line and write the corresponding untranslated template line.
 *
 * @param string   $line       Line to inspect
 * @param resource $handle     Output file handle
 * @param string   $outputFile Output file path
 *
 * @return void
 */
function parseAndWriteLine(string $line, $handle, string $outputFile): void
{
    $pattern = '/^(#|"|msgid_plural |msgid )/';

    if (preg_match($pattern, $line, $matches) === 1) {
        wrapFwrite($handle, $line, $outputFile);
    }

    if (strpos($line, '"Plural-Forms') === 0) {
        wrapFwrite($handle, "\n", $outputFile);
        return;
    }

    if (strpos($line, 'msgstr[0]') === 0) {
        wrapFwrite($handle, "msgstr[0] \"\"\n", $outputFile);
        return;
    }

    if (strpos($line, 'msgstr[1]') === 0) {
        wrapFwrite($handle, "msgstr[1] \"\"\n\n", $outputFile);
        return;
    }

    if (strpos($line, 'msgstr ') === 0) {
        wrapFwrite($handle, "msgstr \"\"\n\n", $outputFile);
    }
}

/**
 * Determine whether a PO file uses the old header format.
 *
 * @param array<string> $lines PO file lines
 *
 * @return bool
 */
function checkFileIsNotNewFormat(array $lines): bool
{
    foreach ($lines as $line) {
        if (strpos($line, 'Project-Id-Version') !== false) {
            echo "Input file is in fact using the new format header\n";
            return false;
        }
    }

    return true;
}

/**
 * Write to a file and fail clearly if the write is unsuccessful.
 *
 * @param resource $handle     Output file handle
 * @param string   $line       Data to write
 * @param string   $outputFile Output file path
 *
 * @return void
 */
function wrapFwrite($handle, string $line, string $outputFile): void
{
    if (fwrite($handle, $line) === false) {
        fclose($handle);
        throw new RuntimeException("Cannot write to $outputFile");
    }
}

/**
 * Print command-line usage.
 *
 * @return never
 */
function usage(): never
{
    echo "Usage: messagesToPO.php [-o]\n"
        . " -o convert from old format header, probably won't be needed\n";
    exit(1);
}

/**
 * Run the PO conversion command.
 *
 * @param array<int, string> $arguments Command-line arguments
 *
 * @return void
 */
function main(array $arguments): void
{
    $oldFormat = false;
    $options = getopt('ho', ['h', 'help']);

    foreach (array_keys($options) as $option) {
        switch ($option) {
            case 'o':
                echo "Input file is using old format header, we will double check...\n";
                $oldFormat = true;
                break;
            case 'h':
            case 'help':
                usage();
                break;
            default:
                break;
        }
    }

    $path = dirname(__FILE__);
    $outputFile = $path . '/messages_template.po';
    $inputFile = $path . '/../../locales/nl_NL/LC_MESSAGES/messages.po';

    echo "Input file is $inputFile\n";
    echo "Output file is $outputFile\n";

    try {
        convertMessagesToPo($inputFile, $outputFile, $oldFormat);
        echo "Template file written successfully\n";
    } catch (RuntimeException $e) {
        fwrite(STDERR, $e->getMessage() . "\n");
        exit(1);
    }
}

if (
    isset($_SERVER['SCRIPT_FILENAME'])
    && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__
) {
    main($_SERVER['argv'] ?? []);
}
