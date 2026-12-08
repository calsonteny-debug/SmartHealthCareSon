@extends('layouts.app')
@section('title', 'Laporan')
@section('subtitle', $from->translatedFormat('d M Y').' – '.$to->translatedFormat('d M Y'))
@section('content')
@php($t = $report['totals'])
@if($t['bpjs_pending'] > 0)
<div class="alert warn" role="alert"><strong>API BPJS terganggu.</strong> {{ $t['bpjs_pending'] }} klaim tertunda senilai Rp {{ number_format($t['bpjs_pending_nominal'], 0, ',', '.') }}.</div>
@endif

<form method="get" class="toolbar">
  <label>Dari<input type="date" name="from" value="{{ $from->toDateString() }}"></label>
  <label>Sampai<input type="date" name="to" value="{{ $to->toDateString() }}"></label>
  <label>Cabang
    <select name="branch_id"><option value="">Semua</option>
      @foreach($branches as $b)<option value="{{ $b->id }}" @selected($branchId === $b->id)>{{ $b->kota }}</option>@endforeach
    </select>
  </label>
  <button class="btn">Terapkan</button>
  <a class="btn ghost" href="{{ route('reports.export', request()->query()) }}">Unduh CSV</a>
</form>

<section class="stats" aria-label="Total periode">
  <article class="card stat"><span class="stat-ico"><svg class="ico"><use href="#i-clip"/></svg></span><div><h3>Pendaftaran</h3><p class="num">{{ $t['pendaftaran'] }}</p></div></article>
  <article class="card stat"><span class="stat-ico"><svg class="ico"><use href="#i-check"/></svg></span><div><h3>Selesai</h3><p class="num">{{ $t['selesai'] }}</p></div></article>
  <article class="card stat"><span class="stat-ico"><svg class="ico"><use href="#i-ticket"/></svg></span><div><h3>Batal / jadwal ulang</h3><p class="num">{{ $t['batal'] }}</p></div></article>
  <article class="card stat"><span class="stat-ico"><svg class="ico"><use href="#i-card"/></svg></span><div><h3>Pendapatan (lunas)</h3><p class="num">Rp {{ number_format($t['pendapatan'], 0, ',', '.') }}</p></div></article>
</section>

<h2 class="page-h" style="margin-top:1.5rem">Per cabang</h2>
<div class="table-wrap">
  <table>
    <thead><tr><th>Cabang</th><th class="num-r">Pendaftaran</th><th class="num-r">Selesai</th><th class="num-r">Batal</th><th class="num-r">Pendapatan (Rp)</th><th class="num-r">BPJS tertunda</th></tr></thead>
    <tbody>
    @foreach($report['rows'] as $r)
      <tr><td>{{ $r['cabang'] }}</td><td class="num-r">{{ $r['pendaftaran'] }}</td><td class="num-r">{{ $r['selesai'] }}</td><td class="num-r">{{ $r['batal'] }}</td>
        <td class="num-r">{{ number_format($r['pendapatan'], 0, ',', '.') }}</td><td class="num-r">{{ $r['bpjs_pending'] }}</td></tr>
    @endforeach
    </tbody>
    <tfoot><tr><td>Total</td><td class="num-r">{{ $t['pendaftaran'] }}</td><td class="num-r">{{ $t['selesai'] }}</td><td class="num-r">{{ $t['batal'] }}</td><td class="num-r">{{ number_format($t['pendapatan'], 0, ',', '.') }}</td><td class="num-r">{{ $t['bpjs_pending'] }}</td></tr></tfoot>
  </table>
</div>

<section class="card">
  <h2>Pendaftaran per hari</h2>
  @php($max = max(1, collect($report['daily'])->max('total')))
  <ul class="bars">
  @forelse($report['daily'] as $d)
    <li><span>{{ \Illuminate\Support\Carbon::parse($d['tanggal'])->translatedFormat('d M Y') }}</span><span class="bar" style="width:{{ round($d['total'] / $max * 100) }}%" role="img" aria-label="{{ $d['total'] }} pendaftaran"></span><b>{{ $d['total'] }}</b></li>
  @empty
    <li class="muted">Tidak ada pendaftaran pada periode ini.</li>
  @endforelse
  </ul>
</section>

<section class="card">
  <h2>Klaim BPJS tertunda <small class="muted">({{ $pending->count() }})</small></h2>
  @if($pending->isEmpty())
    <p class="muted">Tidak ada klaim yang tertunda.</p>
  @else
    <div class="table-wrap">
      <table>
        <thead><tr><th>Pasien</th><th>Cabang</th><th class="num-r">Jumlah (Rp)</th><th>Status</th></tr></thead>
        <tbody>
        @foreach($pending as $p)
          <tr><td>{{ $p->registration->patient->nama }}</td><td>{{ $p->registration->branch->kota }}</td>
            <td class="num-r">{{ number_format($p->jumlah, 0, ',', '.') }}</td><td><span class="badge" data-state="pending_bpjs">pending bpjs</span></td></tr>
        @endforeach
        </tbody>
      </table>
    </div>
    @if(auth()->user()->hasRole('admin'))
      <form method="post" action="{{ route('reports.bpjs.retry') }}" style="margin-top:1rem">@csrf<button class="btn">Klaim ulang semua</button></form>
    @endif
  @endif
</section>
@endsection
