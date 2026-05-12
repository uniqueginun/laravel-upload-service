<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attachment extends Model
{
    protected $fillable = [
        'uuid',
        'app_code',
        'attachment_module_id',
        'storage_root_code',
        'module_code',
        'attach_type',
        'attach_id',
        'original_filename',
        'stored_filename',
        'extension',
        'mime_type',
        'size_bytes',
        'relative_path',
        'checksum_sha256',
        'status',
        'metadata',
        'uploaded_at',
        'deleted_at',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'metadata' => 'array',
            'uploaded_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function attachmentModule(): BelongsTo
    {
        return $this->belongsTo(AttachmentModule::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && $this->deleted_at === null;
    }
}