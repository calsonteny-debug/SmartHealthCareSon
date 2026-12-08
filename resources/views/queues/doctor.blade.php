@extends('layouts.app')
@section('title', 'Antrean Pasien')
@section('subtitle', 'Antrean hari ini dan 14 hari mendatang')
@section('content')
<h2 class="page-h">Antrean Pasien Hari Ini</h2>
<div class="table-wrap">
  <table class="queue-doctor-table">
    <thead><tr><th>Antrean</th><th>Pasien</th><th>Jadwal</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
      @forelse($todayQueues as $queue)
        @php($status = $queue->effectiveStatus())
        <tr>
          <td><strong>{{ $queue->nomor_antrean }}</strong></td>
          <td>{{ $queue->registration->patient->nama }}<br><small>{{ $queue->registration->patient->no_rm }}</small></td>
          <td>{{ substr($queue->registration->schedule->jam_mulai, 0, 5) }}–{{ substr($queue->registration->schedule->jam_selesai, 0, 5) }}</td>
          <td><span class="badge" data-state="{{ $status }}">{{ $queue->statusLabel() }}</span></td>
          <td class="queue-actions-cell">
            @if($status === \App\Enums\QueueStatus::Menunggu->value)
              <div class="queue-actions">
                <form method="post" action="{{ route('queues.update', $queue) }}">@csrf @method('patch')
                  <input type="hidden" name="status" value="{{ \App\Enums\QueueStatus::Dipanggil->value }}"><button class="btn">Panggil</button>
                </form>
                <form method="post" action="{{ route('queues.update', $queue) }}">@csrf @method('patch')
                  <input type="hidden" name="status" value="{{ \App\Enums\QueueStatus::BelumDilayani->value }}"><button class="btn ghost">Belum dilayani</button>
                </form>
                <form method="post" action="{{ route('queues.update', $queue) }}">@csrf @method('patch')
                  <input type="hidden" name="status" value="{{ \App\Enums\QueueStatus::Dibatalkan->value }}"><button class="btn ghost">Batalkan</button>
                </form>
              </div>
            @elseif($status === \App\Enums\QueueStatus::Dipanggil->value)
              <div class="queue-actions">
                <form method="post" action="{{ route('queues.update', $queue) }}">@csrf @method('patch')
                  <input type="hidden" name="status" value="{{ \App\Enums\QueueStatus::SedangDiperiksa->value }}"><button class="btn">Mulai periksa</button>
                </form>
                <form method="post" action="{{ route('queues.update', $queue) }}">@csrf @method('patch')
                  <input type="hidden" name="status" value="{{ \App\Enums\QueueStatus::BelumDilayani->value }}"><button class="btn ghost">Belum dilayani</button>
                </form>
                <form method="post" action="{{ route('queues.update', $queue) }}">@csrf @method('patch')
                  <input type="hidden" name="status" value="{{ \App\Enums\QueueStatus::Dibatalkan->value }}"><button class="btn ghost">Batalkan</button>
                </form>
              </div>
            @elseif($status === \App\Enums\QueueStatus::SedangDiperiksa->value)
              <div class="queue-actions">
                <form method="post" action="{{ route('queues.update', $queue) }}">@csrf @method('patch')
                  <input type="hidden" name="status" value="{{ \App\Enums\QueueStatus::Selesai->value }}"><button class="btn">Selesai</button>
                </form>
              </div>
            @else
              <span class="muted">—</span>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="5">Tidak ada antrean hari ini.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>

<section class="card">
  <h2>Antrean mendatang <small class="muted">(maksimal {{ $upcomingDays }} hari ke depan)</small></h2>
  @forelse($upcomingQueues as $date => $dayQueues)
    <details class="queue-day" @if($loop->first) open @endif>
      <summary>
        <strong>{{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('l, d M Y') }}</strong>
        <span>{{ $dayQueues->count() }} antrean</span>
      </summary>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Jam</th><th>Antrean</th><th>Pasien</th><th>Status</th></tr></thead>
          <tbody>
            @foreach($dayQueues as $queue)
              <tr>
                <td>{{ substr($queue->registration->schedule->jam_mulai, 0, 5) }}</td>
                <td><strong>{{ $queue->nomor_antrean }}</strong></td>
                <td>{{ $queue->registration->patient->nama }}</td>
                <td><span class="badge" data-state="{{ $queue->effectiveStatus() }}">{{ $queue->statusLabel() }}</span></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </details>
  @empty
    <p class="muted">Belum ada antrean mendatang dalam {{ $upcomingDays }} hari ke depan.</p>
  @endforelse
</section>
@endsection
