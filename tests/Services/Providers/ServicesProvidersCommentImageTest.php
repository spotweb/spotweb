<?php

use PHPUnit\Framework\TestCase;

class ServicesProvidersCommentImageTest extends TestCase
{
    private function fetchWith(array $httpResult, $size = 32)
    {
        $http = $this->getMockBuilder(Services_Providers_Http::class)
            ->disableOriginalConstructor()
            ->getMock();
        $http->method('performCachedGet')->willReturn($httpResult);

        $provider = new Services_Providers_CommentImage($http);

        return $provider->fetchGravatarImage(['md5' => str_repeat('a', 32), 'size' => $size]);
    }

    private function png($size)
    {
        $img = imagecreatetruecolor($size, $size);
        ob_start();
        imagepng($img);

        return ob_get_clean();
    }

    public function testGravatarImageIsPassedThrough()
    {
        $png = $this->png(32);
        $data = $this->fetchWith([200, $png]);

        $this->assertSame($png, $data['content']);
        $this->assertSame(IMAGETYPE_PNG, $data['metadata']['imagetype']);
    }

    /** @dataProvider failedFetchProvider */
    public function testFailedFetchGivesAPlaceholderInTheRequestedSize($httpResult)
    {
        $data = $this->fetchWith($httpResult, 48);

        $info = getimagesizefromstring($data['content']);
        $this->assertSame([48, 48, IMAGETYPE_PNG], [$info[0], $info[1], $info[2]]);
        $this->assertSame(IMAGETYPE_PNG, $data['metadata']['imagetype']);
        // A ttl makes getimage send no-cache headers, so the browser tries again next time
        $this->assertGreaterThan(0, $data['ttl']);
    }

    public function failedFetchProvider()
    {
        return [
            'http error'   => [[500, false]],
            'empty body'   => [[200, '']],
            'not an image' => [[200, '<html>rate limited</html>']],
        ];
    }

    public function testNoDelayPerAvatar()
    {
        $start = microtime(true);
        $this->fetchWith([200, $this->png(32)]);

        $this->assertLessThan(0.5, microtime(true) - $start);
    }
}
