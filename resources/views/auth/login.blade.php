@extends('layouts.app')
@section('title', 'Masuk')
@section('content')
<div class="auth">
  <section class="auth-brand" aria-label="Tentang sistem">
    <a class="logo" href="{{ url('/') }}"><span class="logo-mark"><svg class="ico"><use href="#i-plus"/></svg></span><b>RS Nusantara Medika</b></a>
    <h2>Smart Healthcare Integrated Management System</h2>
    <p>Satu sistem untuk pendaftaran, antrean, rekam medis, farmasi, dan pembayaran di seluruh cabang.</p>
    <ul class="checks">
      <li><svg class="ico"><use href="#i-check"/></svg>Pendaftaran online &amp; nomor antrean</li>
      <li><svg class="ico"><use href="#i-check"/></svg>Rekam medis elektronik terintegrasi</li>
      <li><svg class="ico"><use href="#i-check"/></svg>Pembayaran + simulasi klaim BPJS</li>
      <li><svg class="ico"><use href="#i-check"/></svg>3 cabang: Surabaya, Sidoarjo, Mojokerto</li>
    </ul>
  </section>
  <section class="auth-form">
    <div class="auth-card">
      @include('partials.flash')
      <h1>Masuk ke Akun Anda</h1>
      <p class="muted" style="margin-top:0">Gunakan username dan password yang terdaftar.</p>
      <form method="post" action="{{ url('/login') }}" novalidate>
        @csrf
        <label>Username <input name="username" value="{{ old('username') }}" required autocomplete="username" autofocus placeholder="mis. budi.santoso"></label>
        <label>Password <input type="password" name="password" required autocomplete="current-password" placeholder="••••••••"></label>
        <label class="inline"><input type="checkbox" name="remember" value="1">&nbsp;Ingat saya</label>
        <button class="btn block">Masuk <svg class="ico" style="width:18px;height:18px"><use href="#i-arrow"/></svg></button>
      </form>
      @if(app()->environment('local','testing'))
      <div class="divider">atau demo cepat, masuk sebagai</div>
      <div class="demo" data-demo>
        @foreach([['pasien','user','Pasien','Daftar & antrean'],['dokter1','heart','Dokter','Jadwal & rekam medis'],['admin','chart','Admin RS','Data & laporan'],['farmasi','pill','Farmasi','Obat & resep']] as [$un,$ic,$t,$s])
          <button type="button" data-user="{{ $un }}"><span class="stat-ico"><svg class="ico"><use href="#i-{{ $ic }}"/></svg></span><span><b>{{ $t }}</b><small>{{ $s }}</small></span></button>
        @endforeach
      </div>
      @endif
      <p style="margin-bottom:0">Pasien baru? <a href="{{ route('register') }}">Daftar akun</a></p>
    </div>
  </section>
</div>
@endsection
