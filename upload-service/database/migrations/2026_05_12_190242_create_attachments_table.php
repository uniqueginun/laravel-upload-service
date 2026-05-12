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
        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
        
            $table->uuid('uuid')->unique();
        
            $table->string('app_code', 100);
        
            $table->foreignId('attachment_module_id')
                ->constrained('attachment_modules');
        
            $table->string('storage_root_code', 100);
        
            $table->string('module_code', 100);
        
            $table->string('attach_type', 100);
        
            $table->string('attach_id', 100);
        
            $table->string('original_filename');
        
            $table->string('stored_filename');
        
            $table->string('extension', 20)->nullable();
        
            $table->string('mime_type', 150)->nullable();
        
            $table->unsignedBigInteger('size_bytes');
        
            $table->string('relative_path');
        
            $table->string('checksum_sha256', 64)->nullable();
        
            $table->string('status', 50)->default('active');
            // active, deleted, archived, failed
        
            $table->json('metadata')->nullable();
        
            $table->timestamp('uploaded_at')->nullable();
        
            $table->timestamp('deleted_at')->nullable();
        
            $table->timestamps();
        
            $table->index([
                'app_code',
                'module_code',
                'attach_type',
                'attach_id',
            ], 'attachments_lookup_index');
        
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attachments');
    }
};
