<?php

use PHPUnit\Framework\TestCase;

class SpotPageNewznabApiCapabilitiesTest extends TestCase
{
    private function renderCapabilities($operation, $format)
    {
        $ref = new ReflectionClass(SpotPage_newznabapi::class);
        $page = $this->getMockBuilder(SpotPage_newznabapi::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['sendExpireHeaders', 'sendContentTypeHeader'])
            ->getMock();
        $page->expects($this->once())->method('sendContentTypeHeader')->with($format);
        $settings = $this->createMock(Services_Settings_Container::class);
        $settings->method('get')->willReturnMap([
            ['spotweburl', 'https://example.invalid/'],
            ['retention', 0],
        ]);
        foreach ([
            '_settings'       => $settings,
            '_currentSession' => ['user' => ['mail' => 'user@example.invalid', 'firstname' => 'Test', 'lastname' => 'User', 'prefs' => ['perpage' => 50]]],
            '_params'         => ['t' => $operation, 'o' => $format],
        ] as $name => $value) {
            $property = $ref->getProperty($name);
            $property->setAccessible(true);
            $property->setValue($page, $value);
        }

        ob_start();

        try {
            $page->render();

            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    public function testCapabilitiesJsonIncludesServerLimitsAndCategories()
    {
        $result = json_decode($this->renderCapabilities('caps', 'json'), true);

        $this->assertIsArray($result);
        $this->assertSame('Spotweb', $result['caps']['server']['@attributes']['title']);
        $this->assertSame('50', $result['caps']['limits']['@attributes']['default']);
        $this->assertSame('1000', $result['caps']['categories']['category'][0]['@attributes']['id']);
    }

    public function testCapabilitiesXmlStillWorksWithShortOperation()
    {
        $result = simplexml_load_string($this->renderCapabilities('c', 'xml'));

        $this->assertNotFalse($result);
        $this->assertSame('Spotweb', (string) $result->server['title']);
        $this->assertSame('50', (string) $result->limits['default']);
        $this->assertSame('1000', (string) $result->categories->category[0]['id']);
    }

    public function testXmlElementToArrayPreservesRepeatedElementsAttributesAndText()
    {
        $ref = new ReflectionClass(SpotPage_newznabapi::class);
        $page = $ref->newInstanceWithoutConstructor();
        $method = $ref->getMethod('xmlElementToArray');
        $method->setAccessible(true);

        $doc = new DOMDocument('1.0', 'utf-8');
        $doc->loadXML('<root><category id="1000"><subcat id="1010">Movies</subcat><subcat id="1020">Series</subcat></category><category id="2000" /></root>');

        $result = $method->invoke($page, $doc->documentElement);

        $this->assertSame([
            'root' => [
                'category' => [
                    ['subcat' => [
                        ['@attributes' => ['id' => '1010'], '@text' => 'Movies'],
                        ['@attributes' => ['id' => '1020'], '@text' => 'Series'],
                    ], '@attributes' => ['id' => '1000']],
                    ['@attributes' => ['id' => '2000']],
                ],
            ],
        ], $result);
    }
}
