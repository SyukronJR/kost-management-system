<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Room;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalRooms = Room::count();
        $occupiedRooms = Room::where('status', 'occupied')->count();
        $availableRooms = Room::where('status', 'available')->count();

        $totalIncome = Payment::where('status', 'approved')->sum('amount_paid');
        $totalExpenses = Expense::sum('amount');
        $netProfit = $totalIncome - $totalExpenses;

        $pendingPayments = Payment::with(['invoice.tenancy.room', 'invoice.tenancy.tenant'])
            ->where('status', 'pending')
            ->latest()
            ->get();

        $recentInvoices = Invoice::with(['tenancy.room', 'tenancy.tenant'])
            ->latest()
            ->limit(10)
            ->get();

        $tenants = User::where('role', 'tenant')->orderBy('name')->get();
        $availableRoomList = Room::where('status', 'available')->orderBy('code')->get();

        return view('dashboard.index', compact(
            'totalRooms',
            'occupiedRooms',
            'availableRooms',
            'totalIncome',
            'totalExpenses',
            'netProfit',
            'pendingPayments',
            'recentInvoices',
            'tenants',
            'availableRoomList'
        ));
    }
}