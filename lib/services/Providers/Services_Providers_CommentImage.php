<?php

class Services_Providers_CommentImage
{
    /*
     * Shapes in a cell of 8x8 units: the filled polygons (x, y, x, y...), then the holes in them.
     * The first ones look the same from every side; only those are used in the centre.
     */
    private const SHAPES = [
        [[[0, 0, 8, 0, 8, 8, 0, 8]]],
        [[[4, 0, 8, 4, 4, 8, 0, 4]]],
        [[[2, 2, 6, 2, 6, 6, 2, 6]]],
        [[[0, 0, 4, 1.5, 8, 0, 6.5, 4, 8, 8, 4, 6.5, 0, 8, 1.5, 4]]],
        [[[0, 0, 4, 1.5, 8, 0, 6.5, 4, 8, 8, 4, 6.5, 0, 8, 1.5, 4]], [[4, 2.5, 5.5, 4, 4, 5.5, 2.5, 4]]],
        [[[4, 0, 6.8, 1.2, 8, 4, 6.8, 6.8, 4, 8, 1.2, 6.8, 0, 4, 1.2, 1.2]], [[4, 2, 5.4, 2.6, 6, 4, 5.4, 5.4, 4, 6, 2.6, 5.4, 2, 4, 2.6, 2.6]]],
        [[[4, 2, 5.4, 2.6, 6, 4, 5.4, 5.4, 4, 6, 2.6, 5.4, 2, 4, 2.6, 2.6]]],
        // From here on they have a direction
        [[[0, 8, 4, 0, 8, 8]]],
        [[[0, 0, 8, 8, 0, 8]]],
        [[[0, 0, 4, 0, 4, 8, 0, 8]]],
        [[[4, 0, 8, 0, 8, 4, 4, 4]]],
        [[[0, 0, 4, 0, 4, 4, 0, 4], [4, 4, 8, 4, 8, 8, 4, 8]]],
        [[[4, 0, 8, 0, 8, 8, 0, 8, 0, 4]]],
        [[[0, 4, 8, 0, 8, 8, 0, 8]]],
        [[[0, 0, 8, 0, 4, 4, 8, 8, 0, 8]]],
        [[[4, 0, 8, 0, 8, 4], [0, 4, 4, 8, 0, 8]]],
        [[[0, 0, 4, 4, 0, 8], [8, 0, 8, 8, 4, 4]]],
        [[[0, 0, 4, 4, 0, 8], [4, 0, 8, 4, 4, 8]]],
        [[[0, 0, 4, 0, 4, 4], [4, 0, 8, 0, 8, 4], [0, 4, 4, 4, 4, 8], [4, 4, 8, 4, 8, 8]]],
        [[[0, 0, 4, 4, 0, 4], [4, 4, 8, 8, 4, 8]]],
        [[[0, 0, 4, 0, 2, 4], [4, 0, 8, 0, 6, 4]]],
        [[[0, 0, 4, 0, 2, 4], [4, 0, 8, 0, 6, 4], [0, 4, 4, 4, 2, 8], [4, 4, 8, 4, 6, 8]]],
        [[[0, 0, 4, 8, 0, 8], [4, 4, 6, 8, 4, 8]]],
        [[[0, 0, 4, 0, 6, 4, 8, 4, 8, 8, 4, 8, 2, 4, 0, 4]]],
        [[[0, 8, 3, 3, 8, 0, 5, 5]]],
        [[[4, 0, 6, 2, 6, 6, 4, 8, 2, 6, 2, 2]]],
        [[[0, 0, 8, 8, 0, 8], [4, 0, 8, 0, 8, 4, 4, 4]]],
        [[[0, 0, 4, 4, 8, 0, 4, 8]]],
        [[[0, 0, 8, 4, 8, 8, 4, 8]]],
        [[[0, 0, 8, 4, 4, 8]]],
        [[[4, 0, 8, 4, 4, 8]]],
        [[[2, 0, 5, 0, 8, 8, 5, 8]]],
        [[[0, 0, 8, 0, 0, 4], [0, 8, 8, 4, 8, 8]]],
        [[[1, 0, 7, 0, 5.5, 1.5, 2.5, 1.5], [1, 8, 2.5, 6.5, 5.5, 6.5, 7, 8]]],
        [[[0, 0, 8, 0, 8, 8, 0, 8]], [[2, 2.5, 3.5, 4, 2, 5.5, 0.5, 4], [6, 2.5, 7.5, 4, 6, 5.5, 4.5, 4]]],
    ];
    private const SYMMETRIC = 7;

    // Drawn larger and scaled down, for smooth edges
    private const OVERSAMPLE = 4;

