@extends('layouts.app')
@section('title', 'Rekam Medis')
@section('content')
<h2 class="page-h">Rekam Medis Pasien</h2>
@forelse($registrations as $r)
<details class="card">
  <summary>{{ $r->queue?->nomor_antrean }} · {{ $r->patient->nama }} ({{ $r->patient->no_rm }})</summary>
  <form method="post" action="{{ route('records.store', $r) }}" data-validate novalidate>@csrf
    <label>Diagnosis <textarea name="diagnosis" required maxlength="2000"></textarea></label>
    <label>Tindakan <textarea name="tindakan" maxlength="2000"></textarea></label>
    <label>Catatan <textarea name="catatan" maxlength="2000"></textarea></label>
    <fieldset><legend>Resep (opsional)</legend>
      <div class="row">
        <select name="items[0][medicine_id]"><option value="">— obat —</option>@foreach($medicines as $m)<option value="{{ $m->id }}">{{ $m->nama_obat }} (stok {{ $m->stok }})</option>@endforeach</select>
        <input type="number" name="items[0][jumlah]" min="1" placeholder="Jumlah"><input name="items[0][dosis]" placeholder="Dosis, mis. 3x1">
      </div></fieldset>
    <button class="btn">Simpan &amp; selesaikan</button>
  </form>
</details>
@empty <p>Tidak ada pasien menunggu.</p> @endforelse
@endsection
