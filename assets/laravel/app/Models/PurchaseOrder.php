<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    protected $fillable = ['department_id', 'title', 'amount', 'status'];

    protected $casts = ['amount' => 'decimal:2'];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }
}
