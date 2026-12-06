<?php

use PHPUnit\Framework\TestCase;

class ServicesMediaInformationTvmazeTest extends TestCase
{
    private function createTvmazeWithHttpMock($httpProvider)
    {
        $cacheDao = $this->createMock(Dao_Cache::class);
        $tvmaze = new Services_MediaInformation_Tvmaze($cacheDao);

        $prop = (new ReflectionClass(Services_MediaInformation_Abs::class))->getProperty('_httpProvider');
        $prop->setAccessible(true);
        $prop->setValue($tvmaze, $httpProvider);

        return $tvmaze;
    }

    /** @dataProvider lookupUrlsProvider */
    public function testLookupStoresRedirectedResponsesInCache($searchName, $searchId, $expectedUrl)
    {
        $http = $this->getMockBuilder(Services_Providers_Http::class)
            ->disableOriginalConstructor()
            ->getMock();
        $http->expects($this->once())
            ->method('performCachedGet')
            ->with($expectedUrl, true, 31 * 24 * 60 * 60)
            ->willReturn([200, json_encode(['name' => 'Game of Thrones'])]);

        $tvmaze = $this->createTvmazeWithHttpMock($http);
        $tvmaze->setSearchName($searchName);
        $tvmaze->setSearchid($searchId);

        $info = $tvmaze->retrieveInfo();

        $this->assertTrue($info->isValid());
        $this->assertSame('Game of Thrones', $info->getTitle());
    }

    public function lookupUrlsProvider()
    {
        return [
            'tvrage lookup redirects to show' => ['tvrage', '24493', 'https://api.tvmaze.com/lookup/shows?tvrage=24493'],
            'imdb lookup redirects to show'   => ['imdbid', '0944947', 'https://api.tvmaze.com/lookup/shows?imdb=tt0944947'],
            'direct tvmaze show lookup'       => ['tvmaze', '82', 'https://api.tvmaze.com/shows/82'],
        ];
    }

    public function testEmptyAndInvalidPayloadsReturnInvalidMediaInfo()
    {
        $http = $this->getMockBuilder(Services_Providers_Http::class)
            ->disableOriginalConstructor()
            ->getMock();
        $http->expects($this->exactly(2))
            ->method('performCachedGet')
            ->willReturnOnConsecutiveCalls([200, ''], [200, 'not-json']);

        $tvmaze = $this->createTvmazeWithHttpMock($http);
        $tvmaze->setSearchName('tvrage');
        $tvmaze->setSearchid('24493');

        $this->assertFalse($tvmaze->retrieveInfo()->isValid());
        $this->assertFalse($tvmaze->retrieveInfo()->isValid());
    }

    public function testUnknownSearchNameSkipsHttpCall()
    {
        $http = $this->getMockBuilder(Services_Providers_Http::class)
            ->disableOriginalConstructor()
            ->getMock();
        $http->expects($this->never())->method('performCachedGet');

        $tvmaze = $this->createTvmazeWithHttpMock($http);
        $tvmaze->setSearchName('unknown');
        $tvmaze->setSearchid('123');

        $this->assertFalse($tvmaze->retrieveInfo()->isValid());
    }
}
