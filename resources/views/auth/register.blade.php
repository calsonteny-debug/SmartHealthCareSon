@extends('layouts.app')
@section('title', 'Daftar')
@section('content')
<div class="auth">
  <section class="auth-brand" aria-label="Tentang sistem">
    <a class="logo" href="{{ url('/') }}"><span class="logo-mark"><svg class="ico"><use href="#i-plus"/></svg></span><b>RS Nusantara Medika</b></a>
    <h2>Daftar sebagai pasien</h2>
    <p>Buat akun untuk mendaftar rawat jalan online, melihat jadwal dokter, dan memantau nomor antrean Anda.</p>
  </section>
  <section class="auth-form">
<div class="auth-card wide">
  @include('partials.flash')
  <h1>Daftar Akun Pasien</h1>
  <form method="post" action="{{ url('/register') }}" data-validate novalidate>
    @csrf
    <div class="grid2">
      <label>Nama lengkap <input name="nama" value="{{ old('nama') }}" required maxlength="100"></label>
      <label>NIK (16 digit) <input name="nik" value="{{ old('nik') }}" required inputmode="numeric" pattern="\d{16}" maxlength="16"></label>
      <label>Tanggal lahir <input type="date" name="tgl_lahir" value="{{ old('tgl_lahir') }}" required max="{{ now()->subDay()->toDateString() }}"></label>
      <label>Jenis kelamin <select name="jenis_kelamin" required><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></label>
      <label>No. HP <input name="no_hp" value="{{ old('no_hp') }}" required pattern="(\+62|0)[0-9]{8,13}"></label>
      <label>Email <input type="email" name="email" value="{{ old('email') }}" required></label>
      <label>Username <input name="username" value="{{ old('username') }}" required pattern="[A-Za-z0-9_\-]+" maxlength="40"></label>
      <label>Alamat <input name="alamat" value="{{ old('alamat') }}" required maxlength="255"></label>
      <label>Password (min. 8) <input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
      <label>Ulangi password <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label>
    </div>
    <button class="btn">Daftar</button>
  </form>
</div>
  </section>
</div>
@endsection
