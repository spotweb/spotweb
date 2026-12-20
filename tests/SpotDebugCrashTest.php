<?php

use PHPUnit\Framework\TestCase;

class SpotDebugCrashTest extends TestCase
{
    protected function setUp(): void
    {
        // SPOTWEB_VERSION is defined by Bootstrap.php
        class_exists('Bootstrap');
    }

    private function crashIn($secret)
    {
        // The argument must never show up in the trace
        try {
            $this->failWith($secret);
        } catch (Exception $x) {
            return $x;
        }
    }

    private function failWith($secret)
    {
        throw new Exception('Spot <'.$secret.'> is not in our database');
    }

    private function render(Throwable $x, $withTrace)
    {
        ob_start();
        SpotDebug::renderCrash($x, $withTrace);

        return ob_get_clean();
    }

    public function testWithTraceShowsPlaceAndCallPathWithoutArguments()
    {
        $html = $this->render($this->crashIn('apikey-1234'), true);

        $this->assertStringStartsWith('<div id="spotwebCrash"', $html);
        $this->assertStringContainsString('Spot &lt;apikey-1234&gt; is not in our database', $html);
        $this->assertStringContainsString('Exception in tests'.DIRECTORY_SEPARATOR.'SpotDebugCrashTest.php:', $html);
        $this->assertStringContainsString('SpotDebugCrashTest-&gt;failWith()', $html);
        // The call path has no arguments; the full dump, closed by default, has everything
        list($beforeDump, $dump) = explode('<details', $html, 2);
        $this->assertSame(1, substr_count($beforeDump, 'apikey-1234'));
        $this->assertStringContainsString('Full exception dump', $dump);
        $this->assertStringContainsString('apikey-1234', $dump);
        $this->assertStringNotContainsString('<details open', $html);
    }

    public function testWithoutTraceOnlyTheMessage()
    {
        $html = $this->render($this->crashIn('x'), false);

        $this->assertStringContainsString('Spot &lt;x&gt; is not in our database', $html);
        $this->assertStringContainsString('crashed', $html);
        $this->assertStringNotContainsString('failWith', $html);
        $this->assertStringNotContainsString('<pre', $html);
        $this->assertStringNotContainsString('<details', $html);
    }

    public function testPhpErrorsAreRenderedToo()
    {
        try {
            intdiv(1, 0);
        } catch (DivisionByZeroError $x) {
        }

        $html = $this->render($x, true);

        $this->assertStringContainsString('DivisionByZeroError in tests', $html);
    }
}
