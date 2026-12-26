@extends('layouts.app')
@section('title', 'Manajemen Kamar')

@section('content')
<div class="card">
    <h3>Tambah Kamar</h3>
    <form method="POST" action="/rooms" style="display:flex;flex-wrap:wrap;gap:10px;">
        @csrf
        <input type="text" name="code" placeholder="Kode (A-03)" required>
        <input type="number" name="floor" placeholder="Lantai" value="1" required>
        <input type="text" name="type" placeholder="Tipe (AC - KM Dalam)" required>
        <input type="number" name="monthly_price" placeholder="Harga/bln" required>
        <input type="number" name="deposit_amount" placeholder="Deposit" value="0">
        <button type="submit">Tambah</button>
    </form>
</div>

<div class="card">
    <h3>Daftar Kamar</h3>
    <table>
        <thead><tr><th>Kode</th><th>Lantai</th><th>Tipe</th><th>Harga</th><th>Status</th><th>Penghuni Aktif</th><th>Aksi</th></tr></thead>
        <tbody>
        @foreach($rooms as $room)
            <tr>
                <td>{{ $room->code }}</td>
                <td>{{ $room->floor }}</td>
                <td>{{ $room->type }}</td>
                <td>Rp {{ number_format($room->monthly_price,0,',','.') }}</td>
                <td>{{ $room->status }}</td>
                <td>{{ $room->activeTenancy?->tenant?->name ?? '-' }}</td>
                <td>
                    @if($room->activeTenancy)
                        <form method="POST" action="/tenancies/{{ $room->activeTenancy->id }}/checkout">@csrf @method('PATCH')<button type="submit">Check-out</button></form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection