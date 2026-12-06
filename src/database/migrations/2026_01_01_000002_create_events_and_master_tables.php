<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name_id');
            $table->string('name_en');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('speakers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('photo_url')->nullable();
            $table->string('institution');
            $table->string('position');
            $table->text('short_bio')->nullable();
            $table->timestamps();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('theme')->nullable();
            $table->longText('description');
            $table->enum('event_type', ['seminar', 'workshop', 'webinar', 'conference'])->default('seminar');
            $table->dateTime('start_date');
            $table->dateTime('end_date');
            $table->string('location');
            $table->boolean('is_online')->default(false);
            $table->string('meeting_url')->nullable();
            $table->decimal('registration_fee', 12, 2)->default(0);
            $table->unsignedInteger('quota')->default(100);
            $table->string('banner_url')->nullable();
            $table->enum('status', ['draft', 'published', 'ongoing', 'completed', 'cancelled'])->default('published');
            $table->timestamps();
        });

        Schema::create('event_committees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->string('name');
            $table->enum('committee_role', ['chair', 'moderator', 'committee'])->default('committee');
            $table->string('institution')->nullable();
            $table->timestamps();
        });

        Schema::create('event_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->foreignId('speaker_id')->nullable()->constrained('speakers')->nullOnDelete();
            $table->string('session_title');
            $table->text('description')->nullable();
            $table->dateTime('start_time');
            $table->dateTime('end_time');
            $table->string('moderator_name')->nullable();
            $table->string('room_or_link')->nullable();
            $table->unsignedInteger('sort_order')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_schedules');
        Schema::dropIfExists('event_committees');
        Schema::dropIfExists('events');
        Schema::dropIfExists('speakers');
        Schema::dropIfExists('categories');
    }
};
