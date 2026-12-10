<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lets the admin switch a category or sub-category off: a disabled one (and every product
 * filed under it) is hidden from the storefront, but nothing is deleted.
 */
class AddIsActiveToCategoriesAndSubCategories extends Migration
{
    public function up()
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('name');
        });

        Schema::table('sub_categories', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('name');
        });
    }

    public function down()
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });

        Schema::table('sub_categories', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
}
