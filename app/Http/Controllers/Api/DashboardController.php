<?php
// app/Http/Controllers/Api/DashboardController.php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\BillingPeriod;
use App\Models\Schedule;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Get current period
        $currentPeriod = BillingPeriod::where('month', date('n'))
                                    ->where('year', date('Y'))
                                    ->first();

        $currentBill = null;
        if ($currentPeriod) {
            $currentBill = Payment::where('user_id', $user->id)
                                 ->where('billing_period_id', $currentPeriod->id)
                                 ->first();
        }

        // Get payment history
        $paymentHistory = Payment::where('user_id', $user->id)
                                ->with('billingPeriod')
                                ->orderBy('created_at', 'desc')
                                ->limit(5)
                                ->get();

        // Get schedules for user's area
        $schedules = Schedule::where('area', 'like', '%' . $user->rt_rw . '%')
                           ->where('is_active', true)
                           ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $user,
                'current_bill' => $currentBill,
                'current_period' => $currentPeriod,
                'payment_history' => $paymentHistory,
                'schedules' => $schedules,
            ]
        ]);
    }

    public function schedules()
    {
        $schedules = Schedule::where('is_active', true)->get();

        return response()->json([
            'success' => true,
            'data' => $schedules
        ]);
    }
}
