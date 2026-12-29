@extends('admin.layouts.app')

@section('title', 'Secuencia '.$sequence->name)

@push('styles')
<link rel="stylesheet" href="{{ \App\Support\Branding::assetUrl('css/crm-dashboard.css') }}?v=email-seq-3">
@endpush

@section('content')
<div class="crm-dashboard">
    <div class="crm-topbar">
        <div>
            <span class="crm-pill">Campañas email</span>
            <h1 class="crm-hero-title">{{ $sequence->name }}</h1>
            <p class="crm-panel-sub">Estado: {{ $sequence->status }} · {{ $sequence->timezone }}</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.crm.dashboard', ['tab' => 'secuencias']) }}" class="btn btn-outline-dark">Volver al seguimiento</a>
            <a href="{{ route('admin.crm.campaigns.index') }}" class="btn btn-outline-secondary">Campañas email</a>
            @if($crmCanWrite)
                @if($sequence->status === 'draft')
                <form method="post" action="{{ route('admin.crm.email-sequences.activate', $sequence) }}">
                    @csrf
                    <button class="btn btn-dark" type="submit">Activar</button>
                </form>
                @elseif($sequence->status === 'active')
                <form method="post" action="{{ route('admin.crm.email-sequences.pause', $sequence) }}">
                    @csrf
                    <button class="btn btn-outline-dark" type="submit">Pausar secuencia</button>
                </form>
                @elseif($sequence->status === 'paused')
                <form method="post" action="{{ route('admin.crm.email-sequences.resume', $sequence) }}">
                    @csrf
                    <button class="btn btn-dark" type="submit">Reanudar secuencia</button>
                </form>
                @endif
            @endif
        </div>
    </div>

    @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @php $totals = $totals ?? []; @endphp
    <div class="crm-panel p-3 mb-3">
        <h2 class="crm-panel-title">Estadísticas de la secuencia</h2>
        <div class="crm-email-seq-kpis crm-email-seq-kpis--wide mt-2">
            <span>Enviados <strong>{{ $totals['sent'] ?? 0 }}</strong></span>
            <span>Abiertos <strong>{{ $totals['opened'] ?? 0 }}</strong> ({{ $totals['open_rate'] ?? 0 }}%)</span>
            <span>Clics <strong>{{ $totals['clicked'] ?? 0 }}</strong> ({{ $totals['click_rate'] ?? 0 }}%)</span>
            <span>Clics en botón <strong>{{ $totals['cta_clicked'] ?? 0 }}</strong> ({{ $totals['cta_rate'] ?? 0 }}%)</span>
        </div>
    </div>

    <div class="row g-3 mb-3">
        @foreach($sequence->steps as $step)
        @php $kpi = $kpis[$step->step_number] ?? []; @endphp
        <div class="col-md-4">
            <div class="crm-panel p-3">
                <h2 class="crm-panel-title">Fase {{ $step->step_number }}</h2>
                <p class="small text-muted mb-2">{{ $step->scheduled_at?->timezone($sequence->timezone)->format('d/m/Y H:i') }} · {{ $step->subject }}</p>
                <div class="crm-email-seq-kpis">
                    <span>Pendientes <strong>{{ $kpi['pending'] ?? 0 }}</strong></span>
                    <span>Enviados <strong>{{ $kpi['sent'] ?? 0 }}</strong></span>
                    <span>Abiertos <strong>{{ $kpi['opened'] ?? 0 }}</strong></span>
                    <span>Clics <strong>{{ $kpi['clicked'] ?? 0 }}</strong></span>
                    <span>Clics en botón <strong>{{ $kpi['cta_clicked'] ?? 0 }}</strong></span>
                    <span>Omitidos <strong>{{ $kpi['skipped'] ?? 0 }}</strong></span>
                    <span>Fallidos <strong>{{ $kpi['failed'] ?? 0 }}</strong></span>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <div class="crm-panel">
        <div class="crm-toolbar">
            <h2 class="crm-panel-title">Contactos inscritos</h2>
        </div>
        <div class="table-responsive crm-table-wrap">
            <table class="table crm-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Contacto</th>
                        <th>Estado</th>
                        <th>Fase actual</th>
                        <th>Último envío</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sequence->enrollments as $enrollment)
                    <tr>
                        <td>
                            <div class="crm-cell-title">{{ $enrollment->contact?->full_name }}</div>
                            <div class="small text-muted">{{ $enrollment->contact?->email }}</div>
                        </td>
                        <td>{{ $enrollment->status }}</td>
                        <td>{{ $enrollment->current_step }}</td>
                        <td>{{ $enrollment->last_sent_at?->timezone($sequence->timezone)->format('d/m/Y H:i') ?: '—' }}</td>
                        <td>
                            @if($crmCanWrite && $enrollment->status === 'active')
                            <form method="post" action="{{ route('admin.crm.email-sequences.enrollments.remove', [$sequence, $enrollment]) }}">
                                @csrf
                                <button class="btn btn-sm btn-outline-dark" type="submit">Retirar contacto</button>
                            </form>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="crm-empty">No hay contactos inscritos.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
