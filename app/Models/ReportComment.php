<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportComment extends Model
{
    protected $fillable = ['user_id', 'report_id', 'body'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}