<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_profiles', function (Blueprint $table) {
            $table->string('tagline')->nullable();
            $table->unsignedInteger('achievement_count')->nullable();
            $table->string('instagram_url')->nullable();
            $table->string('facebook_url')->nullable();
            $table->string('youtube_url')->nullable();
            $table->string('ppdb_url')->nullable();
            $table->string('elearning_url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('school_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'tagline',
                'achievement_count',
                'instagram_url',
                'facebook_url',
                'youtube_url',
                'ppdb_url',
                'elearning_url',
            ]);
        });
    }
};
