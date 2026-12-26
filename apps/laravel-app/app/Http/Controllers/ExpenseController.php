<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', 'string', 'max:50'],
            'title' => ['required', 'string', 'max:150'],
            'amount' => ['required', 'integer', 'min:1000'],
            'expense_date' => ['required', 'date'],
            'room_id' => ['nullable', 'exists:rooms,id'],
        ]);

        Expense::create([
            ...$data,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Pengeluaran berhasil dicatat.');
    }
}