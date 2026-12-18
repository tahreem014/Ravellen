<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPaymentScreenshotToOrdersTable extends Migration
{
    public function up()
    {
        // Path (under public/) of the Easypaisa payment screenshot the customer attached at checkout
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_screenshot')->nullable()->after('payment_reference');
        });
    }

    public function down()
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('payment_screenshot');
        });
    }
}
