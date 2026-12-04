<?php

namespace Tests\Unit;

use App\Http\Controllers\User\ItemController;
use PHPUnit\Framework\TestCase;

class ItemSliderValidationTest extends TestCase
{
    public function test_accepts_webp_and_case_insensitive_image_extensions(): void
    {
        $error = ItemController::validateSliderImageFilenames([
            '6935a1234abcd.webp',
            'photo-upper.PNG',
            'photo-upper.JPG',
            'image.jpeg',
            'icon.svg',
            'anim.gif',
        ]);

        $this->assertNull($error);
    }

    public function test_rejects_disallowed_or_missing_extensions(): void
    {
        $this->assertNotNull(ItemController::validateSliderImageFilenames(['shell.php']));
        $this->assertNotNull(ItemController::validateSliderImageFilenames(['6935a1234abcd.webp', 'shell.phtml']));
        $this->assertNotNull(ItemController::validateSliderImageFilenames(['noextension']));
    }
}

