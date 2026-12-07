<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoungeMessage extends Model
{
    protected $fillable = ['user_id', 'body'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
