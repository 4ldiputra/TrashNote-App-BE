<?php
// app/Http/Controllers/Api/PaymentController.php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\BillingPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $payments = Payment::where('user_id', $request->user()->id)
                          ->with('billingPeriod')
                          ->orderBy('created_at', 'desc')
                          ->get();

        return response()->json([
            'success' => true,
            'data' => $payments
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'billing_period_id' => 'required|exists:billing_periods,id',
            'amount' => 'required|numeric|min:0',
            'payment_date' => 'required|date',
            'proof_image' => 'required|image|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        // Check if payment already exists
        $existingPayment = Payment::where('user_id', $request->user()->id)
                                 ->where('billing_period_id', $request->billing_period_id)
                                 ->first();

        // Allow re-upload if payment was rejected
        if ($existingPayment && $existingPayment->status === 'verified') {
            return response()->json([
                'success' => false,
                'message' => 'Payment for this period is already verified'
            ], 422);
        }

        // Store proof image
        $proofImagePath = null;
        if ($request->hasFile('proof_image')) {
            // Delete old proof image if updating
            if ($existingPayment && $existingPayment->proof_image) {
                Storage::disk('public')->delete($existingPayment->proof_image);
            }
            $proofImagePath = $request->file('proof_image')->store('payment-proofs', 'public');
        }

        $paymentData = [
            'user_id' => $request->user()->id,
            'billing_period_id' => $request->billing_period_id,
            'amount' => $request->amount,
            'payment_date' => $request->payment_date,
            'proof_image' => $proofImagePath,
            'status' => 'pending',
            'verified_by' => null,
            'verified_at' => null,
            'notes' => null,
        ];

        if ($existingPayment) {
            // Update existing payment (for rejected payments)
            $existingPayment->update($paymentData);
            $payment = $existingPayment;
        } else {
            // Create new payment
            $payment = Payment::create($paymentData);
        }

        return response()->json([
            'success' => true,
            'message' => 'Payment uploaded successfully',
            'data' => $payment->load('billingPeriod')
        ], 201);
    }

    public function show($id, Request $request)
    {
        $payment = Payment::where('user_id', $request->user()->id)
                         ->where('id', $id)
                         ->with('billingPeriod')
                         ->first();

        if (!$payment) {
            return response()->json([
                'success' => false,
                'message' => 'Payment not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $payment
        ]);
    }

    public function getCurrentBill(Request $request)
    {
        try {
            $user = $request->user();

            // Get the current active billing period (prioritize by date range)
            $now = now();
            $currentPeriod = BillingPeriod::where(function($query) use ($now) {
                $query->where('month', $now->month)
                      ->where('year', $now->year);
            })
            ->orWhere(function($query) use ($now) {
                // Alternative: use date range if you have period_start and period_end columns
                // $query->where('period_start', '<=', $now)
                //       ->where('period_end', '>=', $now);
            })
            ->orderBy('created_at', 'desc')
            ->first();

            // If no current period found, get the latest active period
            if (!$currentPeriod) {
                $currentPeriod = BillingPeriod::orderBy('year', 'desc')
                                             ->orderBy('month', 'desc')
                                             ->first();
            }

            if (!$currentPeriod) {
                return response()->json([
                    'success' => true,
                    'message' => 'No billing period available',
                    'data' => [
                        'billing_period' => null,
                        'payment' => null
                    ]
                ]);
            }

            // Check if user has payment for current period
            $currentPayment = Payment::where('user_id', $user->id)
                                   ->where('billing_period_id', $currentPeriod->id)
                                   ->with('billingPeriod')
                                   ->first();

            // If current payment exists and is verified, check for next period
            if ($currentPayment && $currentPayment->status === 'verified') {
                $nextPeriod = $this->getNextBillingPeriod($currentPeriod);

                if ($nextPeriod) {
                    // Check if user already has payment for next period
                    $nextPayment = Payment::where('user_id', $user->id)
                                         ->where('billing_period_id', $nextPeriod->id)
                                         ->with('billingPeriod')
                                         ->first();

                    return response()->json([
                        'success' => true,
                        'message' => 'Next billing period available',
                        'data' => [
                            'billing_period' => $nextPeriod,
                            'payment' => $nextPayment
                        ]
                    ]);
                }

                // No next period available, return current verified payment
                return response()->json([
                    'success' => true,
                    'message' => 'Current payment verified, no next period available',
                    'data' => [
                        'billing_period' => $currentPeriod,
                        'payment' => $currentPayment
                    ]
                ]);
            }

            // Return current period and payment (if exists)
            return response()->json([
                'success' => true,
                'message' => 'Current billing period',
                'data' => [
                    'billing_period' => $currentPeriod,
                    'payment' => $currentPayment
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching current bill: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get next billing period after the given period
     */
    private function getNextBillingPeriod($currentPeriod)
    {
        $nextMonth = $currentPeriod->month + 1;
        $nextYear = $currentPeriod->year;

        // Handle year transition
        if ($nextMonth > 12) {
            $nextMonth = 1;
            $nextYear++;
        }

        return BillingPeriod::where('month', $nextMonth)
                           ->where('year', $nextYear)
                           ->first();
    }

    /**
     * Admin method to verify payment
     */
    public function verify(Request $request, $paymentId)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:verified,rejected',
            'notes' => 'nullable|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $payment = Payment::findOrFail($paymentId);

            $payment->update([
                'status' => $request->status,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
                'notes' => $request->notes
            ]);

            // If verified, auto-create next billing period if needed
            if ($request->status === 'verified') {
                $this->handleVerifiedPayment($payment);
            }

            return response()->json([
                'success' => true,
                'message' => 'Payment ' . $request->status . ' successfully',
                'data' => $payment->load(['billingPeriod', 'user'])
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error verifying payment: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Handle verified payment - auto create next period if needed
     */
    private function handleVerifiedPayment($payment)
    {
        $currentPeriod = $payment->billingPeriod;

        // Calculate next month/year
        $nextMonth = $currentPeriod->month + 1;
        $nextYear = $currentPeriod->year;

        if ($nextMonth > 12) {
            $nextMonth = 1;
            $nextYear++;
        }

        // Check if next period already exists
        $nextPeriodExists = BillingPeriod::where('month', $nextMonth)
                                        ->where('year', $nextYear)
                                        ->exists();

        if (!$nextPeriodExists) {
            // Create next billing period
            $nextPeriodDate = Carbon::createFromDate($nextYear, $nextMonth, 1);

            BillingPeriod::create([
                'month' => $nextMonth,
                'year' => $nextYear,
                'amount' => $currentPeriod->amount, // Same amount or adjust as needed
                'due_date' => $nextPeriodDate->addDays(10), // 10 days from start of month
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }
    }

    /**
     * Get payment statistics for dashboard
     */
    public function getStats(Request $request)
    {
        $user = $request->user();

        $stats = [
            'total_payments' => Payment::where('user_id', $user->id)->count(),
            'verified_payments' => Payment::where('user_id', $user->id)->where('status', 'verified')->count(),
            'pending_payments' => Payment::where('user_id', $user->id)->where('status', 'pending')->count(),
            'rejected_payments' => Payment::where('user_id', $user->id)->where('status', 'rejected')->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }
}
