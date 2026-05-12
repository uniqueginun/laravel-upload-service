<?php

namespace Database\Seeders;

use App\Models\AttachmentModule;
use Illuminate\Database\Seeder;

class AttachmentModuleSeeder extends Seeder
{
    public function run(): void
    {
        AttachmentModule::query()->updateOrCreate(
            [
                'app_code' => 'vue_client',
                'module_code' => 'tickets',
                'attach_type' => 'ticket_request',
            ],
            [
                'storage_root_code' => 'disk_01',
                'display_name' => 'Ticket Request Attachments',
                'is_active' => true,
                'max_file_size_bytes' => 10 * 1024 * 1024,
                'allowed_mime_types' => [
                    'application/pdf',
                    'image/png',
                    'image/jpeg',
                ],
                'allowed_extensions' => [
                    'pdf',
                    'png',
                    'jpg',
                    'jpeg',
                ],
            ]
        );

        AttachmentModule::query()->updateOrCreate(
            [
                'app_code' => 'vue_client',
                'module_code' => 'vacations',
                'attach_type' => 'vacation_request',
            ],
            [
                'storage_root_code' => 'disk_02',
                'display_name' => 'Vacation Request Attachments',
                'is_active' => true,
                'max_file_size_bytes' => 5 * 1024 * 1024,
                'allowed_mime_types' => [
                    'application/pdf',
                    'image/png',
                    'image/jpeg',
                ],
                'allowed_extensions' => [
                    'pdf',
                    'png',
                    'jpg',
                    'jpeg',
                ],
            ]
        );
    }
}