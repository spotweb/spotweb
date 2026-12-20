<?php

use PHPUnit\Framework\TestCase;

class SpotPageCatsjsonSelectionTest extends TestCase
{
    /**
     * @dataProvider selections
     */
    public function testCategoryTreeShowsTheSelectedValues($tree, $expected)
    {
        $connection = $this->getMockForAbstractClass(dbeng_abs::class);
        $connection->method('safe')->willReturnCallback(function ($value) {
            return "'".$value."'";
        });

        $userFilters = $this->getMockBuilder(Dao_Base_UserFilter::class)->disableOriginalConstructor()->getMock();
        $userFilters->method('getUserIndexFilter')->willReturn(false);
        $factory = $this->getMockForAbstractClass(Dao_Factory::class);
        $factory->method('getConnection')->willReturn($connection);
        $factory->method('getUserFilterDao')->willReturn($userFilters);

        $page = $this->getMockBuilder(SpotPage_catsjson::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['sendExpireHeaders'])
            ->getMock();
        $properties = [
            [SpotPage_Abs::class, '_daoFactory', $factory],
            [SpotPage_Abs::class, '_settings', $this->createMock(Services_Settings_Container::class)],
            [SpotPage_Abs::class, '_currentSession', ['user' => ['userid' => 1]]],
            [SpotPage_catsjson::class, '_params', [
                'search'            => ['tree' => $tree],
                'disallowstrongnot' => false,
                'category'          => 0,
                'subcatz'           => '0',
            ]],
        ];
        foreach ($properties as $property) {
            $reflection = new ReflectionProperty($property[0], $property[1]);
            $reflection->setAccessible(true);
            $reflection->setValue($page, $property[2]);
        }

        ob_start();
        $page->categoriesToJson();
        $nodes = json_decode(ob_get_clean(), true);
        $this->assertIsArray($nodes);
        $selected = [];
        foreach ($nodes as $group) {
            foreach ($group['children'] as $node) {
                $selected[$node['key']] = $node['select'];
            }
        }

        foreach ($expected as $key => $value) {
            $this->assertArrayHasKey($key, $selected);
            $this->assertSame($value, $selected[$key]);
        }
    }

    public function selections()
    {
        return [
            'full subcategory' => ['cat0_z0_a', [
                'cat0_z0_a0'  => true,
                'cat0_z0_a1'  => true,
                'cat0_z0_a10' => true,
                'cat0_z0_b0'  => false,
            ]],
            'full subcategory with excluded value' => ['cat0_z0_a,!cat0_z0_a1', [
                'cat0_z0_a0'  => true,
                'cat0_z0_a1'  => false,
                'cat0_z0_a10' => true,
            ]],
            'whole subtype' => ['cat0_z0', [
                'cat0_z0_a0' => true,
                'cat0_z0_b0' => true,
            ]],
        ];
    }
}