    /*
     * Returns an identicon in the style of Gravatar, always the same for the same md5.
     * Browsers keep it, so raise image[v] in makeCommenterImageUrl() when the pattern changes.
     */
    public function createIdenticon($imageParams)
    {
        SpotTiming::start(__CLASS__.'::'.__FUNCTION__);

        $size = (int) ($imageParams['size'] ?? 80);
        if ($size < 1 || $size > 128) {
            $size = 80;
        } // if

        $md5 = $imageParams['md5'] ?? '';
        if (!is_string($md5) || !preg_match('~^[0-9a-f]{32}$~i', $md5)) {
            $md5 = md5(is_string($md5) ? $md5 : '');
        } // if
        $bytes = array_values(unpack('C*', hex2bin($md5)));

        // The top left quarter: a corner, two edges and a part of the centre
        $half = intdiv($size * self::OVERSAMPLE, 2);
        $quarter = imagecreatetruecolor($half, $half);
        $color = $this->allocateColor($quarter, $bytes[0], $bytes[1], $bytes[2]);
        $white = imagecolorallocate($quarter, 255, 255, 255);

        $shapes = count(self::SHAPES);
        $this->drawCell($quarter, 0, 0, $bytes[3] % $shapes, $bytes[4] % 4, $bytes[5] % 2, $color, $white);
        $this->drawCell($quarter, 1, 0, $bytes[6] % $shapes, $bytes[7] % 4, $bytes[8] % 2, $color, $white);
        $this->drawCell($quarter, 0, 1, $bytes[6] % $shapes, $bytes[7] % 4, $bytes[8] % 2, $color, $white);
        $this->drawCell($quarter, 1, 1, $bytes[9] % self::SYMMETRIC, 0, $bytes[10] % 2, $color, $white);

        imagesetclip($quarter, 0, 0, imagesx($quarter) - 1, imagesy($quarter) - 1); // copying respects it too

        // The bottom left is that quarter turned, the right half is the left half mirrored
        $img = imagecreatetruecolor($half * 2, $half * 2);
        imagecopy($img, $quarter, 0, 0, 0, 0, $half, $half);
        imagecopy($img, imagerotate($quarter, 90, 0), 0, $half, 0, 0, $half, $half);
        imageflip($img, IMG_FLIP_HORIZONTAL);
        imagecopy($img, $quarter, 0, 0, 0, 0, $half, $half);
        imagecopy($img, imagerotate($quarter, 90, 0), 0, $half, 0, 0, $half, $half);

        $result = imagecreatetruecolor($size, $size);
        imagecopyresampled($result, $img, 0, 0, 0, 0, $size, $size, $half * 2, $half * 2);

        ob_start();
        imagepng($result);
        $png = ob_get_clean();

        SpotTiming::stop(__CLASS__.'::'.__FUNCTION__, [$md5, $size]);

        // No ttl: getimage then lets the browser keep the image
        return ['content' => $png,
            'metadata'    => ['width' => $size, 'height' => $size, 'isbmp' => false, 'imagetype' => IMAGETYPE_PNG], ];
    }

    // createIdenticon

    private function drawCell($img, $column, $row, $shape, $turns, $inverted, $color, $white)
    {
        $cell = imagesx($img) / 2;
        $left = (int) ($column * $cell);
        $top = (int) ($row * $cell);
        imagesetclip($img, $left, $top, (int) ($left + $cell - 1), (int) ($top + $cell - 1));

        if ($inverted) {
            list($color, $white) = [$white, $color];
        } // if
        imagefilledrectangle($img, $left, $top, (int) ($left + $cell), (int) ($top + $cell), $white);

        foreach (self::SHAPES[$shape] as $isHole => $polygons) {
            foreach ($polygons as $polygon) {
                $points = [];
                foreach (array_chunk($polygon, 2) as list($x, $y)) {
                    for ($i = 0; $i < $turns; $i++) {
                        list($x, $y) = [8 - $y, $x];
                    } // for
                    $points[] = (int) round($left + $x * $cell / 8);
                    $points[] = (int) round($top + $y * $cell / 8);
                } // foreach
                imagefilledpolygon($img, $points, $isHole ? $white : $color);
            } // foreach
        } // foreach
    }

    // drawCell

    /*
     * Any color, but darker when it would hardly show on white
     */
    private function allocateColor($img, $red, $green, $blue)
    {
        $brightness = 0.3 * $red + 0.59 * $green + 0.11 * $blue;
        $factor = min(1, 190 / max(1, $brightness));

        return imagecolorallocate($img, (int) ($red * $factor), (int) ($green * $factor), (int) ($blue * $factor));
    }

    // allocateColor
} // Services_Providers_CommentImage
