<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('daily_usage_tracking', function (Blueprint $table) {
            $table->id();
            $table->date('tracking_date')->unique();
            $table->integer('agent_id')->nullable();
            $table->decimal('total_usage_seconds', 15, 2)->default(0);
            $table->json('application_usage')->nullable();
            $table->json('browser_usage')->nullable();
            $table->json('domain_stats')->nullable();
            $table->integer('files_opened')->default(0);
            $table->integer('files_created')->default(0);
            $table->integer('files_modified')->default(0);
            $table->integer('files_deleted')->default(0);
            $table->integer('files_downloaded')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_usage_tracking');
    }
};
