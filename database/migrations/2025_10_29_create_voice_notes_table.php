<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('voice_notes')) {
            Schema::create('voice_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->morphs('noteable'); // Can be attached to prescriptions, surgeries, lab tests, admissions
            $table->string('file_path'); // Path to mp3/wav file
            $table->string('file_type')->default('mp3'); // mp3, wav, etc
            $table->integer('duration')->nullable()->comment('Duration in seconds');
            $table->text('transcription')->nullable(); // Optional transcription
            $table->timestamps();
            $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('voice_notes');
    }
};

















