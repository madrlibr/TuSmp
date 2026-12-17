<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_profiles', function (Blueprint $table) {
            $table->string('address')->nullable()->after('welcome_message');
            $table->string('phone')->nullable()->after('address');
            $table->string('email')->nullable()->after('phone');
            $table->string('whatsapp')->nullable()->after('email');
            $table->string('operational_hours')->nullable()->after('whatsapp');
            $table->text('map_embed_url')->nullable()->after('operational_hours');
            $table->string('map_url')->nullable()->after('map_embed_url');
        });
    }

    public function down(): void
    {
        Schema::table('school_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'address',
                'phone',
                'email',
                'whatsapp',
                'operational_hours',
                'map_embed_url',
                'map_url',
            ]);
        });
    }
};
