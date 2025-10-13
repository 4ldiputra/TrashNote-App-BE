<?php
// app/Models/BillingPeriod.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BillingPeriod extends Model
{
    use HasFactory;

    protected $fillable = [
        'month',
        'year',
        'amount',
        'due_date',
        'description',
    ];

    protected $casts = [
        'due_date' => 'date',
        'amount' => 'decimal:0',
    ];

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function getMonthNameAttribute()
    {
        $months = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember'
        ];
        return $months[$this->month];
    }

    public function getPeriodNameAttribute()
    {
        return $this->month_name . ' ' . $this->year;
    }

    // Tambahkan method ini ke app/Models/BillingPeriod.php

    //ini udah gadipake

    public function generatePaymentsForAllUsers()
    {
        $users = User::where('role', 'user')->get();

        foreach ($users as $user) {
            Payment::firstOrCreate([
                'user_id' => $user->id,
                'billing_period_id' => $this->id,
            ], [
                'amount' => $this->amount,
                'status' => 'pending',
            ]);
        }

        return $this;
    }
}
