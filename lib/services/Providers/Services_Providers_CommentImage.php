<?php

class Services_Providers_CommentImage
{
    private $_serviceHttp;
    private $_svc_ImageUtil;

    /*
     * constructor
     */
    public function __construct(Services_Providers_Http $serviceHttp)
    {
        $this->_serviceHttp = $serviceHttp;
        $this->_svc_ImageUtil = new Services_Image_Util();
    }

    // ctor

    /*
     * Returns an the data of an gravatar comments url
     */
    public function fetchGravatarImage($imageParams)
    {
        SpotTiming::start(__CLASS__.'::'.__FUNCTION__);

        $imgDefaults = ['md5' => false,
            'size'            => 80,
            'default'         => 'identicon',
            'rating'          => 'g', ];
        $imgSettings = array_merge($imgDefaults, $imageParams);

        if ($imgSettings['size'] < 1 || $imgSettings['size'] > 512) {
            $imgSettings['size'] = $imgDefaults['size'];
        } // if

        if (!in_array($imgSettings['default'], ['identicon', 'mm', 'monsterid', 'retro', 'wavatar'])) {
            $imgSettings['default'] = $imgDefaults['default'];
        } // if

        if (!in_array($imgSettings['rating'], ['g', 'pg', 'r', 'x'])) {
            $imgSettings['rating'] = $imgDefaults['rating'];
        } // if

        $data = $this->getAvatarImage($imgSettings['md5'], $imgSettings['size'], $imgSettings['default'], $imgSettings['rating']);

        SpotTiming::stop(__CLASS__.'::'.__FUNCTION__, []);

        return $data;
    }

    // fetchGravatarImage

    /*
     * Returns an Spotweb commenters' avatar image
     */
    private function getAvatarImage($md5, $size, $default, $rating)
    {
        SpotTiming::start(__CLASS__.'::'.__FUNCTION__);
        //$url = 'https://www.gravatar.com/avatar/'.$md5.'?s='.$size.'&d='.$default.'&r='.$rating.'&t='.time();
        $url = 'https://www.gravatar.com/avatar/'.$md5.'?s='.$size.'&d='.$default.'&r='.$rating;
        SpotDebug::msg(SpotDebug::DEBUG, __CLASS__.'-> GetAvatarImage, url='.$url);

        list($return_code, $data) = $this->_serviceHttp->performCachedGet($url, true, 3600); //60 * 60

        $dimensions = ($data === false) ? false : $this->_svc_ImageUtil->getImageDimensions($data);

        // Gravatar failed or sent no image: a placeholder; nothing is cached, so the next load tries again
        if ($dimensions === false) {
            SpotTiming::stop(__CLASS__.'::'.__FUNCTION__, [$md5, $size, $default, $rating]);

            return $this->createPlaceholderAvatar($size);
        } // if

        $data = ['content' => $data];
        $data['metadata'] = $dimensions;
        $data['ttl'] = (24 * 7 * 60 * 60);
        SpotTiming::stop(__CLASS__.'::'.__FUNCTION__, [$md5, $size, $default, $rating]);

        return $data;
    }

    // getAvatarImage

    /*
     * A neutral grey silhouette in the requested size
     */
    private function createPlaceholderAvatar($size)
    {
        $size = (int) $size;
        $img = imagecreatetruecolor($size, $size);
        imagefill($img, 0, 0, imagecolorallocate($img, 0xE5, 0xE7, 0xEB));
        $fg = imagecolorallocate($img, 0x9C, 0xA3, 0xAF);
        imagefilledellipse($img, (int) ($size / 2), (int) ($size * 0.38), (int) ($size * 0.38), (int) ($size * 0.38), $fg);
        imagefilledellipse($img, (int) ($size / 2), (int) ($size * 1.02), (int) ($size * 0.8), (int) ($size * 0.66), $fg);

        ob_start();
        imagepng($img);
        $png = ob_get_clean();

        return ['content' => $png,
            'metadata'    => ['width' => $size, 'height' => $size, 'isbmp' => false, 'imagetype' => IMAGETYPE_PNG],
            'ttl'         => (24 * 7 * 60 * 60), ]; // a ttl makes getimage send no-cache headers
    }

    // createPlaceholderAvatar
} // Services_Providers_SpotImage
