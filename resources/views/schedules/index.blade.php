@extends('layouts.app')
@section('title', 'Jadwal Dokter')
@section('subtitle', 'Jadwal praktik aktif · '.now()->translatedFormat('d M Y'))
@section('content')
<form method="get" class="card filter row" aria-label="Filter cabang">
  <label class="inline" for="cabang"><b>Cabang</b></label>
  <select name="cabang" id="cabang">
    <option value="">Semua cabang</option>
    @foreach($branches as $b)<option value="{{ $b->id }}" @selected($branchId === $b->id)>{{ $b->nama_branch }}</option>@endforeach
  </select>
  <button class="btn">Terapkan</button>
</form>

@forelse($groups as $slots)
  @php $doc = $slots->first()->doctor; $initials = collect(explode(' ', preg_replace('/^dr\.?\s*/i', '', $doc->nama_dokter)))->take(2)->map(fn($w)=>mb_strtoupper(mb_substr($w,0,1)))->join(''); @endphp
  <article class="card doc">
    <header class="doc-head">
      <span class="avatar lg" aria-hidden="true">{{ $initials }}</span>
      <div><h2>{{ $doc->nama_dokter }}</h2><p class="muted">{{ $doc->specialty->nama_spesialisasi }} · {{ $slots->first()->branch->nama_branch }}</p></div>
    </header>
    <ul class="slots">
      @foreach($slots as $s)
        @php $sisa = max(0, $s->kuota - $s->terpakai); @endphp
        <li class="slot">
          <div><b>{{ $s->tanggal->translatedFormat('D, d M Y') }}</b><small>{{ substr($s->jam_mulai, 0, 5) }}–{{ substr($s->jam_selesai, 0, 5) }} · sisa kuota {{ $sisa }}</small></div>
          @if($canRegister)
            <form method="post" action="{{ route('registrations.store') }}">@csrf
              <input type="hidden" name="schedule_id" value="{{ $s->id }}">
              <button class="btn {{ $sisa ? '' : 'ghost' }}" @disabled(! $sisa)>{{ $sisa ? 'Daftar' : 'Penuh' }}</button>
            </form>
          @else
            <span class="badge" data-state="{{ $sisa ? 'selesai' : 'batal' }}">{{ $sisa ? 'Tersedia' : 'Penuh' }}</span>
          @endif
        </li>
      @endforeach
    </ul>
  </article>
@empty
  <p class="card">Belum ada jadwal aktif untuk cabang ini.</p>
@endforelse
@endsection
