@extends('layouts.app')
@section('title', 'Obat')
@section('content')
<h2 class="page-h">Persediaan Obat</h2>
<form id="med-form" class="row card">
  <select name="branch_id" required>@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->kota }}</option>@endforeach</select>
  <input name="nama_obat" placeholder="Nama obat" required maxlength="100">
  <input type="number" name="stok" min="0" value="0" required aria-label="Stok">
  <input name="satuan" placeholder="Satuan" required maxlength="20">
  <button class="btn">Tambah</button>
</form>
<div class="table-wrap"><table id="med-table">
  <thead><tr><th>Cabang</th><th>Obat</th><th>Stok</th><th>Satuan</th><th></th></tr></thead>
  <tbody>
  @foreach($medicines as $m)
    <tr data-id="{{ $m->id }}"><td>{{ $m->branch->kota }}</td><td>{{ $m->nama_obat }}</td>
      <td><input type="number" min="0" value="{{ $m->stok }}" class="stok" aria-label="Stok {{ $m->nama_obat }}"></td><td>{{ $m->satuan }}</td>
      <td><button class="link danger del" type="button">Hapus</button></td></tr>
  @endforeach
  </tbody></table></div>
@endsection
