@extends('layouts.app')
@section('title', 'Dashboard Kos')

@section('content')
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
    <div class="bg-surface border border-line rounded-2xl p-5">
        <div class="text-xs font-medium text-muted">Kamar Terisi / Total</div>
        <div class="text-2xl font-bold mt-2">{{ $occupiedRooms }} / {{ $totalRooms }}</div>
        <div class="text-xs text-mantisDark font-medium mt-1">Tersedia: {{ $availableRooms }}</div>
    </div>
    <div class="bg-surface border border-line rounded-2xl p-5">
        <div class="text-xs font-medium text-muted">Pemasukan (Approved)</div>
        <div class="text-2xl font-bold mt-2">Rp {{ number_format($totalIncome, 0, ',', '.') }}</div>
    </div>
    <div class="bg-surface border border-line rounded-2xl p-5">
        <div class="text-xs font-medium text-muted">Pengeluaran</div>
        <div class="text-2xl font-bold mt-2">Rp {{ number_format($totalExpenses, 0, ',', '.') }}</div>
    </div>
    <div class="bg-surface border border-mantis/40 rounded-2xl p-5 ring-1 ring-mantis/20">
        <div class="text-xs font-medium text-muted">Laba Bersih</div>
        <div class="text-2xl font-bold mt-2 text-mantisDark">Rp {{ number_format($netProfit, 0, ',', '.') }}</div>
    </div>
</div>

<!-- 2 Grafik Terpisah: Pengeluaran & Laba Bersih -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    <div class="bg-surface border border-line rounded-2xl p-5">
        <div class="mb-4">
            <h3 class="text-base font-bold">Grafik Pengeluaran</h3>
            <p class="text-xs text-muted">Ringkasan 6 bulan terakhir (Rupiah)</p>
        </div>
        <div class="h-64">
            <canvas id="expenseChart"></canvas>
        </div>
    </div>

    <div class="bg-surface border border-mantis/35 rounded-2xl p-5">
        <div class="mb-4">
            <h3 class="text-base font-bold">Grafik Laba Bersih</h3>
            <p class="text-xs text-muted">Ringkasan 6 bulan terakhir (Rupiah)</p>
        </div>
        <div class="h-64">
            <canvas id="profitChart"></canvas>
        </div>
    </div>
</div>

<div id="assign-section" class="bg-surface border border-line rounded-2xl p-5">
    <h3 class="text-base font-bold mb-3">Assign Penghuni ke Kamar Tersedia</h3>
    <form method="POST" action="/tenancies" class="grid grid-cols-1 md:grid-cols-6 gap-3">
        @csrf
        <select name="room_id" required class="rounded-xl border border-line bg-milky px-3 py-2.5 text-sm">
            <option value="">Pilih Kamar</option>
            @foreach($availableRoomList as $r)
                <option value="{{ $r->id }}">{{ $r->code }} — Rp {{ number_format($r->monthly_price,0,',','.') }}</option>
            @endforeach
        </select>
        <select name="tenant_user_id" required class="rounded-xl border border-line bg-milky px-3 py-2.5 text-sm">
            <option value="">Pilih Penghuni</option>
            @foreach($tenants as $t)
                <option value="{{ $t->id }}">{{ $t->name }} ({{ $t->email }})</option>
            @endforeach
        </select>
        <input type="date" name="start_date" value="{{ now()->toDateString() }}" required class="rounded-xl border border-line bg-milky px-3 py-2.5 text-sm">
        <input type="number" name="agreed_price" placeholder="Harga / bln" required class="rounded-xl border border-line bg-milky px-3 py-2.5 text-sm">
        <input type="number" name="deposit_paid" placeholder="Deposit" value="0" class="rounded-xl border border-line bg-milky px-3 py-2.5 text-sm">
        <button type="submit" class="rounded-xl bg-mantis hover:bg-mantisDark text-white font-semibold text-sm px-4 py-2.5 transition">Assign</button>
    </form>
</div>

