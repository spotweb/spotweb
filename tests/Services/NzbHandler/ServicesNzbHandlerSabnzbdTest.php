<?php

use PHPUnit\Framework\TestCase;

class ServicesNzbHandlerSabnzbdTest extends TestCase
{
    private function nzbHandling($action)
    {
        return [
            'action'         => $action,
            'prepare_action' => 'merge',
            'sabnzbd'        => [
                'url'      => 'http://sab.test:8080/',
                'apikey'   => 'key',
                'username' => '',
                'password' => '',
            ],
        ];
    }

    private function settings()
    {
        return $this->getMockBuilder(Services_Settings_Container::class)
            ->disableOriginalConstructor()->getMock();
    }

    public function testBrowserSabnzbdHasTheSameApiAsPushSabnzbd()
    {
        $push = new Services_NzbHandler_Pushsabnzbd($this->settings(), $this->nzbHandling('push-sabnzbd'));
        $client = new Services_NzbHandler_Clientsabnzbd($this->settings(), $this->nzbHandling('client-sabnzbd'));

        $this->assertNotFalse($client->hasApiSupport());
        $this->assertSame($push->hasApiSupport(), $client->hasApiSupport());
    }

    public function testJobPasswordIsTrimmed()
    {
        $handler = new Services_NzbHandler_Pushsabnzbd($this->settings(), $this->nzbHandling('push-sabnzbd'));
        $handler->setJobPassword("  s3cr3t \n");

        $property = new ReflectionProperty(Services_NzbHandler_abs::class, '_jobPassword');
        $property->setAccessible(true);
        $this->assertSame('s3cr3t', $property->getValue($handler));
    }

    public function testJobCategoryIsTrimmed()
    {
        $handler = new Services_NzbHandler_Clientsabnzbd($this->settings(), $this->nzbHandling('client-sabnzbd'));
        $handler->setJobCategory(' films ');

        $property = new ReflectionProperty(Services_NzbHandler_abs::class, '_jobCategory');
        $property->setAccessible(true);
        $this->assertSame('films', $property->getValue($handler));
    }

    /** @dataProvider passwordHints */
    public function testPasswordHintFromSpot($title, $description, $expected)
    {
        $helper = (new ReflectionClass(SpotTemplateHelper::class))->newInstanceWithoutConstructor();

        $this->assertSame($expected, $helper->getNzbPasswordHint(['title' => $title, 'description' => $description]));
    }

    public function passwordHints()
    {
        return [
            'title braces'        => ['Movie 2026 {{abc123}}', '', 'abc123'],
            'dutch label'         => ['Movie', 'Mooie film<br>Wachtwoord: geheim!<br>Veel plezier', 'geheim!'],
            'quoted after equals' => ['Movie', 'PW = "s3cr3t"', 's3cr3t'],
            'is'                  => ['Movie', 'The password is hunter2', 'hunter2'],
            'brackets'            => ['Movie', 'ww: [Spot123]', 'Spot123'],
            'no password'         => ['Movie', 'No password needed', ''],
            'word containing pass'=> ['Movie', 'compass: north', ''],
            'entities'            => ['Movie', 'Password: a&amp;b', 'a&b'],
            'raw br tags'         => ['Movie', 'Compilation[br]PASSWORD: Samurai-Haruki[br][br]Enjoy', 'Samurai-Haruki'],
            'raw bold tags'       => ['Movie', '[b]Wachtwoord:[/b] geheim[br]', 'geheim'],
            'says without'        => ['Movie', 'Ondertitels: ja[br]Wachtwoord: deze download is zonder wachtwoord geplaatst', ''],
            'says none'           => ['Movie', 'Password: none', ''],
            'says geen'           => ['Movie', 'Wachtwoord: geen', ''],
            'dash'                => ['Movie', 'pw: -', ''],
        ];
    }

    /** @dataProvider passwordHints */
    public function testBackendFindsTheSamePassword($title, $description, $expected)
    {
        $this->assertSame($expected, Services_NzbHandler_abs::findPasswordHint($title, $description));
    }
}
