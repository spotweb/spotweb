<?php

use PHPUnit\Framework\TestCase;

class SpotTemplateHelperTitleEscapingTest extends TestCase
{
    /** @dataProvider titles */
    public function testTitleCannotBreakOutOfQuotedAttributes($title)
    {
        $helper = $this->getMockBuilder(SpotTemplateHelper::class)
            ->disableOriginalConstructor()
            ->setMethods(['makeSabnzbdUrl', 'makeSearchUrl', 'makeSpotUrl', 'makeCatUrl', 'makeSubCatUrl', 'makePosterUrl'])
            ->getMock();
        $session = new ReflectionProperty(SpotTemplateHelper::class, '_currentSession');
        $session->setAccessible(true);
        $session->setValue($helper, ['user' => ['prefs' => ['nzbhandling' => ['action' => 'disable']]]]);

        $spot = $helper->formatSpotHeader([
            'title'         => $title,
            'poster'        => 'poster',
            'category'      => 0,
            'subcata'       => '',
            'subcatd'       => '',
            'commentcount'  => 0,
            'rating'        => 0,
            'downloadstamp' => null,
            'seenstamp'     => null,
            'watchstamp'    => null,
        ]);

        $this->assertDoesNotMatchRegularExpression('/[<>"\']/', $spot['title']);
    }

    public function titles()
    {
        return [
            'single quote attribute breakout' => ["x' onmouseover='alert(1)"],
            'double quote attribute breakout' => ['x" onmouseover="alert(1)'],
            'script tag'                      => ['<script>alert(1)</script>'],
        ];
    }
}
