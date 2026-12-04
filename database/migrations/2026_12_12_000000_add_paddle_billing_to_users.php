<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('paddle_customer_id')->nullable()->index();
            $table->string('paddle_subscription_id')->nullable();
            // When a cancelled subscription stops (Pro stays until then, and nothing more is charged).
            $table->timestamp('pro_cancels_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['paddle_customer_id', 'paddle_subscription_id', 'pro_cancels_at']));
    }
};
