@extends('layouts.app')
@section('title', 'Data Cabang')
@section('subtitle', 'Ringkasan tiga cabang RS Nusantara Medika')
@section('content')
<div class="cards3">
@foreach($branches as $b)
  <article class="card">
    <h2>{{ $b->nama_branch }}</h2>
    <p class="muted">{{ $b->alamat }}, {{ $b->kota }}</p>
    <dl>
      <dt>Dokter</dt><dd>{{ $doctors[$b->id] ?? 0 }}</dd>
      <dt>Staf & akun cabang</dt><dd>{{ $staff[$b->id] ?? 0 }}</dd>
      <dt>Jadwal aktif mendatang</dt><dd>{{ $sched[$b->id] ?? 0 }}</dd>
      <dt>Pendaftaran hari ini</dt><dd>{{ $today[$b->id] ?? 0 }}</dd>
      <dt>Obat stok ≤ {{ $batas }}</dt>
      <dd>@if(($low[$b->id] ?? 0) > 0)<span class="badge" data-state="menipis">{{ $low[$b->id] }} item</span>@else 0 @endif</dd>
    </dl>
  </article>
@endforeach
</div>
@endsection
