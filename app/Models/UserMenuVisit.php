<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserMenuVisit extends Model
{
    protected $table = 'user_menu_visits';

    protected $fillable = [
        'user_id',
        'menu_key',
        'visit_count',
        'last_visited_at',
    ];

    protected $casts = [
        'visit_count' => 'integer',
        'last_visited_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
