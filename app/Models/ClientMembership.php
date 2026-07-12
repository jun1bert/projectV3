<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientMembership extends Model
{
    protected $fillable = [
        'client_id',
        'membership_plan_id',
        'starts_at',
        'expires_at',
        'status',
        'price_paid',
        'payment_method',
        'paid_at',
        'received_by',
        'notes',
    ];

    protected $casts = [
        'starts_at' => 'date',
        'expires_at' => 'date',
        'price_paid' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function plan()
    {
        return $this->belongsTo(MembershipPlan::class, 'membership_plan_id');
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active')
            ->whereDate('starts_at', '<=', today())
            ->whereDate('expires_at', '>=', today());
    }
}
