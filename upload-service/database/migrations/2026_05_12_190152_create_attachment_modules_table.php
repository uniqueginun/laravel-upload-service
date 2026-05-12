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
        Schema::create('attachment_modules', function (Blueprint $table) {
            $table->id();

            $table->string('app_code', 100);
            // example_app, hr, helpdesk

            $table->string('module_code', 100);
            // vacations, tickets, documents

            $table->string('attach_type', 100);
            // vacation_request, ticket_request, ticket_reply

            $table->string('storage_root_code', 100);
            // disk_01, disk_02

            $table->string('display_name')->nullable();

            $table->boolean('is_active')->default(true);

            $table->unsignedBigInteger('max_file_size_bytes')->nullable();

            $table->json('allowed_mime_types')->nullable();

            $table->json('allowed_extensions')->nullable();

            $table->json('path_template')->nullable();

            $table->timestamps();

            $table->unique([
                'app_code',
                'module_code',
                'attach_type',
            ], 'attachment_modules_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attachment_modules');
    }
};
