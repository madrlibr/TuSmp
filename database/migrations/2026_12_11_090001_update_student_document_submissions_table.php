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
        Schema::table('student_document_submissions', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();

            $table->foreignId('student_id')
                ->nullable()
                ->after('student_document_id')
                ->constrained('students')
                ->cascadeOnDelete();
            $table->string('original_name', 255)->nullable()->after('file_path');
            $table->string('mime_type', 100)->nullable()->after('original_name');

            $table->unique(['student_document_id', 'student_id'], 'student_doc_student_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_document_submissions', function (Blueprint $table) {
            $table->dropUnique('student_doc_student_unique');
            $table->dropForeign(['student_id']);
            $table->dropColumn(['student_id', 'original_name', 'mime_type']);

            $table->dropForeign(['user_id']);
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
