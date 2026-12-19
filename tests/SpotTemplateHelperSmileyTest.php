<?php

use PHPUnit\Framework\TestCase;

class SpotTemplateHelperSmileyTest extends TestCase
{
    private function helper($class)
    {
        return (new ReflectionClass($class))->newInstanceWithoutConstructor();
    }

    public function testImageThemesStillRenderSmileyImages()
    {
        foreach (['SpotTemplateHelper_We1rdo', 'SpotTemplateHelper_Modern', 'SpotTemplateHelper_Mobile'] as $class) {
            $helper = $this->helper($class);
            $this->assertSame($helper->getSmileyList(), $helper->getSmileyRenderList(), $class);

            $html = $helper->formatContent('hi [img=smile] there');
            $this->assertStringContainsString('<img src="'.$helper->getSmileyList()['smile'].'">', $html, $class);
            $this->assertStringNotContainsString('class="smiley"', $html, $class);
        }
    }

    public function testNovaRendersEverySmileyAsEmoji()
    {
        $helper = $this->helper('SpotTemplateHelper_Nova');
        $this->assertSame(array_keys($helper->getSmileyList()), array_keys($helper->getSmileyEmoji()));

        $html = $helper->formatContent('hi [img=smile] there [img=knipoog]');
        $this->assertStringContainsString('<span class="smiley" role="img" aria-label="smile" title="smile">🙂</span>', $html);
        $this->assertStringContainsString('title="knipoog">😉</span>', $html);
        $this->assertStringNotContainsString('<img', $html);
    }

    public function testUnknownSmileyCodesShowNothing()
    {
        foreach (['SpotTemplateHelper_We1rdo', 'SpotTemplateHelper_Nova'] as $class) {
            $html = $this->helper($class)->formatContent('a [img=doesnotexist] b');
            $this->assertStringNotContainsString('<img', $html, $class);
            $this->assertStringNotContainsString('smiley', $html, $class);
        }
    }
}
