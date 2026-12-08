@extends('layouts.app')
@section('title', 'Pendaftaran Berhasil')
@section('content')
<section class="card narrow success">
  <span class="success-ico"><svg class="ico"><use href="#i-check"/></svg></span>
  <h2>Pendaftaran Berhasil</h2>
  <p class="muted">Tunjukkan nomor antrean ini saat tiba di rumah sakit.</p>
  <p class="big-q">{{ $reg->queue?->nomor_antrean }}</p>
  <dl class="detail">
    <dt>Pasien</dt><dd>{{ $reg->patient->nama }} <small>({{ $reg->patient->no_rm }})</small></dd>
    <dt>Dokter</dt><dd>{{ $reg->schedule->doctor->nama_dokter }} · {{ $reg->schedule->doctor->specialty->nama_spesialisasi }}</dd>
    <dt>Cabang</dt><dd>{{ $reg->branch->nama_branch }}</dd>
    <dt>Jadwal</dt><dd>{{ $reg->schedule->tanggal->translatedFormat('l, d F Y') }} · {{ substr($reg->schedule->jam_mulai, 0, 5) }}–{{ substr($reg->schedule->jam_selesai, 0, 5) }}</dd>
  </dl>
  <div class="row" style="justify-content:center">
    @if(auth()->user()->hasRole('pasien'))
      <a class="btn" href="{{ route('queues.index') }}">Lihat Antrean &amp; Status</a>
      <a class="btn ghost" href="{{ route('dashboard') }}">Ke Beranda</a>
    @else
      <a class="btn" href="{{ route('registrations.index') }}">Kembali ke daftar</a>
    @endif
  </div>
</section>
@endsection
