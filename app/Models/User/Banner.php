<?php

namespace App\Models\User;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    use HasFactory;

    protected $table = "user_banners";

    protected $fillable = [
        'user_id',
        'language_id',
        'banner_img',
        'banner_url',
        'title',
        'title_color',
        'subtitle',
        'subtitle_color',
        'text',
        'button_text',
        'btn_bg_color',
        'btn_font_color',
        'position',
        'serial_number'
    ];

    public function brandLang()
    {
        return $this->belongsTo(Language::class);
    }
}
