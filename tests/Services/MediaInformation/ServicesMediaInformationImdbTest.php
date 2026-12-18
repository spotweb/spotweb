<?php

use PHPUnit\Framework\TestCase;

class ServicesMediaInformationImdbTest extends TestCase
{
    public function testCurlOptionsIncludeConnectAndTotalTimeouts()
    {
        $cacheDao = $this->createMock(Dao_Cache::class);
        $imdb = new Services_MediaInformation_Imdb($cacheDao);

        $method = (new ReflectionClass($imdb))->getMethod('getCurlOptions');
        $method->setAccessible(true);

        $options = $method->invoke($imdb, 'find/tt0133093?external_source=imdb_id', 'test-token');

        $this->assertSame('https://api.themoviedb.org/3/find/tt0133093?external_source=imdb_id', $options[CURLOPT_URL]);
        $this->assertTrue($options[CURLOPT_RETURNTRANSFER]);
        $this->assertSame(5, $options[CURLOPT_CONNECTTIMEOUT]);
        $this->assertSame(15, $options[CURLOPT_TIMEOUT]);
        $this->assertContains('Authorization: Bearer test-token', $options[CURLOPT_HTTPHEADER]);

        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
            $this->assertSame(CURLSSLOPT_NATIVE_CA, $options[CURLOPT_SSL_OPTIONS]);
        } else {
            $this->assertArrayNotHasKey(CURLOPT_SSL_OPTIONS, $options);
        }
    }

    public function testRetrieveInfoRejectsEmptyTmdbApiKey()
    {
        $cacheDao = $this->createMock(Dao_Cache::class);
        $imdb = new Services_MediaInformation_Imdb($cacheDao);
        $imdb->setSearchid('0133093');
        $imdb->setCurrentsession(['user' => ['prefs' => ['tmdb_api_key' => '   ']]]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('no tmdb api key provided in user settings');

        $imdb->retrieveinfo();
    }
}
