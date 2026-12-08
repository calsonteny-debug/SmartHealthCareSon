@extends('layouts.app')
@section('title', 'Pendaftaran Online')
@section('content')
<section class="card narrow">
  <h2 class="page-h">Pendaftaran Online</h2>
  <form method="post" action="{{ route('registrations.store') }}" id="reg-form">
    @csrf
    @if($patients->isNotEmpty())
      <label>Pasien <select name="patient_id" required><option value="">— pilih —</option>@foreach($patients as $p)<option value="{{ $p->id }}">{{ $p->no_rm }} · {{ $p->nama }}</option>@endforeach</select></label>
    @endif
    <label>Cabang <select id="branch" required><option value="">— pilih cabang —</option>@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->nama_branch }}</option>@endforeach</select></label>
    <label>Dokter <select id="doctor" required disabled><option value="">— pilih cabang dulu —</option></select></label>
    <label>Jadwal <select name="schedule_id" id="schedule" required disabled><option value="">— pilih dokter dulu —</option></select></label>
    <p id="reg-status" class="muted" aria-live="polite"></p>
    <button class="btn">Daftar</button>
  </form>
</section>
@endsection
