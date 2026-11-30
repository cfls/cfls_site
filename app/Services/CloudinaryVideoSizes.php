<?php

namespace App\Services;

use Cloudinary\Api\Admin\AdminApi;
use Cloudinary\Configuration\Configuration;

class CloudinaryVideoSizes
{
    /**
     * Width and height of every video in the Cloudinary account, keyed by
     * public id (decoded, as Cloudinary stores it). One Admin API call per
     * 500 videos.
     *
     * @return array<string, array{0: int, 1: int}>
     */
    public function all(): array
    {
        $api = new AdminApi(Configuration::instance([
            'cloud' => [
                'cloud_name' => config('services.cloudinary.cloud_name'),
                'api_key' => config('services.cloudinary.api_key'),
                'api_secret' => config('services.cloudinary.api_secret'),
            ],
        ]));

        $sizes = [];
        $cursor = null;

        do {
            $page = $api->assets(array_filter([
                'resource_type' => 'video',
                'max_results' => 500,
                'next_cursor' => $cursor,
            ]));

            foreach ($page['resources'] as $asset) {
                $sizes[$asset['public_id']] = [(int) $asset['width'], (int) $asset['height']];
            }

            $cursor = $page['next_cursor'] ?? null;
        } while ($cursor);

        return $sizes;
    }
}
