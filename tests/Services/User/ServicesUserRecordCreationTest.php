<?php

use PHPUnit\Framework\TestCase;

class ServicesUserRecordCreationTest extends TestCase
{
    /**
     * @dataProvider invalidUsers
     */
    public function testInvalidUsersAreNotCreated(array $changes, $existingUsername, $existingEmail, $error)
    {
        $userDao = $this->createMock(Dao_Base_User::class);
        $userDao->method('findUserIdForName')->willReturn($existingUsername);
        $userDao->method('userEmailExists')->willReturn($existingEmail);
        $userDao->expects($this->never())->method('addUser');
        $factory = $this->createMock(Dao_Factory::class);
        $factory->method('getUserDao')->willReturn($userDao);
        $service = new Services_User_Record($factory, $this->createMock(Services_Settings_Container::class));

        $result = $service->createUserRecord(array_replace($this->validUser(), $changes));

        $this->assertFalse($result->isSuccess());
        $this->assertContains($error, $result->getErrors());
    }

    public function invalidUsers()
    {
        return [
            'reserved username'  => [['username' => 'ADMIN'], false, false, _('Invalid username chosen')],
            'short username'     => [['username' => 'ab'], false, false, _('Invalid username chosen')],
            'short firstname'    => [['firstname' => 'A'], false, false, _('Not a valid firstname')],
            'short lastname'     => [['lastname' => 'B'], false, false, _('Not a valid lastname')],
            'invalid email'      => [['mail' => 'invalid'], false, false, _('Not a valid email address')],
            'duplicate email'    => [[], false, 77, _('Mailaddress is already in use')],
            'duplicate username' => [[], 77, false, sprintf(_("'%s' already exists"), 'example')],
        ];
    }

    public function testValidUserIsCreatedWithKeysAndDefaultSettings()
    {
        $storedUser = null;
        $userDao = $this->createMock(Dao_Base_User::class);
        $userDao->method('findUserIdForName')->willReturn(false);
        $userDao->method('userEmailExists')->willReturn(false);
        $userDao->expects($this->once())->method('addUser')
            ->willReturnCallback(function ($user) use (&$storedUser) {
                $storedUser = $user;

                return ['userid' => 42];
            });
        $userDao->expects($this->once())->method('setUserRsaKeys')
            ->with(42, $this->isType('string'), $this->isType('string'));
        $userDao->method('getUser')->with(1)->willReturn(['prefs' => []]);
        $userDao->expects($this->once())->method('setUser')
            ->with($this->callback(function ($user) {
                return $user['userid'] === 42 && $user['prefs']['newspotdefault_tag'] === 'example';
            }));
        $userDao->expects($this->once())->method('setUserGroupList')->with(42, [3]);

        $filterDao = $this->createMock(Dao_Base_UserFilter::class);
        $filterDao->expects($this->once())->method('copyFilterList')->with(1, 42);
        $factory = $this->createMock(Dao_Factory::class);
        $factory->method('getUserDao')->willReturn($userDao);
        $factory->method('getUserFilterDao')->willReturn($filterDao);

        $settings = $this->createMock(Services_Settings_Container::class);
        $settings->method('get')->willReturnMap([
            ['openssl_cnf_path', dirname(__DIR__, 3).'/lib/openssl/openssl.cnf'],
            ['pass_salt', 'test-salt'],
            ['nonauthenticated_userid', 1],
            ['newuser_grouplist', [3]],
        ]);
        $service = new Services_User_Record($factory, $settings);

        $result = $service->createUserRecord($this->validUser());

        $this->assertTrue($result->isSuccess(), implode(', ', $result->getErrors()));
        $this->assertSame(42, $result->getData('userid'));
        $this->assertSame('example', $result->getData('username'));
        $password = $result->getData('password');
        $this->assertIsString($password);
        $this->assertNotSame('', $password);
        $this->assertSame('example', $storedUser['username']);
        $this->assertNotEmpty($storedUser['publickey']);
        $this->assertNotEmpty($storedUser['privatekey']);
        $this->assertSame(Services_User_Util::passToHash('test-salt', $password), $storedUser['passhash']);
        $this->assertSame($password, $result->getData('userrecord')['newpassword1']);
    }

    private function validUser()
    {
        return [
            'username'  => 'example',
            'firstname' => 'Jane',
            'lastname'  => 'Example',
            'mail'      => 'jane@example.invalid',
        ];
    }
}
