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

    public function testNovaSelectionPermissionIsAddedForAuthenticatedUsers()
    {
        $connection = $this->getMockForAbstractClass(dbeng_abs::class);
        $connection->expects($this->once())
            ->method('singleQuery')
            ->with($this->stringContains("objectid='nova'"))
            ->willReturn(false);
        $connection->expects($this->once())
            ->method('rawExec')
            ->with($this->stringContains("'nova'"));

        $daoFactory = $this->getMockForAbstractClass(Dao_Factory::class);
        $daoFactory->method('getConnection')->willReturn($connection);

        $settings = $this->getMockBuilder(Services_Settings_Container::class)
            ->disableOriginalConstructor()->getMock();
        $settings->method('get')->with('securityversion')->willReturn('0.35');

        $upgrade = new Services_Upgrade_Users($daoFactory, $settings);
        $upgrade->updateSecurityGroups(false);
    }

    public function testNovaSelectionPermissionIsNotDuplicated()
    {
        $connection = $this->getMockForAbstractClass(dbeng_abs::class);
        $connection->expects($this->once())
            ->method('singleQuery')
            ->with($this->stringContains("objectid='nova'"))
            ->willReturn(true);
        $connection->expects($this->never())->method('rawExec');

        $daoFactory = $this->getMockForAbstractClass(Dao_Factory::class);
        $daoFactory->method('getConnection')->willReturn($connection);

        $settings = $this->getMockBuilder(Services_Settings_Container::class)
            ->disableOriginalConstructor()->getMock();
        $settings->method('get')->with('securityversion')->willReturn('0.35');

        $upgrade = new Services_Upgrade_Users($daoFactory, $settings);
        $upgrade->updateSecurityGroups(false);
    }
}
