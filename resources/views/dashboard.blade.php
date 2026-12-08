@extends('layouts.app')
@section('title', 'Dashboard')
@section('subtitle', 'Ringkasan · '.now()->translatedFormat('d M Y'))
@section('content')
<h2 class="page-h">Halo, {{ $user->nama_lengkap }} <small>({{ $user->role->deskripsi }})</small></h2>

@if($user->hasRole('pasien'))
<section class="hero" aria-label="Janji berikutnya">
  @if($next)
    <div>
      <p class="eyebrow">Janji berikutnya</p>
      <h2>{{ $next->schedule->doctor->nama_dokter }}</h2>
      <p>{{ $next->schedule->doctor->specialty->nama_spesialisasi }} · {{ $next->branch->nama_branch }}</p>
      <p>{{ $next->schedule->tanggal->translatedFormat('l, d F Y') }} · {{ substr($next->schedule->jam_mulai, 0, 5) }}–{{ substr($next->schedule->jam_selesai, 0, 5) }}</p>
      <a class="btn light" href="{{ route('queues.index') }}">Lihat antrean &amp; status <svg class="ico" style="width:18px;height:18px"><use href="#i-arrow"/></svg></a>
    </div>
    <div class="hero-q"><small>Nomor antrean</small><strong>{{ $next->queue?->nomor_antrean }}</strong>
      <span class="badge" data-state="{{ $next->queue?->effectiveStatus() }}" data-queue-id="{{ $next->id }}">{{ $next->queue?->statusLabel() }}</span></div>
  @else
    <div>
      <p class="eyebrow">Belum ada janji</p>
      <h2>Ingin berobat? Daftar online dalam hitungan detik.</h2>
      <p>Pilih cabang, dokter, dan jadwal, lalu dapatkan nomor antrean Anda.</p>
      <a class="btn light" href="{{ route('registrations.create') }}">Pendaftaran Online <svg class="ico" style="width:18px;height:18px"><use href="#i-arrow"/></svg></a>
    </div>
  @endif
</section>

<section class="stats" aria-label="Ringkasan kunjungan">
  <article class="card stat"><span class="stat-ico"><svg class="ico"><use href="#i-clip"/></svg></span><div><h3>Total pendaftaran</h3><p class="num">{{ $stat['total'] }}</p></div></article>
  <article class="card stat"><span class="stat-ico"><svg class="ico"><use href="#i-ticket"/></svg></span><div><h3>Antrean aktif</h3><p class="num">{{ $stat['aktif'] }}</p></div></article>
  <article class="card stat"><span class="stat-ico"><svg class="ico"><use href="#i-check"/></svg></span><div><h3>Kunjungan selesai</h3><p class="num">{{ $stat['selesai'] }}</p></div></article>
</section>

<section class="card"><h2>Menu cepat</h2>
  <div class="quick">
    <a href="{{ route('registrations.create') }}"><svg class="ico"><use href="#i-plus"/></svg><b>Pendaftaran Online</b><small>Daftar ke dokter pilihan</small></a>
    <a href="{{ route('schedules.index') }}"><svg class="ico"><use href="#i-calendar"/></svg><b>Jadwal Dokter</b><small>Lihat jadwal &amp; sisa kuota</small></a>
    <a href="{{ route('queues.index') }}"><svg class="ico"><use href="#i-ticket"/></svg><b>Antrean &amp; Status</b><small>Pantau nomor antrean</small></a>
  </div>
</section>
@else
@isset($summary)
@if(($summary['bpjs_pending'] ?? 0) > 0)
<div class="alert warn" role="alert" id="bpjs-banner">
  <strong>API BPJS terganggu.</strong> {{ $summary['bpjs_pending'] }} klaim tertunda (pending_bpjs); pelayanan pasien tetap berjalan.
  @if($user->hasRole('admin','manajemen'))<a href="{{ route('reports.index') }}">Lihat laporan</a>@endif
