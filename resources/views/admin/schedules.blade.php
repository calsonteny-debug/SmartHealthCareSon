@extends('layouts.app')
@section('title', 'Jadwal Dokter')
@section('subtitle', 'Kelola status jadwal praktik semua cabang')
@section('content')
<form method="get" class="toolbar">
  <label>Cabang
    <select name="branch_id" onchange="this.form.submit()">
      <option value="">Semua cabang</option>
      @foreach($branches as $b)<option value="{{ $b->id }}" @selected($branchId === $b->id)>{{ $b->kota }}</option>@endforeach
    </select>
  </label>
  <noscript><button class="btn">Terapkan</button></noscript>
</form>
<p class="muted">Jadwal yang diubah atau dibatalkan otomatis menandai pendaftar yang menunggu sebagai “perlu jadwal ulang”.</p>
<div class="table-wrap">
  <table>
    <thead><tr><th>Tanggal</th><th>Dokter</th><th>Cabang</th><th>Jam</th><th>Terisi / Kuota</th><th>Status</th><th>Ubah status</th></tr></thead>
    <tbody>
    @forelse($schedules as $s)
      <tr>
        <td>{{ $s->tanggal->translatedFormat('d M Y') }}</td>
        <td>{{ $s->doctor->nama_dokter }}<br><small class="muted">{{ $s->doctor->specialty->nama_spesialisasi }}</small></td>
        <td>{{ $s->branch->kota }}</td>
        <td>{{ substr($s->jam_mulai, 0, 5) }}–{{ substr($s->jam_selesai, 0, 5) }}</td>
        <td>{{ $s->terisi }} / {{ $s->kuota }}</td>
        <td><span class="badge" data-state="{{ $s->status }}">{{ $s->status }}</span></td>
        <td>
          <form class="inline-form" method="post" action="{{ route('admin.schedules.update', $s) }}">@csrf @method('patch')
            <select name="status" aria-label="Status jadwal {{ $s->doctor->nama_dokter }} {{ $s->tanggal->toDateString() }}">
              @foreach(['aktif','berubah','dibatalkan'] as $st)<option value="{{ $st }}" @selected($s->status === $st)>{{ ucfirst($st) }}</option>@endforeach
            </select>
            <button class="btn ghost">Simpan</button>
          </form>
        </td>
      </tr>
    @empty
      <tr><td colspan="7">Tidak ada jadwal mendatang.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
@endsection
