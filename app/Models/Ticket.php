<?php

namespace App\Models;

use App\Enums\StatutTicket;
use App\Enums\TypeTicket;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    protected $fillable = [
        'fixture_id',
        'user_id',
        'numero_ticket',
        'prix',
        'type',
        'statut',
        'qr_code',
    ];

    protected $casts = [
        'type' => TypeTicket::class,
        'statut' => StatutTicket::class,
    ];

    public function fixture()
    {
        return $this->belongsTo(Fixture::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
