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
