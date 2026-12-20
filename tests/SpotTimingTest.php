<?php

use PHPUnit\Framework\TestCase;

class SpotTimingTest extends TestCase
{
    private $server;

    protected function setUp(): void
    {
        $this->server = $_SERVER;
        unset($_SERVER['HTTP_X_REQUESTED_WITH'], $_SERVER['HTTP_SEC_FETCH_DEST']);
        SpotTiming::enable();
        SpotTiming::enableHtml(true);
        SpotTiming::disableExtra(false);
        SpotTiming::clear();
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
        SpotTiming::disable();
    }

    /** @dataProvider requestProvider */
    public function testOnlyFullPagesGetTheTiming($requestedWith, $fetchDest, $expected)
    {
        if ($requestedWith !== null) {
            $_SERVER['HTTP_X_REQUESTED_WITH'] = $requestedWith;
        }
        if ($fetchDest !== null) {
            $_SERVER['HTTP_SEC_FETCH_DEST'] = $fetchDest;
        }

        $this->assertSame($expected, SpotTiming::isHtmlPageRequest());
    }

    public function requestProvider()
    {
        return [
            'browser page'          => [null, 'document', true],
            'page in a frame'       => [null, 'iframe', true],
            'no fetch header'       => [null, null, true],
            'jQuery ajax'           => ['XMLHttpRequest', 'empty', false],
            'jQuery, older browser' => ['XMLHttpRequest', null, false],
            'fetch()'               => [null, 'empty', false],
            'image'                 => [null, 'image', false],
        ];
    }

    public function testPanelEscapesNamesAndExtra()
    {
        SpotTiming::start('total');
        SpotTiming::start('<b>query</b>');
        SpotTiming::stop('<b>query</b>', ['SELECT "<script>"']);
        SpotTiming::stop('total');

        ob_start();
        SpotTiming::display();
        $html = ob_get_clean();

        $this->assertStringStartsWith('<details id="spotwebTiming"', $html);
        $this->assertStringContainsString('&lt;b&gt;query&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertSame(1, preg_match('/Timing: [0-9]+\.[0-9]{2} ms \(2\)/', $html));
        $this->assertStringEndsWith('</table></div></details>', $html);
    }

    public function testTextModeIsUnchanged()
    {
        SpotTiming::enableHtml(false);
        SpotTiming::start('total');
        SpotTiming::stop('total');

        ob_start();
        SpotTiming::display();
        $text = ob_get_clean();

        $this->assertStringStartsWith('+'.str_repeat('-', 157).'+', $text);
        $this->assertStringNotContainsString('<', $text);
    }
}
