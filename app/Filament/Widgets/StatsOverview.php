<?php
// app/Filament/Widgets/StatsOverview.php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Models\Payment;
use App\Models\BillingPeriod;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $currentPeriod = BillingPeriod::where('month', date('n'))
                                    ->where('year', date('Y'))
                                    ->first();

        $totalWarga = User::where('role', 'user')->count();
        $totalPaymentsThisMonth = 0;
        $totalIncomeThisMonth = 0;
        $pendingVerification = 0;

        if ($currentPeriod) {
            $totalPaymentsThisMonth = Payment::where('billing_period_id', $currentPeriod->id)
                                            ->where('status', 'verified')
                                            ->count();

            $totalIncomeThisMonth = Payment::where('billing_period_id', $currentPeriod->id)
                                          ->where('status', 'verified')
                                          ->sum('amount');

            $pendingVerification = Payment::where('billing_period_id', $currentPeriod->id)
                                         ->where('status', 'pending')
                                         ->count();
        }

        return [
            Stat::make('Total Warga', $totalWarga)
                ->description('Warga terdaftar')
                ->descriptionIcon('heroicon-m-users')
                ->color('success'),

            Stat::make('Pembayaran Bulan Ini', $totalPaymentsThisMonth . '/' . $totalWarga)
                ->description('Sudah membayar')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('primary'),

            Stat::make('Pendapatan Bulan Ini', 'Rp ' . number_format($totalIncomeThisMonth, 0, ',', '.'))
                ->description('Total terkumpul')
                ->descriptionIcon('heroicon-m-currency-dollar')
                ->color('success'),

            Stat::make('Menunggu Verifikasi', $pendingVerification)
                ->description('Pembayaran pending')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),
        ];
    }
}
