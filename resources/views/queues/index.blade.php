@extends('layouts.app')
@section('title', 'Antrean & Status')
@section('subtitle', 'Status diperbarui otomatis tiap 10 detik')
@section('content')
@forelse($registrations as $r)
  <article class="card qcard">
    <div class="qnum"><small>Nomor antrean</small><strong>{{ $r->queue?->nomor_antrean ?? '—' }}</strong>
      <span class="badge" data-state="{{ $r->queue?->effectiveStatus() }}" data-queue-id="{{ $r->id }}">{{ $r->queue?->statusLabel() ?? $r->status }}</span>
    </div>
    <div class="qinfo">
      <h2>{{ $r->schedule->doctor->nama_dokter }} <small>· {{ $r->schedule->doctor->specialty->nama_spesialisasi }}</small></h2>
      <p class="muted">{{ $r->branch->nama_branch }}</p>
      <p>{{ $r->schedule->tanggal->translatedFormat('l, d F Y') }} · {{ substr($r->schedule->jam_mulai, 0, 5) }}–{{ substr($r->schedule->jam_selesai, 0, 5) }}</p>
      <ul class="qmeta">
        @if($r->sedang_dipanggil)<li>Sedang dipanggil: <b>{{ $r->sedang_dipanggil }}</b></li>@endif
        @if($r->di_depan !== null)<li>Antrean di depan Anda: <b>{{ $r->di_depan }}</b></li>@endif
        <li>Pembayaran: <b>{{ $r->payment?->status ?? 'belum ada' }}</b></li>
      </ul>
      @if($r->status === 'perlu_jadwal_ulang')
        <p class="alert err">Jadwal dokter berubah. Silakan <a href="{{ route('schedules.index') }}">pilih jadwal baru</a>.</p>
      @endif
    </div>
  </article>
@empty
  <p class="card">Belum ada pendaftaran. <a href="{{ route('registrations.create') }}">Daftar sekarang</a>.</p>
@endforelse
{{ $registrations->links() }}
@endsection
