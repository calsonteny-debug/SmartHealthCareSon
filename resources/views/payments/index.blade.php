@extends('layouts.app')
@section('title', 'Pembayaran')
@section('content')
<h2 class="page-h">Pembayaran &amp; Klaim BPJS</h2>
<div class="table-wrap"><table>
  <thead><tr><th>Pasien</th><th>Antrean</th><th>Status bayar</th><th>Catat pembayaran</th></tr></thead>
  <tbody>
  @forelse($registrations as $r)
    <tr><td>{{ $r->patient->nama }}</td><td>{{ $r->queue?->nomor_antrean }}</td><td>{{ $r->payment?->status ?? 'belum' }}</td>
      <td><form method="post" action="{{ route('payments.store', $r) }}" class="row">@csrf
        <select name="metode_bayar"><option value="tunai">Tunai</option><option value="transfer">Transfer</option><option value="bpjs">BPJS</option></select>
        <input type="number" name="jumlah" min="0" value="0" required aria-label="Jumlah">
        <button class="btn">Simpan</button></form></td></tr>
  @empty <tr><td colspan="4">Tidak ada tagihan.</td></tr> @endforelse
  </tbody></table></div>
{{ $registrations->links() }}
@endsection
