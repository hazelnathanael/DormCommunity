<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportUpvote extends Model
{
    protected $fillable = ['user_id', 'report_id'];
}