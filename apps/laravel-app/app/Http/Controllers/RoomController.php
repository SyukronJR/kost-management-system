<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(): View
    {
        $rooms = Room::with('activeTenancy.tenant')
            ->orderBy('code')
            ->get();

        return view('rooms.index', compact('rooms'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:rooms,code'],
            'floor' => ['required', 'integer', 'min:1', 'max:20'],
            'type' => ['required', 'string', 'max:50'],
            'monthly_price' => ['required', 'integer', 'min:100000'],
            'deposit_amount' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        Room::create([
            ...$data,
            'deposit_amount' => $data['deposit_amount'] ?? 0,
            'status' => 'available',
        ]);

        return back()->with('success', 'Kamar berhasil ditambahkan.');
    }

    public function updateStatus(Request $request, Room $room): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:available,occupied,maintenance'],
        ]);

        if ($data['status'] === 'available' && $room->activeTenancy()->exists()) {
            return back()->withErrors(['room' => 'Kamar masih memiliki penghuni aktif.']);
        }

        $room->update(['status' => $data['status']]);

        return back()->with('success', 'Status kamar diperbarui.');
    }
}