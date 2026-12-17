<?php

use PHPUnit\Framework\TestCase;

class ServicesActionsCreateUserTest extends TestCase
{
    public function testFailedCreationReturnsErrorsWithoutNotifications()
    {
        $settings = $this->createMock(Services_Settings_Container::class);
        $factory = $this->createMock(Dao_Factory::class);
        $factory->expects($this->never())->method('getNotificationDao');

        $result = new Dto_FormResult();
        $result->addError('Invalid user');
        $user = ['username' => 'example'];
        $action = $this->createAction($settings, $factory, $user, $result);

        $actual = $action->createNewUser($user, []);

        $this->assertSame($result, $actual);
        $this->assertFalse($actual->isSuccess());
        $this->assertSame(['Invalid user'], $actual->getErrors());
    }

    /**
     * @dataProvider welcomeMailSettings
     */
    public function testSuccessfulCreationRemovesUserRecordAndChecksWelcomeMail(
        $requested,
        $alwaysSend,
        $shouldCheckPermission
    ) {
        $settings = $this->createMock(Services_Settings_Container::class);
        $settings->method('get')->with('sendwelcomemail')->willReturn($alwaysSend);
        $userDao = $this->createMock(Dao_Base_User::class);
        $userDao->expects($this->atLeastOnce())->method('getUserList')->willReturn([]);
        $factory = $this->createMock(Dao_Factory::class);
        $factory->method('getUserDao')->willReturn($userDao);

        $security = $this->createMock(SpotSecurity::class);
        $security->expects($shouldCheckPermission ? $this->once() : $this->never())
            ->method('allowed')
            ->with(SpotSecurity::spotsec_send_notifications_services, 'welcomemail')
            ->willReturn(false);

        $user = ['username' => 'example'];
        $record = ['username' => 'example', 'privatekey' => 'private'];
        if ($requested) {
            $record['sendmail'] = 'on';
        }
        $result = new Dto_FormResult();
        $result->addData('username', 'example');
        $result->addData('password', 'generated');
        $result->addData('userrecord', $record);
        $action = $this->createAction($settings, $factory, $user, $result);

        $actual = $action->createNewUser($user, ['security' => $security]);

        $this->assertSame($result, $actual);
        $this->assertTrue($actual->isSuccess());
        $this->assertSame(['username' => 'example', 'password' => 'generated'], $actual->getData());
    }

    public function welcomeMailSettings()
    {
        return [
            'not requested'  => [false, false, false],
            'requested'      => [true, false, true],
            'always send'    => [false, true, true],
            'both enabled'   => [true, true, true],
        ];
    }

    private function createAction($settings, $factory, array $user, Dto_FormResult $result)
    {
        $record = $this->createMock(Services_User_Record::class);
        $record->expects($this->once())->method('createUserRecord')->with($user)->willReturn($result);
        $action = new Services_Actions_CreateUser($settings, $factory);
        $property = new ReflectionProperty(Services_Actions_CreateUser::class, '_svcUserRecord');
        $property->setAccessible(true);
        $property->setValue($action, $record);

        return $action;
    }
}
