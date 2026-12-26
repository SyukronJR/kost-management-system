@extends('layouts.app')
@section('title', 'Tagihan Penghuni')

@section('content')
<div class="card">
    <h3>Tagihan Kos Saya</h3>
    <table>
        <thead><tr><th>Periode</th><th>Kamar</th><th>Jatuh Tempo</th><th>Nominal</th><th>Status</th><th>Upload Bukti</th></tr></thead>
        <tbody>
        @forelse($invoices as $inv)
            <tr>
                <td>{{ $inv->period_month }}</td>
                <td>{{ $inv->tenancy->room->code }}</td>
                <td>{{ $inv->due_date->format('Y-m-d') }}</td>
                <td>Rp {{ number_format($inv->amount,0,',','.') }}</td>
                <td>{{ $inv->status }}</td>
                <td>
                    @if(in_array($inv->status, ['unpaid','overdue'], true))
                        <form method="POST" action="/tenant/invoices/{{ $inv->id }}/pay" enctype="multipart/form-data" style="display:flex;gap:6px;align-items:center;">
                            @csrf
                            <select name="payment_method" required>
                                <option value="transfer">Transfer</option>
                                <option value="qris">QRIS</option>
                                <option value="cash">Cash</option>
                            </select>
                            <input type="file" name="proof" accept="image/*" required>
                            <button type="submit">Kirim</button>
                        </form>
                    @else
                        -
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6">Belum ada tagihan.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection