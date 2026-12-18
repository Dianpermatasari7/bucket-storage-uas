<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoredFile extends Model
{
    protected $fillable = [
        'bucket_id',
        'folder_id',
        'original_name',
        'stored_path',
        'extension',
        'size',
    ];

    public function bucket()
    {
        return $this->belongsTo(Bucket::class);
    }

    public function folder()
    {
        return $this->belongsTo(Folder::class);
    }

    public function getFormattedSizeAttribute(): string
    {
        $bytes = $this->size;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' B';
    }
    public function getFileUrlAttribute(): string
    {
        $supabaseUrl = rtrim((string) config('services.supabase.url'), '/');
        $supabaseKey = config('services.supabase.key');

        if (!empty($supabaseUrl) && !empty($supabaseKey)) {
            $supabaseBucket = config('services.supabase.bucket');
            return "{$supabaseUrl}/storage/v1/object/public/{$supabaseBucket}/{$this->stored_path}";
        }

        return '/storage/' . ltrim($this->stored_path, '/');
    }
}