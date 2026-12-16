<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Folder extends Model
{
    protected $fillable = ['bucket_id', 'parent_id', 'name'];

    public function bucket()
    {
        return $this->belongsTo(Bucket::class);
    }

    public function parent()
    {
        return $this->belongsTo(Folder::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Folder::class, 'parent_id');
    }

    public function files()
    {
        return $this->hasMany(StoredFile::class);
    }

    public function storageDirectory(): string
    {
        $segments = [$this->name];
        $current = $this->parent;
        while ($current) {
            array_unshift($segments, $current->name);
            $current = $current->parent;
        }
        return 'buckets/' . $this->bucket->name . '/' . implode('/', $segments);
    }

    public function breadcrumbs(): array
    {
        $trail = [];
        $current = $this;
        while ($current) {
            array_unshift($trail, $current);
            $current = $current->parent;
        }
        return $trail;
    }
}