<div id="verify-section" class="bg-surface border border-line rounded-2xl p-5">
    <h3 class="text-base font-bold mb-3">Verifikasi Pembayaran Pending</h3>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="border-b border-line text-muted text-xs uppercase">
                <tr>
                    <th class="py-2.5 pr-4">Invoice</th>
                    <th class="py-2.5 pr-4">Penghuni</th>
                    <th class="py-2.5 pr-4">Metode</th>
                    <th class="py-2.5 pr-4">Bukti</th>
                    <th class="py-2.5">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
            @forelse($pendingPayments as $p)
                <tr>
                    <td class="py-3 pr-4 font-medium">{{ $p->invoice->period_month }} — Rp {{ number_format($p->amount_paid,0,',','.') }}</td>
                    <td class="py-3 pr-4">{{ $p->invoice->tenancy->tenant->name }} ({{ $p->invoice->tenancy->room->code }})</td>
                    <td class="py-3 pr-4">{{ $p->payment_method }}</td>
                    <td class="py-3 pr-4">
                        @if($p->proof_path)
                            <a href="{{ asset('storage/'.$p->proof_path) }}" target="_blank" class="text-mantisDark underline font-medium">Lihat</a>
                        @endif
                    </td>
                    <td class="py-3">
                        <div class="flex items-center gap-2">
                            <form method="POST" action="/payments/{{ $p->id }}/verify">
                                @csrf
                                <input type="hidden" name="action" value="approve">
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-mantis hover:bg-mantisDark text-white text-xs font-semibold">Approve</button>
                            </form>
                            <form method="POST" action="/payments/{{ $p->id }}/verify">
                                @csrf
                                <input type="hidden" name="action" value="reject">
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-700 hover:bg-red-800 text-white text-xs font-semibold">Reject</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-4 text-muted">Tidak ada pembayaran menunggu verifikasi.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div id="expense-section" class="bg-surface border border-line rounded-2xl p-5">
    <h3 class="text-base font-bold mb-3">Catat Pengeluaran</h3>
    <form method="POST" action="/expenses" class="grid grid-cols-1 md:grid-cols-5 gap-3">
        @csrf
        <input type="text" name="category" placeholder="Kategori (listrik/air/wifi)" required class="rounded-xl border border-line bg-milky px-3 py-2.5 text-sm">
        <input type="text" name="title" placeholder="Judul pengeluaran" required class="rounded-xl border border-line bg-milky px-3 py-2.5 text-sm">
        <input type="number" name="amount" placeholder="Nominal" required class="rounded-xl border border-line bg-milky px-3 py-2.5 text-sm">
        <input type="date" name="expense_date" value="{{ now()->toDateString() }}" required class="rounded-xl border border-line bg-milky px-3 py-2.5 text-sm">
        <button type="submit" class="rounded-xl bg-mantis hover:bg-mantisDark text-white font-semibold text-sm px-4 py-2.5 transition">Simpan</button>
    </form>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const labels = @json($chartLabels ?? []);
    const expensesData = @json($chartExpenses ?? []);
    const netProfitsData = @json($chartNetProfit ?? []);

    const commonOptions = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: (ctx) => `Rp ${Number(ctx.raw || 0).toLocaleString('id-ID')}`
                }
            }
        },
        scales: {
            x: { grid: { display: false } },
            y: {
                beginAtZero: true,
                ticks: {
                    callback: (v) => 'Rp ' + Number(v).toLocaleString('id-ID')
                }
            }
        }
    };

    const expenseEl = document.getElementById('expenseChart');
    if (expenseEl) {
        new Chart(expenseEl, {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label: 'Pengeluaran',
                    data: expensesData,
                    borderColor: '#F59E0B',
                    backgroundColor: 'rgba(245, 158, 11, 0.16)',
                    fill: true,
                    tension: 0.35,
                    pointRadius: 4,
                    pointBackgroundColor: '#F59E0B',
                }]
            },
            options: commonOptions
        });
    }

    const profitEl = document.getElementById('profitChart');
    if (profitEl) {
        new Chart(profitEl, {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label: 'Laba Bersih',
                    data: netProfitsData,
                    borderColor: '#59C749',
                    backgroundColor: 'rgba(89, 199, 73, 0.18)',
                    fill: true,
                    tension: 0.35,
                    pointRadius: 4,
                    pointBackgroundColor: '#59C749',
                }]
            },
            options: commonOptions
        });
    }
</script>
@endpush