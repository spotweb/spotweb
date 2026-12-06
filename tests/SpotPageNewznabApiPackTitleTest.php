<?php

use PHPUnit\Framework\TestCase;

class SpotPageNewznabApiPackTitleTest extends TestCase
{
    private $page;
    private $packTitle;

    protected function setUp(): void
    {
        $ref = new ReflectionClass(SpotPage_newznabapi::class);
        $this->page = $ref->newInstanceWithoutConstructor();
        $this->packTitle = $ref->getMethod('packTitle');
        $this->packTitle->setAccessible(true);
    }

    /** @dataProvider packTitleProvider */
    public function testPackTitleRewritesSeasonRangesAndPreservesNonRanges($input, $expected)
    {
        $this->assertSame($expected, $this->packTitle->invoke($this->page, $input));
    }

    public function packTitleProvider()
    {
        return [
            'standard dutch tm pack' => [
                'Een.Huis.Vol.S22E01.DUTCH.1080p.WEB.h264-KIJKDOOS tm Een.Huis.Vol.S22E10.DUTCH.1080p.WEB.h264-TRIPEL',
                'Een.Huis.Vol.S22E01-E10.DUTCH.1080p.WEB.h264-KIJKDOOS',
            ],
            'four digit soap episodes' => [
                'The.Bold.And.The.Beautiful.S38E9807.DUTCH.SUBBED.1080p.WEB.h264 tm The.Bold.And.The.Beautiful.S38E9810.DUTCH.SUBBED.1080p.WEB.h264',
                'The.Bold.And.The.Beautiful.S38E9807-E9810.DUTCH.SUBBED.1080p.WEB.h264',
            ],
            'same unpadded seasons' => [
                'Show.S1E01.tm.Show.S1E10',
                'Show.S1E01-E10',
            ],
            'unpadded first season matches zero-padded second season' => [
                'Show.S1E01.tm.Show.S01E10',
                'Show.S1E01-E10',
            ],
            'zero-padded first season matches unpadded second season' => [
                'Show.S01E01.tm.Show.S1E10',
                'Show.S01E01-E10',
            ],
            'slash separator t/m' => [
                'Show.S02E01.1080p t/m Show.S02E08.1080p',
                'Show.S02E01-E08.1080p',
            ],
            'dotted separator t.m. uppercase' => [
                'Show.S03E01.1080p T.M. Show.S03E06.1080p',
                'Show.S03E01-E06.1080p',
            ],
            'dot-separated t.m. without spaces' => [
                'Show.S03E01.t.m.Show.S03E06',
                'Show.S03E01-E06',
            ],
            'different seasons left unchanged' => [
                'Show.S01E01.1080p tm Show.S02E10.1080p',
                'Show.S01E01.1080p tm Show.S02E10.1080p',
            ],
            'descending range left unchanged' => [
                'Show.S01E10.1080p tm Show.S01E01.1080p',
                'Show.S01E10.1080p tm Show.S01E01.1080p',
            ],
            'equal episode range left unchanged' => [
                'Show.S01E05.1080p tm Show.S01E05.1080p',
                'Show.S01E05.1080p tm Show.S01E05.1080p',
            ],
            'single episode title left unchanged' => [
                'Een.Huis.Vol.S22E01.DUTCH.1080p.WEB.h264-KIJKDOOS',
                'Een.Huis.Vol.S22E01.DUTCH.1080p.WEB.h264-KIJKDOOS',
            ],
        ];
    }
}
