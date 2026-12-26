<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

        $months = collect(range(5, 0))->map(function (int $i): string {
            return now()->subMonths($i)->format('Y-m');
        });

        $incomeByMonth = Payment::join('invoices', 'invoices.id', '=', 'payments.invoice_id')
            ->where('payments.status', 'approved')
            ->whereIn('invoices.period_month', $months)
            ->selectRaw('invoices.period_month as ym, SUM(payments.amount_paid) as total')
            ->groupBy('invoices.period_month')
            ->pluck('total', 'ym');

        $expenseDateCol = Schema::hasColumn('expenses', 'expense_date')
            ? 'expense_date'
            : 'created_at';

        $expenseByMonth = Expense::whereIn(DB::raw("DATE_FORMAT($expenseDateCol, '%Y-%m')"), $months)
            ->selectRaw("DATE_FORMAT($expenseDateCol, '%Y-%m') as ym, SUM(amount) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $chartLabels = $months
            ->map(fn (string $ym): string => Carbon::createFromFormat('Y-m', $ym)->translatedFormat('M Y'))
            ->values();

        $chartExpenses = $months
            ->map(fn (string $ym): int => (int) ($expenseByMonth[$ym] ?? 0))
            ->values();

        $chartNetProfit = $months
            ->map(fn (string $ym): int => (int) ($incomeByMonth[$ym] ?? 0) - (int) ($expenseByMonth[$ym] ?? 0))
            ->values();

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
            'availableRoomList',
            'chartLabels',
            'chartExpenses',
            'chartNetProfit'
        ));
    }

    public function exportCsv(): StreamedResponse
    {
        $payments = Payment::with(['invoice.tenancy.room', 'invoice.tenancy.tenant'])
            ->where('status', 'approved')
            ->orderByDesc('id')
            ->get();

        $expenses = Expense::orderByDesc('id')->get();

        $totalIncome = (int) $payments->sum('amount_paid');
        $totalExpenses = (int) $expenses->sum('amount');
        $netProfit = $totalIncome - $totalExpenses;

        $filename = 'laporan-keuangan-kost-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($payments, $expenses, $totalIncome, $totalExpenses, $netProfit) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['Tipe', 'Tanggal', 'Kamar / Kategori', 'Penghuni / Keterangan', 'Periode', 'Nominal']);

            foreach ($payments as $payment) {
                $roomCode = $payment->invoice?->tenancy?->room?->code ?? '-';
                $tenantName = $payment->invoice?->tenancy?->tenant?->name ?? '-';
                $period = $payment->invoice?->period_month ?? '-';
                $date = optional($payment->updated_at ?? $payment->created_at)->format('Y-m-d') ?? '-';

                fputcsv($out, [
                    'PEMASUKAN',
                    $date,
                    $roomCode,
                    $tenantName,
                    $period,
                    (int) $payment->amount_paid,
                ]);
            }

            foreach ($expenses as $expense) {
                $date = optional($expense->expense_date ?? $expense->created_at)->format('Y-m-d') ?? '-';
                $category = $expense->category ?? 'Umum';
                $note = $expense->title ?? $expense->description ?? $expense->note ?? '-';

                fputcsv($out, [
                    'PENGELUARAN',
                    $date,
                    $category,
                    $note,
                    '-',
                    (int) $expense->amount,
                ]);
            }

            fputcsv($out, []);
            fputcsv($out, ['RINGKASAN', 'Total Pemasukan', '', '', '', $totalIncome]);
            fputcsv($out, ['RINGKASAN', 'Total Pengeluaran', '', '', '', $totalExpenses]);
            fputcsv($out, ['RINGKASAN', 'Laba Bersih', '', '', '', $netProfit]);

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}