<?php

namespace App\Http\Helpers;

use App\Models\User\UserItem;
use App\Models\User\UserItemImage;
use Illuminate\Support\Facades\Log;

class ItemImageSqlHelper
{
    /**
     * Resolve slider images for a given item, falling back to database records or thumbnail.
     *
     * @param mixed $item
     * @return array
     */
    public static function resolveSliderImagesForItem($item): array
    {
        if (empty($item)) {
            return [];
        }

        $itemId = is_object($item) ? ($item->id ?? null) : $item;
        if (empty($itemId)) {
            return [];
        }

        try {
            // Check database table user_item_images
            $dbImages = UserItemImage::where('item_id', $itemId)
                ->whereNotNull('image')
                ->where('image', '!=', '')
                ->where('image', '!=', 'noimage.jpg')
                ->pluck('image')
                ->toArray();

            if (!empty($dbImages) && count($dbImages) > 1) {
                return $dbImages;
            }

            // Check if master map file exists
            $masterMapFile = base_path('scratch/item_slider_map.php');
            if (file_exists($masterMapFile)) {
                $masterMap = require $masterMapFile;
                if (isset($masterMap[$itemId]) && is_array($masterMap[$itemId]) && count($masterMap[$itemId]) > 0) {
                    return $masterMap[$itemId];
                }
            }

            if (!empty($dbImages)) {
                return $dbImages;
            }

            // If item has a thumbnail, use that as single image
            if (is_object($item) && !empty($item->thumbnail) && $item->thumbnail !== 'noimage.jpg') {
                return [$item->thumbnail];
            }
        } catch (\Throwable $e) {
            Log::warning('ItemImageSqlHelper::resolveSliderImagesForItem error: ' . $e->getMessage());
        }

        return [];
    }

    /**
     * Get slider images from SQL / database for a source item ID.
     *
     * @param int $sourceItemId
     * @return array
     */
    public static function getSliderImagesFromSql($sourceItemId): array
    {
        try {
            return UserItemImage::where('item_id', $sourceItemId)
                ->whereNotNull('image')
                ->where('image', '!=', '')
                ->where('image', '!=', 'noimage.jpg')
                ->pluck('image')
                ->toArray();
        } catch (\Throwable $e) {
            Log::warning('ItemImageSqlHelper::getSliderImagesFromSql error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Ensure all items for a user have at least one image in user_item_images.
     *
     * @param int $userId
     * @return void
     */
    public static function ensureItemImagesForUser($userId): void
    {
        try {
            $items = UserItem::where('user_id', $userId)->get();
            foreach ($items as $item) {
                $hasImages = UserItemImage::where('item_id', $item->id)->exists();
                if (!$hasImages && !empty($item->thumbnail)) {
                    UserItemImage::create([
                        'item_id' => $item->id,
                        'image'   => $item->thumbnail,
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('ItemImageSqlHelper::ensureItemImagesForUser error: ' . $e->getMessage());
        }
    }
}

