<?php

namespace App\Models\Sales;

use Illuminate\Database\Eloquent\Model;

class JobOrder extends Model
{
    protected $table = 'sales.job_orders';
    protected $guarded = ['*'];
}
