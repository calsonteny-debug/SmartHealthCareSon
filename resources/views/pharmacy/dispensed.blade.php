@extends('layouts.app')
@section('title', 'Pengeluaran Obat')
@section('subtitle', 'Riwayat obat yang sudah diserahkan')
@section('content')
<section class="card">
  <h2>Obat keluar hari ini</h2>
  @forelse($hariIni as $row)
    <p>{{ $row['obat'] }}: <strong>{{ $row['jumlah'] }}</strong> {{ $row['satuan'] }}</p>
  @empty
    <p class="muted">Belum ada obat yang diserahkan hari ini.</p>
  @endforelse
</section>
<h2 class="page-h">Riwayat penyerahan <small>(100 terakhir)</small></h2>
<div class="table-wrap">
  <table>
    <thead><tr><th>Waktu</th><th>Pasien</th><th>Obat</th><th>Petugas</th><th>Status</th></tr></thead>
    <tbody>
    @forelse($prescriptions as $rx)
      <tr>
        <td>{{ $rx->diserahkan_at->translatedFormat('d M Y H:i') }}</td>
        <td>{{ $rx->medicalRecord->registration->patient->nama }}</td>
        <td><ul class="rx-list">@foreach($rx->details as $d)<li>{{ $d->medicine->nama_obat }} — {{ $d->jumlah }} {{ $d->medicine->satuan }}</li>@endforeach</ul></td>
        <td>{{ $rx->dispenser?->nama_lengkap ?? '—' }}</td>
        <td><span class="badge" data-state="diserahkan">Diserahkan</span></td>
      </tr>
    @empty
      <tr><td colspan="5">Belum ada riwayat penyerahan.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
@endsection
