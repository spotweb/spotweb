<?php

use PHPUnit\Framework\TestCase;

class SpotTemplateHelperReadStateTest extends TestCase
{
    public function testFullSpotCanBeFetchedWithoutMarkingItRead()
    {
        $pool = new ReflectionProperty(Services_Nntp_ClientPool::class, '_instances');
        $pool->setAccessible(true);
        $originalPool = $pool->getValue();
        $pool->setValue(null, []);

        try {
            $settings = $this->createMock(Services_Settings_Container::class);
            $settings->method('get')->willReturn(['host' => 'unused']);
            $security = $this->getMockBuilder(SpotSecurity::class)->disableOriginalConstructor()->getMock();
            $security->method('allowed')->willReturn(true);
            $spotDao = $this->getMockBuilder(Dao_Base_Spot::class)->disableOriginalConstructor()->getMock();
            $spotDao->method('getFullSpot')->willReturn([
                'fullxml' => '<Spotnet><Posting><Created>1</Created><Key></Key><Category>0</Category><Website></Website><Description></Description><Size>0</Size><Poster></Poster><Tag></Tag><Title>Test</Title><Image></Image><NZB></NZB></Posting></Spotnet>',
            ]);
            $stateDao = $this->getMockBuilder(Dao_Base_SpotStateList::class)->disableOriginalConstructor()->getMock();
            $stateDao->expects($this->once())->method('addToSeenList')->with('example', 3);
            $factory = $this->getMockBuilder(Dao_Sqlite_Factory::class)->getMock();
            $factory->method('getSpotDao')->willReturn($spotDao);
            $factory->method('getSpotStateListDao')->willReturn($stateDao);
            $session = ['security' => $security, 'user' => ['userid' => 3, 'prefs' => ['keep_seenlist' => true]]];
            $helper = new SpotTemplateHelper($settings, $session, $factory, []);

            $helper->getFullSpot('example', false);
            $helper->getFullSpot('example');
        } finally {
            $pool->setValue(null, $originalPool);
        }
    }
}