</div>
@endif
<section class="stats" aria-label="Ringkasan operasional" id="summary" data-endpoint="/api/dashboard/summary">
  <article class="card stat"><span class="stat-ico"><svg class="ico"><use href="#i-users"/></svg></span><div><h3>Pasien</h3><p class="num" data-k="pasien">{{ $summary['pasien'] }}</p></div></article>
  <article class="card stat"><span class="stat-ico"><svg class="ico"><use href="#i-clip"/></svg></span><div><h3>Pendaftaran hari ini</h3><p class="num" data-k="pendaftaran_hari_ini">{{ $summary['pendaftaran_hari_ini'] }}</p></div></article>
  <article class="card stat"><span class="stat-ico"><svg class="ico"><use href="#i-ticket"/></svg></span><div><h3>Antrean menunggu</h3><p class="num" data-k="antrean_menunggu">{{ $summary['antrean_menunggu'] }}</p></div></article>
  <article class="card stat"><span class="stat-ico"><svg class="ico"><use href="#i-card"/></svg></span><div><h3>Pendapatan (lunas)</h3><p class="num">Rp {{ number_format($summary['pendapatan'], 0, ',', '.') }}</p></div></article>
  <article class="card stat"><span class="stat-ico"><svg class="ico"><use href="#i-building"/></svg></span><div><h3>Klaim BPJS tertunda</h3><p class="num" data-k="bpjs_pending">{{ $summary['bpjs_pending'] }}</p></div></article>
</section>
<section class="card"><h2>Per cabang (hari ini)</h2>
  <ul>@foreach($summary['per_cabang'] as $c)<li>{{ $c['cabang'] }}: <strong>{{ $c['pendaftaran_hari_ini'] }}</strong> pendaftaran</li>@endforeach</ul>
</section>
@endisset

@isset($pharmacy)
<section class="stats" aria-label="Ringkasan farmasi">
  <article class="card stat"><span class="stat-ico"><svg class="ico"><use href="#i-clip"/></svg></span><div><h3>Resep menunggu</h3><p class="num">{{ $pharmacy['resep_menunggu'] }}</p></div></article>
  <article class="card stat"><span class="stat-ico"><svg class="ico"><use href="#i-check"/></svg></span><div><h3>Diserahkan hari ini</h3><p class="num">{{ $pharmacy['diserahkan_hari_ini'] }}</p></div></article>
  <article class="card stat"><span class="stat-ico"><svg class="ico"><use href="#i-pill"/></svg></span><div><h3>Stok menipis</h3><p class="num">{{ $pharmacy['stok_menipis'] }}</p></div></article>
</section>
<section class="card"><h2>Menu cepat</h2><div class="quick">
  <a href="{{ route('pharmacy.prescriptions') }}"><svg class="ico"><use href="#i-clip"/></svg><b>Resep Masuk</b><small>Serahkan obat ke pasien</small></a>
  <a href="{{ route('medicines.index') }}"><svg class="ico"><use href="#i-pill"/></svg><b>Stok Obat</b><small>Kelola persediaan cabang</small></a>
  <a href="{{ route('pharmacy.dispensed') }}"><svg class="ico"><use href="#i-check"/></svg><b>Pengeluaran Obat</b><small>Riwayat penyerahan</small></a>
</div></section>
@endisset

@isset($queues)
<section class="card"><h2>Pasien hari ini</h2>
  @forelse($queues as $queue)
    <p>{{ $queue->registration->patient->nama }} — <strong>{{ $queue->nomor_antrean }}</strong>
      <span class="badge" data-state="{{ $queue->effectiveStatus() }}">{{ $queue->statusLabel() }}</span>
    </p>
  @empty <p>Tidak ada antrean hari ini.</p> @endforelse
</section>
@endisset

@if($user->hasRole('pasien') && isset($registrations))
<section class="card"><h2>{{ $user->hasRole('dokter') ? 'Pasien hari ini' : 'Antrean saya' }}</h2>
  @forelse($registrations as $r)
    <p>
      @if($user->hasRole('pasien')){{ $r->schedule->tanggal->translatedFormat('d M Y') }} · {{ $r->schedule->doctor->nama_dokter }} · {{ $r->branch->kota }}
      @else{{ $r->patient->nama }}@endif
      — <strong>{{ $r->queue?->nomor_antrean }}</strong>
      <span class="badge" data-state="{{ $r->queue?->effectiveStatus() }}" @if($user->hasRole('pasien')) data-queue-id="{{ $r->id }}" @endif>{{ $r->queue?->statusLabel() ?? $r->status }}</span>
    </p>
  @empty <p>Belum ada data.</p> @endforelse
</section>
@endif
@endif
@endsection
