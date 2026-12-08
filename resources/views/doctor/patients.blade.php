@extends('layouts.app')
@section('title', 'Daftar Pasien')
@section('subtitle', 'Pasien yang pernah terdaftar pada jadwal Anda')
@section('content')
<form method="get" class="toolbar" role="search">
  <label>Cari pasien<input type="search" name="q" value="{{ $q }}" placeholder="Nama atau No. RM" maxlength="100"></label>
  <button class="btn">Cari</button>
  @if($q !== '')<a class="btn ghost" href="{{ route('doctor.patients') }}">Reset</a>@endif
</form>
<div class="table-wrap">
  <table>
    <thead><tr><th>Pasien</th><th>No. RM</th><th>Umur / JK</th><th>Kunjungan selesai</th><th>Terakhir</th><th>Status</th></tr></thead>
    <tbody>
    @forelse($patients as $row)
      <tr>
        <td>{{ $row['patient']->nama }}</td>
        <td>{{ $row['patient']->no_rm }}</td>
        <td>{{ $row['patient']->tgl_lahir->age }} th / {{ $row['patient']->jenis_kelamin }}</td>
        <td>{{ $row['kunjungan'] }}</td>
        <td>{{ $row['terakhir']->translatedFormat('d M Y') }}</td>
        <td><span class="badge" data-state="{{ $row['status'] }}">{{ str_replace('_', ' ', $row['status']) }}</span></td>
      </tr>
    @empty
      <tr><td colspan="6">Belum ada pasien.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
@endsection
