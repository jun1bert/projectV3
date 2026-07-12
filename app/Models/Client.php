<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Client extends Model
{
    protected $fillable = [
        'user_id',
        'full_name',
        'contact_number',
        'email',
        'photo_path',
    ];

    protected $appends = ['photo_url'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function servicePackages()
    {
        return $this->hasMany(ServicePackage::class);
    }

    public function memberships()
    {
        return $this->hasMany(ClientMembership::class);
    }

    public function activeMembership()
    {
        return $this->hasOne(ClientMembership::class)
            ->where('status', 'active')
            ->whereDate('starts_at', '<=', today())
            ->whereDate('expires_at', '>=', today())
            ->latestOfMany();
    }

    public function latestMembership()
    {
        return $this->hasOne(ClientMembership::class)->latestOfMany();
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? asset(Storage::url($this->photo_path)) : null;
    }
}
