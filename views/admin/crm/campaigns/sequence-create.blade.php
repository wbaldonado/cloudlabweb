@extends('admin.layouts.app')

@section('title', 'Nueva secuencia - Campañas email')

@push('styles')
<link rel="stylesheet" href="{{ \App\Support\Branding::assetUrl('css/crm-dashboard.css') }}?v=email-seq-4">
@endpush

@section('content')
@php
    $defaultCtaUrl = $defaultCtaUrl ?? 'https://cloudlablatam.tech/es#contacto';
    $defaultCtaLabel = $defaultCtaLabel ?? 'Consulta gratuita';
@endphp
<div class="mb-4">
    <a href="{{ route('admin.crm.campaigns.index') }}" class="text-decoration-none">&larr; Campañas email</a>
    <h1 class="h3 mt-2">Nueva secuencia en 3 fases</h1>
    <p class="text-muted mb-0">Puedes insertar imágenes y un botón en cada correo. El seguimiento de aperturas y clics queda en el dashboard del CRM.</p>
</div>

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif

<form method="POST" action="{{ route('admin.crm.email-sequences.store') }}" class="card shadow-sm" id="crmEmailSequenceForm" data-email-media="{{ route('admin.crm.email.media') }}">
    @csrf
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-5">
                <label class="form-label">Nombre de la secuencia</label>
                <input type="text" class="form-control" name="name" value="{{ old('name') }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Zona horaria</label>
                <select class="form-select" name="timezone">
                    <option value="America/Bogota" selected>America/Bogota</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Destinatarios</label>
                <select class="form-select" name="recipient_mode" id="crmEmailSeqMode">
                    <option value="test" @selected(old('recipient_mode', 'test') === 'test')>Solo contactos de prueba</option>
                    <option value="stage" @selected(old('recipient_mode') === 'stage')>Filtrar por estado</option>
                    <option value="manual" @selected(old('recipient_mode') === 'manual')>Selección manual</option>
                </select>
            </div>
        </div>
        <div class="row g-3 mt-1 d-none" id="crmEmailSeqStageWrap">
            <div class="col-md-4">
                <label class="form-label">Estado del contacto</label>
                <select class="form-select" name="stage" id="crmEmailSeqStage">
                    @foreach($stages as $value => $label)
                    <option value="{{ $value }}" @selected(old('stage') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="crm-email-seq-contacts mt-3" id="crmEmailSeqContacts">
            <p class="small text-muted mb-2" id="crmEmailSeqNamePreview">El saludo del cuerpo usa el nombre de los contactos incluidos.</p>
            @foreach($contactsList as $contact)
            <label class="form-check">
                <input class="form-check-input" type="checkbox" name="contact_ids[]" value="{{ $contact->id }}"
                    data-first="{{ $contact->first_name }}"
                    data-name="{{ $contact->full_name }}"
                    data-company="{{ $contact->company?->name }}"
                    data-email="{{ $contact->email }}"
                    data-stage="{{ $contact->lifecycle_stage }}"
                    data-test="{{ $contact->is_test ? '1' : '0' }}"
                    @checked(collect(old('contact_ids', []))->contains($contact->id))>
                {{ $contact->full_name }} · {{ $contact->email }}
                @if($contact->company?->name)<span class="text-muted">· {{ $contact->company->name }}</span>@endif
                @if($contact->is_test)<span class="text-muted">(prueba)</span>@endif
            </label>
            @endforeach
        </div>

        @foreach([1 => 'Fase 1 · Presentación', 2 => 'Fase 2 · Seguimiento', 3 => 'Fase 3 · Cierre'] as $number => $label)
        @php
            $phaseBody = old('steps.'.$number.'.body_html', $number === 1 ? '<p>Hola {{nombre}},</p><p></p>' : '<p>Hola {{nombre}},</p><p></p>');
        @endphp
        <div class="crm-email-seq-phase mt-3" data-seq-phase="{{ $number }}">
            <h2 class="h6">{{ $label }}</h2>
            <div class="row g-2">
                <div class="col-md-4">
                    <input type="datetime-local" class="form-control" name="steps[{{ $number }}][scheduled_at]" value="{{ old('steps.'.$number.'.scheduled_at') }}" required>
                </div>
                <div class="col-md-8">
                    <input type="text" class="form-control" name="steps[{{ $number }}][subject]" value="{{ old('steps.'.$number.'.subject') }}" placeholder="Asunto. Variables: @{{nombre}}, @{{empresa}}, @{{cargo}}" required>
                </div>
            </div>
            <div class="crm-email-toolbar mt-2" role="toolbar" aria-label="Formato de la fase {{ $number }}">
                <button type="button" class="btn btn-sm btn-outline-dark" data-seq-cmd="bold" title="Negrita"><i class="bi bi-type-bold"></i></button>
                <button type="button" class="btn btn-sm btn-outline-dark" data-seq-cmd="italic" title="Cursiva"><i class="bi bi-type-italic"></i></button>
                <button type="button" class="btn btn-sm btn-outline-dark" data-seq-cmd="underline" title="Subrayado"><i class="bi bi-type-underline"></i></button>
                <button type="button" class="btn btn-sm btn-outline-dark" data-seq-cmd="insertUnorderedList" title="Lista"><i class="bi bi-list-ul"></i></button>
                <button type="button" class="btn btn-sm btn-outline-dark" data-seq-cmd="createLink" title="Enlace"><i class="bi bi-link-45deg"></i></button>
                <button type="button" class="btn btn-sm btn-outline-dark" data-seq-cmd="image" title="Insertar imagen"><i class="bi bi-image"></i> Imagen</button>
            </div>
            <div class="crm-email-editor" data-seq-editor="{{ $number }}" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Cuerpo de la fase {{ $number }}">{!! \App\Support\CrmHtml::sanitizeEmail($phaseBody) !!}</div>
            <textarea class="d-none" name="steps[{{ $number }}][body_html]" data-seq-body="{{ $number }}" required>{{ $phaseBody }}</textarea>
            <input type="file" class="d-none" data-seq-image="{{ $number }}" accept="image/jpeg,image/png,image/gif,image/webp">
            <div class="form-text">El saludo toma el nombre del contacto seleccionado. También puedes usar <code>@{{nombre}}</code>, <code>@{{empresa}}</code> y <code>@{{cargo}}</code>.</div>
            <div class="small text-muted" data-seq-status="{{ $number }}" role="status"></div>
            <div class="row g-2 mt-2">
                <div class="col-md-5">
                    <label class="form-label">Texto del botón</label>
                    <input type="text" class="form-control" name="steps[{{ $number }}][cta_label]" value="{{ old('steps.'.$number.'.cta_label', $defaultCtaLabel) }}" maxlength="120">
                </div>
                <div class="col-md-7">
                    <label class="form-label">URL del botón (se trackea el clic)</label>
                    <input type="url" class="form-control" name="steps[{{ $number }}][cta_url]" value="{{ old('steps.'.$number.'.cta_url', $defaultCtaUrl) }}" maxlength="500">
                </div>
            </div>
            @if($number > 1)
            <div class="d-flex flex-wrap gap-3 mt-2">
                <label class="form-check"><input class="form-check-input" type="checkbox" name="steps[{{ $number }}][stop_if_replied]" value="1" checked> No enviar si ya respondió</label>
                @if($number === 3)
                <label class="form-check"><input class="form-check-input" type="checkbox" name="steps[{{ $number }}][stop_if_clicked]" value="1"> No enviar si ya hizo clic</label>
                @endif
                <label class="form-check"><input class="form-check-input" type="checkbox" name="steps[{{ $number }}][reply_in_same_thread]" value="1"> Responder en el mismo hilo</label>
            </div>
            @endif
        </div>
        @endforeach
    </div>
    <div class="card-footer d-flex gap-2">
        <button type="submit" class="btn btn-outline-dark" name="activate" value="0">Guardar borrador</button>
        <button type="submit" class="btn btn-dark" name="activate" value="1">Crear y activar</button>
        <a href="{{ route('admin.crm.campaigns.index') }}" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>
@endsection

@push('scripts')
<script src="{{ \App\Support\Branding::assetUrl('js/crm-email-sequence.js') }}?v=email-seq-4"></script>
@endpush
