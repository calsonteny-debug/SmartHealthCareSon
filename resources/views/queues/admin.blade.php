@extends('layouts.app')
@section('title', 'Manajemen Antrean')
@section('subtitle', 'Riwayat seluruh antrean dan perubahan status')
@section('content')
<h2 class="page-h">Manajemen Antrean</h2>
<form class="card queue-filter" method="get" action="{{ route('queues.admin') }}">
  <label>Dari tanggal<input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
  <label>Sampai tanggal<input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
  <label>Cabang
    <select name="branch_id"><option value="">Semua cabang</option>
      @foreach($branches as $branch)<option value="{{ $branch->id }}" @selected(($filters['branch_id'] ?? '') == $branch->id)>{{ $branch->nama_branch }}</option>@endforeach
    </select>
  </label>
  <label>Dokter
    <select name="doctor_id"><option value="">Semua dokter</option>
      @foreach($doctors as $doctor)<option value="{{ $doctor->id }}" @selected(($filters['doctor_id'] ?? '') == $doctor->id)>{{ $doctor->nama_dokter }}</option>@endforeach
    </select>
  </label>
  <label>Status
    <select name="status"><option value="">Semua status</option>
      @foreach($statuses as $status)<option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>@endforeach
    </select>
  </label>
  <label>Cari pasien / nomor antrean<input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100"></label>
  <div class="queue-filter-actions"><button class="btn">Terapkan filter</button><a class="btn ghost" href="{{ route('queues.admin') }}">Reset</a></div>
</form>
<div class="table-wrap">
  <table class="queue-admin-table">
    <thead><tr><th>Tanggal / Jam</th><th>Antrean</th><th>Pasien</th><th>Dokter</th><th>Cabang</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
      @forelse($queues as $queue)
        <tr>
          <td>{{ $queue->registration->schedule->tanggal->translatedFormat('d M Y') }}<br><small>{{ substr($queue->registration->schedule->jam_mulai, 0, 5) }}</small></td>
          <td><strong>{{ $queue->nomor_antrean }}</strong></td>
          <td>{{ $queue->registration->patient->nama }}</td>
          <td>{{ $queue->registration->schedule->doctor->nama_dokter }}</td>
          <td>{{ $queue->registration->branch->kota }}</td>
          <td><span class="badge" data-state="{{ $queue->effectiveStatus() }}">{{ $queue->statusLabel() }}</span></td>
          <td class="queue-admin-actions">
            <a class="btn ghost" href="{{ route('queues.show', $queue) }}">Detail / riwayat</a>
            @if($queue->availableTransitions(true))
              <form method="post" action="{{ route('queues.admin.update', $queue) }}" class="queue-admin-status">@csrf @method('patch')
                <select name="status" aria-label="Status baru untuk {{ $queue->nomor_antrean }}">
                  @foreach($queue->availableTransitions(true) as $nextStatus)
                    <option value="{{ $nextStatus }}">{{ \App\Enums\QueueStatus::from($nextStatus)->label() }}</option>
                  @endforeach
                </select>
                <button class="btn">Simpan</button>
              </form>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="7">Tidak ada antrean yang cocok dengan filter.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
{{ $queues->links() }}
@endsection
