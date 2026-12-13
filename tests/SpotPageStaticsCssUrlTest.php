<?php

use PHPUnit\Framework\TestCase;

class SpotPageStaticsCssUrlTest extends TestCase
{
    public function testRelativeUrlIsRewrittenToTheCssFileFolder()
    {
        $css = $this->rewrite('a { background: url("../img/sprite.png") no-repeat; }');

        $this->assertSame('a { background: URL(templates/nova/css/../img/sprite.png) no-repeat; }', $css);
    }

    public function testDataUrlIsKeptAsIs()
    {
        $source = "a { background: url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg'%3E%3C/svg%3E\") no-repeat; }";

        $this->assertSame($source, $this->rewrite($source));
    }

    private function rewrite($css)
    {
        $page = (new ReflectionClass(SpotPage_statics::class))->newInstanceWithoutConstructor();
        $property = new ReflectionProperty(SpotPage_statics::class, '_currentCssFile');
        $property->setAccessible(true);
        $property->setValue($page, 'templates/nova/css');

        return preg_replace_callback('/url\(([^)]+)\)/i', [$page, 'cbFixCssUrl'], $css);
    }
}
