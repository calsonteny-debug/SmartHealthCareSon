<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  @auth<meta name="api-token" content="{{ session('api_token') }}">@endauth
  <title>@yield('title', 'Dashboard') · Smart Healthcare</title>
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
  <link rel="stylesheet" href="{{ asset('css/modules.css') }}">
  <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
@include('partials.icons')
<a class="skip" href="#main">Lewati ke konten</a>
@guest
  @yield('content')
@else
@php
  $u = auth()->user(); $r = $u->role->nama_role;
  $portal = ['pasien'=>'Portal Pasien','dokter'=>'Portal Dokter','administrasi'=>'Portal Admin RS','admin'=>'Portal Admin RS','farmasi'=>'Portal Farmasi','manajemen'=>'Portal Manajemen'][$r] ?? 'Portal';
  $initials = collect(explode(' ', trim($u->nama_lengkap)))->take(2)->map(fn($w)=>mb_strtoupper(mb_substr($w,0,1)))->join('');
  $menu = $r === 'pasien' ? [
    ['dashboard','home','Beranda',true,'dashboard'],
    ['registrations.create','plus','Pendaftaran Online',true,'registrations.*'],
    ['schedules.index','calendar','Jadwal Dokter',true,'schedules.*'],
    ['queues.index','ticket','Antrean & Status',true,'queues.*'],
  ] : [
    ['dashboard','home','Beranda',true,'dashboard'],
    ['registrations.index','clip','Pendaftaran',in_array($r,['pasien','administrasi','admin']),'registrations.*'],
    ['patients.index','users','Data Pasien',in_array($r,['administrasi','admin']),'patients.*'],
    ['payments.index','card','Pembayaran',in_array($r,['administrasi','admin']),'payments.*'],
    ['queues.doctor','ticket','Antrean Pasien',$r==='dokter','queues.doctor'],
    ['doctor.schedule','calendar','Jadwal Praktik',$r==='dokter','doctor.schedule'],
    ['doctor.patients','users','Daftar Pasien',$r==='dokter','doctor.patients'],
    ['queues.admin','ticket','Manajemen Antrean',$r==='admin','queues.admin'],
    ['admin.schedules','calendar','Jadwal Dokter',$r==='admin','admin.schedules*'],
    ['admin.branches','building','Data Cabang',$r==='admin','admin.branches'],
    ['reports.index','chart','Laporan',in_array($r,['admin','manajemen']),'reports.*'],
    ['records.index','heart','Rekam Medis',$r==='dokter','records.*'],
    ['pharmacy.prescriptions','clip','Resep Masuk',in_array($r,['farmasi','admin']),'pharmacy.prescriptions'],
    ['medicines.index','pill',$r==='farmasi'?'Stok Obat':'Data Obat',in_array($r,['farmasi','admin']),'medicines.*'],
    ['pharmacy.dispensed','check','Pengeluaran Obat',in_array($r,['farmasi','admin']),'pharmacy.dispensed'],
  ];
@endphp
<div class="shell{{ $r === 'pasien' ? ' theme-light' : '' }}">
  <aside class="sidebar" id="sidebar" aria-label="Sidebar">
    <a class="logo" href="{{ route('dashboard') }}">
      <span class="logo-mark"><svg class="ico"><use href="#i-plus"/></svg></span>
      <span><b>RS Nusantara Medika</b><small>Smart Healthcare</small></span>
    </a>
    <div class="portal">{{ $portal }}</div>
    <nav id="nav" aria-label="Navigasi utama">
      @foreach($menu as [$route,$icon,$label,$show,$pat])
        @if($show)<a href="{{ route($route) }}" @if(request()->routeIs($pat)) aria-current="page" @endif><svg class="ico"><use href="#i-{{ $icon }}"/></svg>{{ $label }}</a>@endif
      @endforeach
    </nav>
    <div class="spacer"></div>
    <div class="usercard"><span class="avatar" aria-hidden="true">{{ $initials }}</span><span><b>{{ $u->nama_lengkap }}</b><small>{{ $u->role->deskripsi }}</small></span></div>
    <form class="logout" method="post" action="{{ route('logout') }}">@csrf<button><svg class="ico"><use href="#i-logout"/></svg>Keluar</button></form>
  </aside>
  <div class="main-col">
    <header class="topbar">
      <div class="row" style="flex-wrap:nowrap">
        <button class="nav-toggle" aria-expanded="false" aria-controls="sidebar" aria-label="Buka menu"><svg class="ico"><use href="#i-menu"/></svg></button>
        <div><h1>@yield('title', 'Dashboard')</h1><p>@yield('subtitle', 'RS Nusantara Medika · '.now()->translatedFormat('d M Y'))</p></div>
      </div>
      <div class="top-actions"><span class="chip hide-sm"><svg class="ico" style="width:18px;height:18px"><use href="#i-building"/></svg>{{ $u->branch?->kota ?? 'Semua Cabang' }}</span></div>
    </header>
    <main id="main">
      @include('partials.flash')
      @yield('content')
    </main>
  </div>
</div>
@endguest
<div id="toast" class="toast" role="status" aria-live="polite" hidden></div>
</body>
</html>
