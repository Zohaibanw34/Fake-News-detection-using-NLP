<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('predictions', function (Blueprint $table) {
            $table->string('content_hash', 64)->nullable()->after('probabilities')->index();
            $table->unsignedInteger('word_count')->nullable()->after('content_hash');
            $table->decimal('inference_ms', 10, 3)->nullable()->after('word_count');
            $table->boolean('cached')->default(false)->after('inference_ms');
            $table->string('verdict_strength', 24)->nullable()->after('cached');
        });
    }

    public function down(): void
    {
        Schema::table('predictions', function (Blueprint $table) {
            $table->dropIndex(['content_hash']);
            $table->dropColumn([
                'content_hash',
                'word_count',
                'inference_ms',
                'cached',
                'verdict_strength',
            ]);
        });
    }
};
