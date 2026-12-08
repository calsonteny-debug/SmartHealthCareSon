@extends('layouts.app')
@section('title', 'Form Pasien')
@section('content')
<section class="card narrow">
  <h2 class="page-h">{{ $patient->exists ? 'Ubah' : 'Tambah' }} Pasien</h2>
  <form method="post" action="{{ $patient->exists ? route('patients.update', $patient) : route('patients.store') }}" data-validate novalidate>
    @csrf @if($patient->exists) @method('PUT') @endif
    <label>Nama <input name="nama" value="{{ old('nama', $patient->nama) }}" required maxlength="100"></label>
    <label>NIK <input name="nik" value="{{ old('nik', $patient->nik) }}" required inputmode="numeric" pattern="\d{16}" maxlength="16"></label>
    <label>Tanggal lahir <input type="date" name="tgl_lahir" value="{{ old('tgl_lahir', optional($patient->tgl_lahir)->toDateString()) }}" required></label>
    <label>Jenis kelamin <select name="jenis_kelamin">@foreach(['L'=>'Laki-laki','P'=>'Perempuan'] as $k=>$v)<option value="{{ $k }}" @selected(old('jenis_kelamin', $patient->jenis_kelamin)===$k)>{{ $v }}</option>@endforeach</select></label>
    <label>Alamat <input name="alamat" value="{{ old('alamat', $patient->alamat) }}" required maxlength="255"></label>
    <label>No. HP <input name="no_hp" value="{{ old('no_hp', $patient->no_hp) }}" required pattern="(\+62|0)[0-9]{8,13}"></label>
    <button class="btn">Simpan</button>
  </form>
</section>
@endsection
