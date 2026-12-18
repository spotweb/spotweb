<?php

use PHPUnit\Framework\TestCase;

class SpotThemeLiquidGlassTest extends TestCase
{
    public function testLiquidGlassIsListedWithItsDisplayName()
    {
        $this->assertSame('Liquid Glass', SpotThemes::discoverThemes()['liquidglass']);
        $this->assertSame('SpotTemplateHelper_Liquidglass', SpotThemes::getThemeHelperClassName('liquidglass'));
        $this->assertTrue(class_exists('SpotTemplateHelper_Liquidglass'));
        $this->assertTrue(is_subclass_of('SpotTemplateHelper_Liquidglass', 'SpotTemplateHelper_Nova'));
        $this->assertSame('nova', SpotThemes::getThemeParent('liquidglass'));

        $settings = $this->getMockBuilder(Services_Settings_Container::class)
            ->disableOriginalConstructor()->getMock();
        $settings->method('get')->with('valid_templates')->willReturn([]);
        $this->assertSame('Liquid Glass', SpotThemes::getConfiguredThemes($settings)['liquidglass']);
    }

    public function testThemesWithoutManifestKeepTheirDirectoryName()
    {
        $this->assertSame('nova', SpotThemes::discoverThemes()['nova']);
        $this->assertSame('', SpotThemes::getThemeParent('nova'));
    }

    public function testLiquidGlassIsCompleteThroughItsParent()
    {
        $validation = SpotThemes::validateTheme('liquidglass');
        $this->assertTrue($validation['is_valid'], implode(', ', $validation['missing_files']));
        $this->assertFileExists('templates/liquidglass/css/liquidglass.css');
    }

    public function testLiquidGlassSelectionPermissionIsAddedForAuthenticatedUsers()
    {
        $glassInserts = [];
        $connection = $this->getMockForAbstractClass(dbeng_abs::class);
        $connection->method('singleQuery')->willReturn(false);
        $connection->method('rawExec')->willReturnCallback(function ($sql) use (&$glassInserts) {
            if (strpos($sql, "'liquidglass'") !== false) {
                $glassInserts[] = $sql;
            }
        });

        $daoFactory = $this->getMockForAbstractClass(Dao_Factory::class);
        $daoFactory->method('getConnection')->willReturn($connection);

        $settings = $this->getMockBuilder(Services_Settings_Container::class)
            ->disableOriginalConstructor()->getMock();
        $settings->method('get')->with('securityversion')->willReturn('0.36');

        $upgrade = new Services_Upgrade_Users($daoFactory, $settings);
        $upgrade->updateSecurityGroups(false);

        $this->assertCount(1, $glassInserts);
        $this->assertStringContainsString('VALUES(3, '.SpotSecurity::spotsec_select_template.", 'liquidglass')", $glassInserts[0]);
    }

    public function testLiquidGlassSelectionPermissionIsNotDuplicated()
    {
        $connection = $this->getMockForAbstractClass(dbeng_abs::class);
        $connection->method('singleQuery')->willReturn(true);
        $connection->expects($this->never())->method('rawExec');

        $daoFactory = $this->getMockForAbstractClass(Dao_Factory::class);
        $daoFactory->method('getConnection')->willReturn($connection);

        $settings = $this->getMockBuilder(Services_Settings_Container::class)
            ->disableOriginalConstructor()->getMock();
        $settings->method('get')->with('securityversion')->willReturn('0.36');

        $upgrade = new Services_Upgrade_Users($daoFactory, $settings);
        $upgrade->updateSecurityGroups(false);
    }
}
