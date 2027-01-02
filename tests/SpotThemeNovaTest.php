<?php

use PHPUnit\Framework\TestCase;

class SpotThemeNovaTest extends TestCase
{
    public function testNovaThemeIsDiscoverableAndComplete()
    {
        $this->assertArrayHasKey('nova', SpotThemes::discoverThemes());
        $this->assertSame('SpotTemplateHelper_Nova', SpotThemes::getThemeHelperClassName('nova'));
        $this->assertTrue(class_exists('SpotTemplateHelper_Nova'));

        $settings = $this->getMockBuilder(Services_Settings_Container::class)
            ->disableOriginalConstructor()->getMock();
        $settings->method('get')->with('valid_templates')->willReturn([]);
        $this->assertArrayHasKey('nova', SpotThemes::getConfiguredThemes($settings));

        $validation = SpotThemes::validateTheme('nova');
        $this->assertTrue($validation['is_valid'], implode(', ', $validation['missing_files']));
    }

    public function testJsStringCannotLeaveTheAttributeOrTheString()
    {
        $helper = $this->getMockBuilder(SpotTemplateHelper_Nova::class)
            ->disableOriginalConstructor()->onlyMethods([])->getMock();
        $value = "'+(x=1)+'\"<b>&\\@spot.net";
        $attribute = $helper->jsString($value);

        $this->assertStringNotContainsString("'", $attribute);
        $this->assertStringNotContainsString('"', $attribute);
        $this->assertStringNotContainsString('<', $attribute);
        // The browser decodes the attribute first, then reads the string
        $this->assertSame($value, json_decode(html_entity_decode($attribute, ENT_QUOTES, 'UTF-8')));
    }

    /** @dataProvider hostileContent */
    public function testFormatContentOnlyKeepsSafeHtml($content)
    {
        $doc = new DOMDocument();
        $doc->loadHTML('<html><body>'.$this->contentHelper()->formatContent($content).'</body></html>', LIBXML_NOERROR | LIBXML_NOWARNING);

        foreach ((new DOMXPath($doc))->query('//body//@*') as $attribute) {
            $this->assertStringStartsNotWith('on', strtolower($attribute->nodeName));
            $this->assertDoesNotMatchRegularExpression('/^\s*(javascript|data|vbscript):/i', $attribute->nodeValue);
        }
        $this->assertSame(0, $doc->getElementsByTagName('script')->length);
    }

    public function hostileContent()
    {
        return [
            'script link'           => ['[url=javascript:x()]a[/url]'],
            'script link, newline'  => ["[url=java\nscript:x()]a[/url]"],
            'script link, entity'   => ['[url=java&#115;cript:x()]a[/url]'],
            'link in a video'       => ['[youtube][url= onload=x() y=]a[/url][/youtube]'],
            'smiley in a video'     => ['[youtube][img=smile] onload=x() [/youtube]'],
            'link in a link'        => ['[q][url=a[url= onmouseover=x() ]b[/url]]c[/url]'],
            'plain html'            => ['<script>x()</script><img src=x onerror=x()>'],
        ];
    }

    public function testFormatContentKeepsNormalMarkup()
    {
        $html = $this->contentHelper()->formatContent("[b]é[/b]\n  [url=https://a.b/?c=1&d=2]x[/url] [youtube]abc-123_X[/youtube] <i>");

        $this->assertStringContainsString("<b>é</b>\n  ", $html);
        $this->assertStringContainsString('<a href="https://a.b/?c=1&amp;d=2">x</a>', $html);
        $this->assertStringContainsString('src="https://www.youtube.com/embed/abc-123_X"', $html);
        $this->assertStringContainsString('&lt;i&gt;', $html);
    }

    public function testUsenetHeadersCannotBreakOutOfAttributes()
    {
        $helper = $this->contentHelper();
        $security = $this->getMockBuilder(SpotSecurity::class)->disableOriginalConstructor()->getMock();
        $security->method('allowed')->willReturnCallback(function ($permission) {
            return $permission !== SpotSecurity::spotsec_consume_api;
        });
        $nzbHandler = $this->getMockBuilder(Services_NzbHandler_abs::class)->disableOriginalConstructor()->getMock();
        $nzbHandler->method('generateNzbHandlerUrl')->willReturnCallback(function ($spot) {
            return $spot['messageid'];
        });
        $values = [
            '_spotSec'        => $security,
            '_nzbHandler'     => $nzbHandler,
            '_currentSession' => ['user' => ['userid' => 1, 'prefs' => ['nzbhandling' => ['action' => 'push-sabnzbd']]]],
        ];
        foreach ($values as $name => $value) {
            $property = new ReflectionProperty(SpotTemplateHelper::class, $name);
            $property->setAccessible(true);
            $property->setValue($helper, $value);
        }

        $this->assertSame('data:image/png;base64,iVBORw0K+/=onerror=x', $helper->makeCommenterImageUrl(['user-avatar' => "iVBORw0K+/=' onerror='x()"]));
        $this->assertSame('a%27%2Bx%28%29%2B%27%22%3Cb%40spot.net', $helper->makeSabnzbdUrl(['messageid' => "a'+x()+'\"<b@spot.net"]));
    }

    private function contentHelper()
    {
        return (new ReflectionClass(SpotTemplateHelper_Nova::class))->newInstanceWithoutConstructor();
    }

    public function testNovaSelectionPermissionIsAddedForAuthenticatedUsers()
    {
        $connection = $this->getMockForAbstractClass(dbeng_abs::class);
        $novaQueries = 0;
        $novaInserts = 0;
        $connection->method('singleQuery')->willReturnCallback(function ($sql) use (&$novaQueries) {
            $novaQueries += (strpos($sql, "objectid='nova'") !== false) ? 1 : 0;

            return false;
        });
        $connection->method('rawExec')->willReturnCallback(function ($sql) use (&$novaInserts) {
            $novaInserts += (strpos($sql, "'nova'") !== false) ? 1 : 0;
        });

        $daoFactory = $this->getMockForAbstractClass(Dao_Factory::class);
        $daoFactory->method('getConnection')->willReturn($connection);

        $settings = $this->getMockBuilder(Services_Settings_Container::class)
            ->disableOriginalConstructor()->getMock();
        $settings->method('get')->with('securityversion')->willReturn('0.35');

        $upgrade = new Services_Upgrade_Users($daoFactory, $settings);
        $upgrade->updateSecurityGroups(false);

        $this->assertSame(1, $novaQueries);
        $this->assertSame(1, $novaInserts);
    }

    public function testNovaSelectionPermissionIsNotDuplicated()
    {
        $connection = $this->getMockForAbstractClass(dbeng_abs::class);
        $novaInserts = 0;
        $connection->method('singleQuery')->willReturn(true);
        $connection->method('rawExec')->willReturnCallback(function ($sql) use (&$novaInserts) {
            $novaInserts += (strpos($sql, "'nova'") !== false) ? 1 : 0;
        });

        $daoFactory = $this->getMockForAbstractClass(Dao_Factory::class);
        $daoFactory->method('getConnection')->willReturn($connection);

        $settings = $this->getMockBuilder(Services_Settings_Container::class)
            ->disableOriginalConstructor()->getMock();
        $settings->method('get')->with('securityversion')->willReturn('0.35');

        $upgrade = new Services_Upgrade_Users($daoFactory, $settings);
        $upgrade->updateSecurityGroups(false);

        $this->assertSame(0, $novaInserts);
    }
}
