<?php

use PHPUnit\Framework\TestCase;

class ServicesProvidersHttpCachedGetTest extends TestCase
{
    private function createHttp(Dao_Cache $cacheDao, array $performResult)
    {
        $http = $this->getMockBuilder(Services_Providers_Http::class)
            ->setConstructorArgs([$cacheDao])
            ->onlyMethods(['perform'])
            ->getMock();
        $http->method('perform')->willReturn($performResult);

        return $http;
    }

    public function testNotModifiedReturnsTheCachedCopy()
    {
        $cacheDao = $this->createMock(Dao_Cache::class);
        $cacheDao->method('getCachedHttp')->willReturn(['stamp' => time() - 7200, 'content' => 'cached-image']);
        $cacheDao->expects($this->once())->method('updateHttpCacheStamp');
        $cacheDao->expects($this->never())->method('saveHttpCache');

        $http = $this->createHttp($cacheDao, ['http_code' => 304, 'data' => '', 'curl_info' => ['redirect_count' => 0]]);

        $this->assertSame([304, 'cached-image'], $http->performCachedGet('https://example.test/a.png', true, 3600));
    }

    public function testModifiedReturnsAndStoresTheNewCopy()
    {
        $cacheDao = $this->createMock(Dao_Cache::class);
        $cacheDao->method('getCachedHttp')->willReturn(['stamp' => time() - 7200, 'content' => 'old-image']);
        $cacheDao->expects($this->once())->method('saveHttpCache')->with($this->anything(), 'new-image');

        $http = $this->createHttp($cacheDao, ['http_code' => 200, 'data' => 'new-image', 'curl_info' => ['redirect_count' => 0]]);

        $this->assertSame([200, 'new-image'], $http->performCachedGet('https://example.test/a.png', true, 3600));
    }

    public function testFreshCacheIsServedWithoutARequest()
    {
        $cacheDao = $this->createMock(Dao_Cache::class);
        $cacheDao->method('getCachedHttp')->willReturn(['stamp' => time() - 60, 'content' => 'cached-image']);

        $http = $this->getMockBuilder(Services_Providers_Http::class)
            ->setConstructorArgs([$cacheDao])
            ->onlyMethods(['perform'])
            ->getMock();
        $http->expects($this->never())->method('perform');

        $this->assertSame([304, 'cached-image'], $http->performCachedGet('https://example.test/a.png', true, 3600));
    }
}
