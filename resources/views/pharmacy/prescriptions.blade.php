@extends('layouts.app')
@section('title', 'Resep Masuk')
@section('subtitle', 'Resep dari dokter yang menunggu diserahkan')
@section('content')
<h2 class="page-h">Resep menunggu penyerahan <small>({{ $prescriptions->count() }})</small></h2>
<p class="muted">Stok sudah dikurangi saat dokter menulis resep. Tombol “Serahkan” mencatat obat sudah diterima pasien.</p>
<div class="table-wrap">
  <table>
    <thead><tr><th>Tanggal</th><th>Pasien</th><th>Dokter</th><th>Obat</th><th>Aksi</th></tr></thead>
    <tbody>
    @forelse($prescriptions as $rx)
      @php($reg = $rx->medicalRecord->registration)
      <tr>
        <td>{{ $rx->tanggal->translatedFormat('d M Y') }}<br><small class="muted">{{ $reg->branch->kota }}</small></td>
        <td>{{ $reg->patient->nama }}<br><small class="muted">{{ $reg->patient->no_rm }}</small></td>
        <td>{{ $rx->medicalRecord->doctor->nama_dokter }}</td>
        <td><ul class="rx-list">@foreach($rx->details as $d)<li>{{ $d->medicine->nama_obat }} — {{ $d->jumlah }} {{ $d->medicine->satuan }} <small>({{ $d->dosis }})</small></li>@endforeach</ul></td>
        <td><form method="post" action="{{ route('pharmacy.dispense', $rx) }}">@csrf<button class="btn">Serahkan</button></form></td>
      </tr>
    @empty
      <tr><td colspan="5">Tidak ada resep yang menunggu.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
@endsection
