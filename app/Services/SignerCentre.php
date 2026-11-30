<?php

namespace App\Services;

class SignerCentre
{
    /** Pixels further than this (RGB distance) from the backdrop count as the signer. */
    private const DISTANCE = 90;

    /** Below this share of signer pixels the frame is treated as empty. */
    private const MIN_SHARE = 0.02;

    /**
     * Horizontal offset of the signer from the frame centre, as a fraction of
     * the frame width (negative: left, positive: right), or null when the
     * frame can't be read or holds no one. The backdrop colour is sampled from
     * the outer columns; only the upper 60 % is measured, where head and
     * torso are, so hands reaching to one side don't drag the centre.
     */
    public function offset(string $jpeg): ?float
    {
        $image = @imagecreatefromstring($jpeg);

        if ($image === false) {
            return null;
        }

        $width = imagesx($image);
        $height = (int) (imagesy($image) * 0.6);
        $backdrop = $this->backdrop($image, $width, $height);

        $sum = 0;
        $count = 0;
        $total = 0;

        for ($y = 0; $y < $height; $y += 2) {
            for ($x = 0; $x < $width; $x += 2) {
                $total++;

                if ($this->distance(imagecolorat($image, $x, $y), $backdrop) > self::DISTANCE) {
                    $sum += $x;
                    $count++;
                }
            }
        }

        if ($total === 0 || $count / $total < self::MIN_SHARE) {
            return null;
        }

        return ($sum / $count) / $width - 0.5;
    }

    /**
     * Average colour of the left and right 5 % of the frame.
     *
     * @return array{0: float, 1: float, 2: float}
     */
    private function backdrop(\GdImage $image, int $width, int $height): array
    {
        $band = max(1, (int) ($width * 0.05));
        $rgb = [0, 0, 0];
        $count = 0;

        for ($y = 0; $y < $height; $y += 2) {
            foreach ([...range(0, $band - 1), ...range($width - $band, $width - 1)] as $x) {
                $color = imagecolorat($image, $x, $y);
                $rgb[0] += ($color >> 16) & 255;
                $rgb[1] += ($color >> 8) & 255;
                $rgb[2] += $color & 255;
                $count++;
            }
        }

        return array_map(fn (int $channel): float => $channel / max(1, $count), $rgb);
    }

    /**
     * @param  array{0: float, 1: float, 2: float}  $backdrop
     */
    private function distance(int $color, array $backdrop): float
    {
        return sqrt(
            ((($color >> 16) & 255) - $backdrop[0]) ** 2
            + ((($color >> 8) & 255) - $backdrop[1]) ** 2
            + (($color & 255) - $backdrop[2]) ** 2
        );
    }
}
