<?php

use PHPUnit\Framework\TestCase;

class ServicesProvidersCommentImageTest extends TestCase
{
    private function identicon($params)
    {
        return (new Services_Providers_CommentImage())->createIdenticon($params);
    }

    public function testSameCommenterAlwaysGetsTheSameImage()
    {
        $params = ['md5' => md5('a'), 'size' => '32'];

        $this->assertSame($this->identicon($params), $this->identicon($params));
    }

    public function testCommentersGetDifferentImages()
    {
        $images = [];
        for ($i = 0; $i < 200; $i++) {
            $images[] = $this->identicon(['md5' => md5((string) $i), 'size' => '32'])['content'];
        } // for

        $this->assertCount(200, array_unique($images));
    }

    public function testBrowserMayKeepTheImage()
    {
        // A ttl makes getimage send no-cache headers
        $this->assertArrayNotHasKey('ttl', $this->identicon(['md5' => md5('a')]));
    }

    /** @dataProvider paramsProvider */
    public function testAlwaysGivesAPngInAValidSize($params, $size)
    {
        $data = $this->identicon($params);

        $info = getimagesizefromstring($data['content']);
        $this->assertSame([$size, $size, IMAGETYPE_PNG], [$info[0], $info[1], $info[2]]);
        $this->assertSame(IMAGETYPE_PNG, $data['metadata']['imagetype']);
    }

    public function paramsProvider()
    {
        return [
            'requested size' => [['md5' => md5('a'), 'size' => '48'], 48],
            'too large'      => [['md5' => md5('a'), 'size' => '100000'], 80],
            'zero'           => [['md5' => md5('a'), 'size' => '0'], 80],
            'no size'        => [['md5' => md5('a')], 80],
            'no md5'         => [['size' => '32'], 32],
            'bad md5'        => [['md5' => '../x', 'size' => '32'], 32],
            'array md5'      => [['md5' => ['x'], 'size' => '32'], 32],
        ];
    }
}
