@extends('layouts.app')
@section('title', 'Pendaftaran')
@section('content')
<h2 class="page-h">Pendaftaran Rawat Jalan</h2>
<p><a class="btn" href="{{ route('registrations.create') }}">+ Daftar online</a></p>
<div class="table-wrap"><table>
  <thead><tr><th>Pasien</th><th>Cabang</th><th>Dokter</th><th>Tanggal</th><th>Antrean</th><th>Status</th><th>Bayar</th></tr></thead>
  <tbody>
  @forelse($registrations as $r)
    <tr><td>{{ $r->patient->nama }}</td><td>{{ $r->branch->kota }}</td><td>{{ $r->schedule->doctor->nama_dokter }}</td>
      <td>{{ $r->schedule->tanggal->format('d/m/Y') }}</td><td><strong>{{ $r->queue?->nomor_antrean }}</strong></td>
      <td><span class="badge" data-state="{{ $r->queue?->effectiveStatus() }}" data-queue-id="{{ $r->id }}">{{ $r->queue?->statusLabel() ?? $r->status }}</span>
          @if($r->status==='perlu_jadwal_ulang')<br><small>Jadwal berubah, silakan daftar ulang.</small>@endif</td>
      <td>{{ $r->payment?->status ?? '-' }}</td></tr>
  @empty <tr><td colspan="7">Belum ada pendaftaran.</td></tr> @endforelse
  </tbody></table></div>
{{ $registrations->links() }}
@endsection
