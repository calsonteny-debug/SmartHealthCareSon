@extends('layouts.app')
@section('title', 'Jadwal Praktik')
@section('subtitle', $doctor->nama_dokter.' · '.$doctor->specialty->nama_spesialisasi.' · '.$doctor->branch->nama_branch)
@section('content')
<h2 class="page-h">Jadwal mendatang</h2>
<div class="table-wrap">
  <table>
    <thead><tr><th>Tanggal</th><th>Jam</th><th>Terisi / Kuota</th><th>Status</th></tr></thead>
    <tbody>
    @forelse($upcoming as $s)
      <tr>
        <td>{{ $s->tanggal->translatedFormat('l, d M Y') }}</td>
        <td>{{ substr($s->jam_mulai, 0, 5) }}–{{ substr($s->jam_selesai, 0, 5) }}</td>
        <td>{{ $s->terisi }} / {{ $s->kuota }}</td>
        <td><span class="badge" data-state="{{ $s->status }}">{{ $s->status }}</span></td>
      </tr>
    @empty
      <tr><td colspan="4">Belum ada jadwal mendatang.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
<section class="card">
  <h2>14 hari terakhir</h2>
  @forelse($past as $s)
    <p>{{ $s->tanggal->translatedFormat('d M Y') }} · {{ substr($s->jam_mulai, 0, 5) }}–{{ substr($s->jam_selesai, 0, 5) }} · {{ $s->terisi }} pasien</p>
  @empty
    <p class="muted">Tidak ada jadwal pada 14 hari terakhir.</p>
  @endforelse
</section>
@endsection
