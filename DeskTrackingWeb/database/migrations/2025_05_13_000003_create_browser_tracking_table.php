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
        Schema::create('browser_tracking', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->nullable()->index();
            $table->string('url');
            $table->string('domain');
            $table->string('page_title')->nullable();
            $table->string('browser_name')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamp('visited_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->integer('duration_seconds')->default(0);
            $table->date('tracking_date')->nullable();
            $table->timestamps();
            
            $table->index(['agent_id', 'tracking_date']);
            $table->index(['domain', 'tracking_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('browser_tracking');
    }
};
