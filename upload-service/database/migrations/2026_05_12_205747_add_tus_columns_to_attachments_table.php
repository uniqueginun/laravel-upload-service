<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attachments', function (Blueprint $table) {
            $table->string('upload_driver', 30)
                ->default('multipart')
                ->after('status');

            $table->string('tus_upload_key', 190)
                ->nullable()
                ->index()
                ->after('upload_driver');

            $table->uuid('client_upload_id')
                ->nullable()
                ->index()
                ->after('tus_upload_key');
        });
    }

    public function down(): void
    {
        Schema::table('attachments', function (Blueprint $table) {
            $table->dropColumn([
                'upload_driver',
                'tus_upload_key',
                'client_upload_id',
            ]);
        });
    }
};