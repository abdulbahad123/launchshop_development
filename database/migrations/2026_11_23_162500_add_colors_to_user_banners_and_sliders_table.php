<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddColorsToUserBannersAndSlidersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('user_banners')) {
            Schema::table('user_banners', function (Blueprint $table) {
                if (!Schema::hasColumn('user_banners', 'title_color')) {
                    $table->string('title_color', 50)->nullable()->after('title');
                }
                if (!Schema::hasColumn('user_banners', 'subtitle_color')) {
                    $table->string('subtitle_color', 50)->nullable()->after('subtitle');
                }
                if (!Schema::hasColumn('user_banners', 'btn_bg_color')) {
                    $table->string('btn_bg_color', 50)->nullable()->after('button_text');
                }
                if (!Schema::hasColumn('user_banners', 'btn_font_color')) {
                    $table->string('btn_font_color', 50)->nullable()->after('btn_bg_color');
                }
            });
        }

        if (Schema::hasTable('user_hero_sliders')) {
            Schema::table('user_hero_sliders', function (Blueprint $table) {
                if (!Schema::hasColumn('user_hero_sliders', 'title_color')) {
                    $table->string('title_color', 50)->nullable()->after('title');
                }
                if (!Schema::hasColumn('user_hero_sliders', 'subtitle_color')) {
                    $table->string('subtitle_color', 50)->nullable()->after('subtitle');
                }
                if (!Schema::hasColumn('user_hero_sliders', 'text_color')) {
                    $table->string('text_color', 50)->nullable()->after('text');
                }
                if (!Schema::hasColumn('user_hero_sliders', 'btn_bg_color')) {
                    $table->string('btn_bg_color', 50)->nullable()->after('btn_name');
                }
                if (!Schema::hasColumn('user_hero_sliders', 'btn_font_color')) {
                    $table->string('btn_font_color', 50)->nullable()->after('btn_bg_color');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('user_banners')) {
            Schema::table('user_banners', function (Blueprint $table) {
                if (Schema::hasColumn('user_banners', 'title_color')) $table->dropColumn('title_color');
                if (Schema::hasColumn('user_banners', 'subtitle_color')) $table->dropColumn('subtitle_color');
                if (Schema::hasColumn('user_banners', 'btn_bg_color')) $table->dropColumn('btn_bg_color');
                if (Schema::hasColumn('user_banners', 'btn_font_color')) $table->dropColumn('btn_font_color');
            });
        }

        if (Schema::hasTable('user_hero_sliders')) {
            Schema::table('user_hero_sliders', function (Blueprint $table) {
                if (Schema::hasColumn('user_hero_sliders', 'title_color')) $table->dropColumn('title_color');
                if (Schema::hasColumn('user_hero_sliders', 'subtitle_color')) $table->dropColumn('subtitle_color');
                if (Schema::hasColumn('user_hero_sliders', 'text_color')) $table->dropColumn('text_color');
                if (Schema::hasColumn('user_hero_sliders', 'btn_bg_color')) $table->dropColumn('btn_bg_color');
                if (Schema::hasColumn('user_hero_sliders', 'btn_font_color')) $table->dropColumn('btn_font_color');
            });
        }
    }
}

