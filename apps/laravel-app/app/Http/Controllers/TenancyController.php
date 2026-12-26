<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TenancyController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'room_id' => ['required', 'exists:rooms,id'],
            'tenant_user_id' => ['required', 'exists:users,id'],
            'start_date' => ['required', 'date'],
            'agreed_price' => ['required', 'integer', 'min:100000'],
            'deposit_paid' => ['nullable', 'integer', 'min:0'],
        ]);

        $tenant = User::findOrFail($data['tenant_user_id']);
        if ($tenant->role !== 'tenant') {
            return back()->withErrors(['tenant_user_id' => 'User yang dipilih bukan role tenant.']);
        }

        try {
            DB::transaction(function () use ($data) {
                $room = Room::lockForUpdate()->findOrFail($data['room_id']);

                if ($room->status !== 'available' || $room->activeTenancy()->lockForUpdate()->exists()) {
                    throw new \RuntimeException('Kamar tidak tersedia atau sudah terisi.');
                }

                $tenancy = Tenancy::create([
                    'room_id' => $room->id,
                    'tenant_user_id' => $data['tenant_user_id'],
                    'start_date' => $data['start_date'],
                    'agreed_price' => $data['agreed_price'],
                    'deposit_paid' => $data['deposit_paid'] ?? 0,
                    'status' => 'active',
                ]);

                $periodMonth = now()->format('Y-m');
                Invoice::firstOrCreate(
                    [
                        'tenancy_id' => $tenancy->id,
                        'period_month' => $periodMonth,
                    ],
                    [
                        'due_date' => now()->endOfMonth()->toDateString(),
                        'amount' => $tenancy->agreed_price,
                        'status' => 'unpaid',
                    ]
                );

                $room->update(['status' => 'occupied']);
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['room_id' => $e->getMessage()]);
        }

        return back()->with('success', 'Penghuni berhasil di-assign & tagihan bulan ini dibuat.');
    }

    public function checkout(Tenancy $tenancy): RedirectResponse
    {
        DB::transaction(function () use ($tenancy) {
            $tenancy->update([
                'status' => 'checked_out',
                'end_date' => now()->toDateString(),
            ]);

            $tenancy->room()->update(['status' => 'available']);
        });

        return back()->with('success', 'Check-out berhasil, kamar kembali tersedia.');
    }
}