<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Article extends Model
{
    protected $fillable = [
        'public_id', 'stage', 'slug', 'title', 'excerpt', 'body',
        'cover_url', 'author_name', 'is_published', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'stage' => 'integer',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Article $article): void {
            $article->public_id ??= (string) Str::uuid();
        });
    }
}
