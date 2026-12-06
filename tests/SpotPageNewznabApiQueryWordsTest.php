<?php

use PHPUnit\Framework\TestCase;

class SpotPageNewznabApiQueryWordsTest extends TestCase
{
    private $page;
    private $queryWords;

    protected function setUp(): void
    {
        $ref = new ReflectionClass(SpotPage_newznabapi::class);
        $this->page = $ref->newInstanceWithoutConstructor();
        $this->queryWords = $ref->getMethod('queryWords');
        $this->queryWords->setAccessible(true);
    }

    /** @dataProvider queryWordsProvider */
    public function testQueryWordsNormalizesPunctuationAndPreservesAcronyms($input, $expected)
    {
        $this->assertSame($expected, $this->queryWords->invoke($this->page, $input));
    }

    public function queryWordsProvider()
    {
        return [
            'dotted and hyphenated release name' => [
                'Show.S01E02.Title.2160p.WEB-DL.DDP5.1.H.265-GRP',
                'Show S01E02 Title 2160p WEB DL DDP5 1 H 265 GRP',
            ],
            'dotted acronym joined' => [
                'S.W.A.T.2017.S08E01.1080p-GRP',
                'SWAT 2017 S08E01 1080p GRP',
            ],
            'multiple dotted acronyms' => [
                'U.S.A. Today',
                'USA Today',
            ],
            'apostrophe preserved' => [
                "O'Shea.2024.1080p",
                "O'Shea 2024 1080p",
            ],
            'unicode letters preserved' => [
                'Café-Crème.2024',
                'Café Crème 2024',
            ],
            'punctuation-only query returned unchanged' => [
                '---',
                '---',
            ],
        ];
    }
}
