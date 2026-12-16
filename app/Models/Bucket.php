<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bucket extends Model
{
    protected $fillable = ['name'];

    public function folders()
    {
        return $this->hasMany(Folder::class);
    }

    public function rootFolders()
    {
        return $this->hasMany(Folder::class)->whereNull('parent_id');
    }

    public function files()
    {
        return $this->hasMany(StoredFile::class);
    }
}