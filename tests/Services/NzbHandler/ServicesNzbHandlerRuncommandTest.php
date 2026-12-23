<?php

use PHPUnit\Framework\TestCase;

class ServicesNzbHandlerRuncommandTest extends TestCase
{
    private $directory;

    protected function setUp(): void
    {
        $this->directory = tempnam(sys_get_temp_dir(), 'spotweb-nzb-');
        unlink($this->directory);
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory.DIRECTORY_SEPARATOR.'*') as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
        $category = $this->directory.DIRECTORY_SEPARATOR.'Movies';
        if (is_dir($category)) {
            $nzb = $category.DIRECTORY_SEPARATOR.'Test Title.nzb';
            if (is_file($nzb)) {
                unlink($nzb);
            }
            rmdir($category);
        }
        rmdir($this->directory);
    }

    private function handler($command, $directory)
    {
        $settings = $this->createMock(Services_Settings_Container::class);
        $settings->method('get')->with('sabnzbd')->willReturn([
            'categories' => [0 => ['default' => 'Movies']],
        ]);

        return new Services_NzbHandler_Runcommand($settings, [
            'command'        => $command,
            'local_dir'      => $directory,
            'prepare_action' => 'merge',
        ]);
    }

    private function spot()
    {
        return [
            'title'    => 'Test Title',
            'category' => 0,
            'subcata'  => '',
            'subcatb'  => '',
            'subcatc'  => '',
            'subcatd'  => '',
            'subcatz'  => '',
        ];
    }

    private function nzbs()
    {
        return [[
            'nzb' => '<?xml version="1.0"?><nzb xmlns="http://www.newzbin.com/DTD/2003/nzb">'
                .'<head/><file subject="fixture"><groups/><segments/></file></nzb>',
        ]];
    }

    public function testRejectsEmptyCommand()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("command in handler is empty but 'runcommand' option chosen!");
        $this->handler('', $this->directory);
    }

    public function testRejectsEmptyLocalDirectory()
    {
        $this->expectException(InvalidLocalDirException::class);
        $this->expectExceptionMessage('Unable to save NZB file, local dir in config is empty');
        $this->handler('command', '');
    }

    public function testSavesNzbAndReplacesCommandPlaceholders()
    {
        $categoryDir = $this->directory.DIRECTORY_SEPARATOR.'Movies';
        mkdir($categoryDir);
        $script = $this->directory.DIRECTORY_SEPARATOR.'command.php';
        $arguments = $this->directory.DIRECTORY_SEPARATOR.'arguments.json';
        file_put_contents($script, '<?php file_put_contents($argv[3], json_encode([$argv[1], $argv[2]]));');
        $command = escapeshellarg(PHP_BINARY).' '.escapeshellarg($script)
            .' '.escapeshellarg('$SPOTTITLE').' '.escapeshellarg('$NZBPATH')
            .' '.escapeshellarg($arguments);
        $handler = $this->handler($command, $this->directory.DIRECTORY_SEPARATOR.'$SABNZBDCAT');

        $this->assertNull($handler->processNzb($this->spot(), $this->nzbs()));

        $nzbPath = $categoryDir.DIRECTORY_SEPARATOR.'Test Title.nzb';
        $this->assertFileExists($nzbPath);
        $this->assertStringContainsString('subject="fixture"', file_get_contents($nzbPath));
        $this->assertSame(['Test Title', $nzbPath], json_decode(file_get_contents($arguments), true));
    }

    public function testSanitizesTitleInQuotedPlaceholder()
    {
        $script = $this->directory.DIRECTORY_SEPARATOR.'command.php';
        $arguments = $this->directory.DIRECTORY_SEPARATOR.'arguments.json';
        file_put_contents($script, '<?php file_put_contents($argv[2], json_encode($argv[1]));');
        $command = escapeshellarg(PHP_BINARY).' '.escapeshellarg($script)
            .' "$SPOTTITLE" '.escapeshellarg($arguments);
        $handler = $this->handler($command, $this->directory);

        $spot = $this->spot();
        $spot['title'] = 'Film (2026) #ignored $(touch /tmp/canary)';
        $handler->processNzb($spot, $this->nzbs());

        $received = json_decode(file_get_contents($arguments), true);
        $this->assertSame('Film _2026_ _ignored __touch _tmp_canary_', $received);
    }

    public function testEscapesTitleInUnquotedPlaceholder()
    {
        $canary = $this->directory.DIRECTORY_SEPARATOR.'injected';
        $script = $this->directory.DIRECTORY_SEPARATOR.'command.php';
        $arguments = $this->directory.DIRECTORY_SEPARATOR.'arguments.json';
        file_put_contents($script, '<?php file_put_contents($argv[2], json_encode($argv[1]));');
        $command = escapeshellarg(PHP_BINARY).' '.escapeshellarg($script)
            .' $SPOTTITLE '.escapeshellarg($arguments);
        $handler = $this->handler($command, $this->directory);

        $spot = $this->spot();
        $spot['title'] = 'a $(touch '.$canary.') `touch '.$canary.'` "; touch '.$canary.'; \'x | b & c > d';
        $handler->processNzb($spot, $this->nzbs());

        $received = json_decode(file_get_contents($arguments), true);
        if (DIRECTORY_SEPARATOR !== '\\') {
            $this->assertSame($spot['title'], $received);
        } else {
            $this->assertNotEmpty($received);
        }
        $this->assertFileDoesNotExist($canary);
    }

    public function testReportsCommandFailureAfterSavingNzb()
    {
        $command = escapeshellarg(PHP_BINARY).' -r '.escapeshellarg('exit(7);');
        $handler = $this->handler($command, $this->directory);

        try {
            $handler->processNzb($this->spot(), $this->nzbs());
            $this->fail('A failed command should raise an exception');
        } catch (RuntimeException $exception) {
            $this->assertSame('Unable to execute program: '.$command, $exception->getMessage());
            $this->assertFileExists($this->directory.DIRECTORY_SEPARATOR.'Test Title.nzb');
        }
    }

    public function testReportsFileWriteFailure()
    {
        $directory = $this->directory.DIRECTORY_SEPARATOR.'missing';
        $handler = $this->handler('command', $directory);
        $warning = null;
        set_error_handler(function ($severity, $message) use (&$warning) {
            $warning = $message;

            return true;
        }, E_WARNING);

        try {
            $handler->processNzb($this->spot(), $this->nzbs());
            $this->fail('An unavailable directory should raise an exception');
        } catch (InvalidLocalDirException $exception) {
            $this->assertSame(
                'Unable to write NZB file to: '.$directory.DIRECTORY_SEPARATOR.'Test Title.nzb',
                $exception->getMessage()
            );
            $this->assertNotNull($warning);
        } finally {
            restore_error_handler();
        }
    }
}
