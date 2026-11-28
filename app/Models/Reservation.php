<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    public const STATUSES = [
        'pending' => 'Aguardando confirmação',
        'confirmed' => 'Confirmada',
        'cancelled' => 'Cancelada',
    ];

    public const PAYMENT_STATUSES = [
        'unpaid' => 'Pendente',
        'paid' => 'Pago',
    ];

    protected $fillable = [
        'user_id',
        'guest_name',
        'guest_email',
        'guest_phone',
        'court_id',
        'start_at',
        'end_at',
        'players_count',
        'notes',
        'status',
        'payment_status',
        'total_price',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'total_price' => 'decimal:2',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function court()
    {
        return $this->belongsTo(Court::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
