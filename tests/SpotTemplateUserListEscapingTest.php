<?php

use PHPUnit\Framework\TestCase;

class SpotTemplateUserListEscapingTestHelper
{
    private $mail;

    public function __construct($mail)
    {
        $this->mail = $mail;
    }

    public function getUserList()
    {
        return [[
            'userid'     => 1,
            'username'   => 'user',
            'firstname'  => 'Test',
            'lastname'   => 'User',
            'mail'       => $this->mail,
            'lastvisit'  => 0,
            'lastipaddr' => '127.0.0.1',
        ]];
    }

    public function allowed()
    {
        return false;
    }

    public function getGroupListForUser()
    {
        return [];
    }

    public function makeEditUserUrl()
    {
        return '#';
    }

    public function formatDate()
    {
        return '';
    }
}

class SpotTemplateUserListEscapingTest extends TestCase
{
    /**
     * @dataProvider themes
     */
    public function testMailIsEscapedInUserList($theme)
    {
        $maliciousMail = '"><svg onload=alert(1)>&';
        $maliciousOutput = $this->renderUserList($theme, $maliciousMail);

        $this->assertStringContainsString('&quot;&gt;&lt;svg onload=alert(1)&gt;&amp;', $maliciousOutput);
        $this->assertStringNotContainsString('<svg onload=alert(1)>', $maliciousOutput);

        $normalOutput = $this->renderUserList($theme, 'admin@example.com');
        $this->assertStringContainsString('admin@example.com', $normalOutput);
    }

    public function themes()
    {
        return [
            ['modern'],
            ['we1rdo'],
            ['nova'],
        ];
    }

    private function renderUserList($theme, $mail)
    {
        $tplHelper = new SpotTemplateUserListEscapingTestHelper($mail);
        $template = dirname(__DIR__).DIRECTORY_SEPARATOR.'templates'.DIRECTORY_SEPARATOR.$theme.DIRECTORY_SEPARATOR.'listusers.inc.php';

        ob_start();
        include $template;

        return ob_get_clean();
    }
}
