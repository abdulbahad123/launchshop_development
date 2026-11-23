<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBadgeAndDescriptionToUserCouponsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('user_coupons')) {
            Schema::table('user_coupons', function (Blueprint $table) {
                if (!Schema::hasColumn('user_coupons', 'badge')) {
                    $table->string('badge')->nullable()->after('name');
                }
                if (!Schema::hasColumn('user_coupons', 'description')) {
                    $table->text('description')->nullable()->after('value');
                }
                if (!Schema::hasColumn('user_coupons', 'first_order_only')) {
                    $table->tinyInteger('first_order_only')->default(0)->after('description');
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
        if (Schema::hasTable('user_coupons')) {
            Schema::table('user_coupons', function (Blueprint $table) {
                if (Schema::hasColumn('user_coupons', 'badge')) {
                    $table->dropColumn('badge');
                }
                if (Schema::hasColumn('user_coupons', 'description')) {
                    $table->dropColumn('description');
                }
                if (Schema::hasColumn('user_coupons', 'first_order_only')) {
                    $table->dropColumn('first_order_only');
                }
            });
        }
    }
}

