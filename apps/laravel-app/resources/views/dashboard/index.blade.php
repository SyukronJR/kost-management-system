@extends('layouts.app')
@section('title', 'Dashboard Kos')

@section('content')
<div class="grid">
    <div class="card"><div>Kamar Terisi / Total</div><strong style="font-size:24px;">{{ $occupiedRooms }} / {{ $totalRooms }}</strong><div>Tersedia: {{ $availableRooms }}</div></div>
    <div class="card"><div>Pemasukan (Approved)</div><strong style="font-size:24px;">Rp {{ number_format($totalIncome, 0, ',', '.') }}</strong></div>
    <div class="card"><div>Pengeluaran</div><strong style="font-size:24px;">Rp {{ number_format($totalExpenses, 0, ',', '.') }}</strong></div>
    <div class="card"><div>Laba Bersih</div><strong style="font-size:24px;">Rp {{ number_format($netProfit, 0, ',', '.') }}</strong></div>
</div>

<div class="card">
    <h3>Assign Penghuni ke Kamar Tersedia</h3>
    <form method="POST" action="/tenancies" style="display:flex;flex-wrap:wrap;gap:10px;">
        @csrf
        <select name="room_id" required>
            <option value="">Pilih Kamar</option>
            @foreach($availableRoomList as $r)
                <option value="{{ $r->id }}">{{ $r->code }} — Rp {{ number_format($r->monthly_price,0,',','.') }}</option>
            @endforeach
        </select>
        <select name="tenant_user_id" required>
            <option value="">Pilih Penghuni</option>
            @foreach($tenants as $t)
                <option value="{{ $t->id }}">{{ $t->name }} ({{ $t->email }})</option>
            @endforeach
        </select>
        <input type="date" name="start_date" value="{{ now()->toDateString() }}" required>
        <input type="number" name="agreed_price" placeholder="Harga / bln" required>
        <input type="number" name="deposit_paid" placeholder="Deposit" value="0">
        <button type="submit">Assign</button>
    </form>
</div>

<div class="card">
    <h3>Verifikasi Pembayaran Pending</h3>
    <table>
        <thead><tr><th>Invoice</th><th>Penghuni</th><th>Metode</th><th>Bukti</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse($pendingPayments as $p)
            <tr>
                <td>{{ $p->invoice->period_month }} — Rp {{ number_format($p->amount_paid,0,',','.') }}</td>
                <td>{{ $p->invoice->tenancy->tenant->name }} ({{ $p->invoice->tenancy->room->code }})</td>
                <td>{{ $p->payment_method }}</td>
                <td>@if($p->proof_path)<a href="{{ asset('storage/'.$p->proof_path) }}" target="_blank" style="color:#6ee7b7;">Lihat</a>@endif</td>
                <td style="display:flex;gap:6px;">
                    <form method="POST" action="/payments/{{ $p->id }}/verify">@csrf<input type="hidden" name="action" value="approve"><button type="submit">Approve</button></form>
                    <form method="POST" action="/payments/{{ $p->id }}/verify">@csrf<input type="hidden" name="action" value="reject"><button type="submit" style="background:#7f1d1d;">Reject</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5">Tidak ada pembayaran menunggu verifikasi.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <h3>Catat Pengeluaran</h3>
    <form method="POST" action="/expenses" style="display:flex;flex-wrap:wrap;gap:10px;">
        @csrf
        <input type="text" name="category" placeholder="Kategori (listrik/air/wifi)" required>
        <input type="text" name="title" placeholder="Judul pengeluaran" required>
        <input type="number" name="amount" placeholder="Nominal" required>
        <input type="date" name="expense_date" value="{{ now()->toDateString() }}" required>
        <button type="submit">Simpan</button>
    </form>
</div>
@endsection