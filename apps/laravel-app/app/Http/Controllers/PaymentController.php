<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function tenantInvoices(Request $request): View
    {
        $invoices = Invoice::with(['tenancy.room', 'payments'])
            ->whereHas('tenancy', fn ($q) => $q->where('tenant_user_id', $request->user()->id))
            ->orderByDesc('period_month')
            ->get();

        return view('tenant.invoices', compact('invoices'));
    }

    public function submitProof(Request $request, Invoice $invoice): RedirectResponse
    {
        abort_unless($invoice->tenancy->tenant_user_id === $request->user()->id, 403);

        $data = $request->validate([
            'payment_method' => ['required', 'in:transfer,qris,cash'],
            'proof' => ['required', 'image', 'max:2048'],
        ]);

        $path = $request->file('proof')->store('payment-proofs', 'public');

        DB::transaction(function () use ($invoice, $request, $data, $path) {
            Payment::create([
                'invoice_id' => $invoice->id,
                'amount_paid' => $invoice->amount,
                'payment_method' => $data['payment_method'],
                'proof_path' => $path,
                'status' => 'pending',
            ]);

            $invoice->update(['status' => 'pending_verification']);
        });

        return back()->with('success', 'Bukti pembayaran terkirim, menunggu verifikasi owner.');
    }

    public function verify(Request $request, Payment $payment): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'rejection_note' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($payment, $request, $data) {
            if ($data['action'] === 'approve') {
                $payment->update([
                    'status' => 'approved',
                    'verified_by' => $request->user()->id,
                    'verified_at' => now(),
                    'rejection_note' => null,
                ]);

                $payment->invoice()->update(['status' => 'paid']);
            } else {
                $payment->update([
                    'status' => 'rejected',
                    'verified_by' => $request->user()->id,
                    'verified_at' => now(),
                    'rejection_note' => $data['rejection_note'] ?? 'Bukti tidak valid.',
                ]);

                $payment->invoice()->update(['status' => 'unpaid']);
            }
        });

        return back()->with('success', 'Status pembayaran diperbarui.');
    }
}