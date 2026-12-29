{{-- Contact modal --}}
<div class="modal fade" id="contactModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="contactModalTitle">Nuevo contacto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="crmContactForm" method="POST" action="{{ route('admin.crm.contacts.store') }}">
                @csrf
                <div class="modal-body">@include('admin.crm._contact-form')</div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-dark">Guardar contacto</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Company modal --}}
<div class="modal fade" id="companyModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="companyModalTitle">Nueva empresa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="crmCompanyForm" method="POST" action="{{ route('admin.crm.companies.store') }}">
                @csrf
                <div class="modal-body">@include('admin.crm._company-form')</div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-dark">Guardar empresa</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Deal modal --}}
<div class="modal fade" id="dealModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="dealModalTitle">Nueva oportunidad</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="crmDealForm" method="POST" action="{{ route('admin.crm.deals.store') }}">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Título *</label>
                            <input type="text" name="title" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Monto</label>
                            <input type="number" name="amount" class="form-control" min="0" step="0.01" value="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Moneda</label>
                            <select name="currency" class="form-select">
                                <option value="USD">USD</option>
                                <option value="COP">COP</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Probabilidad (%)</label>
                            <input type="number" name="probability" class="form-control" min="0" max="100" value="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Etapa *</label>
                            <select name="stage" class="form-select" required>
                                <option value="prospecting">Nuevo</option>
                                <option value="qualified">Calificado</option>
                                <option value="proposal">Propuesta</option>
                                <option value="negotiation">Negociación</option>
                                <option value="won">Ganado</option>
                                <option value="lost">Perdido</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Motivo de pérdida</label>
                            <input type="text" name="lost_reason" class="form-control" maxlength="255" placeholder="Obligatorio si está perdida">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Responsable</label>
                            <select name="owner_id" class="form-select">
                                <option value="">Sin asignar</option>
                                @foreach($users as $user)
                                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Fecha cierre estimada</label>
                            <input type="date" name="expected_close_date" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">TRM usada (COP por USD)</label>
                            <input type="number" name="exchange_rate_snapshot" class="form-control" min="0" step="0.0001" placeholder="Se guarda al marcar Ganado">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Referencia de factura</label>
                            <input type="text" name="external_invoice_ref" class="form-control" maxlength="255">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Empresa</label>
                            <select name="company_id" class="form-select">
                                <option value="">—</option>
                                @foreach($companiesList as $company)
                                    <option value="{{ $company->id }}">{{ $company->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Contacto</label>
                            <select name="contact_id" class="form-select">
                                <option value="">—</option>
                                @foreach($contactsList as $contact)
                                    <option value="{{ $contact->id }}">{{ $contact->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Descripción</label>
                            <textarea name="description" class="form-control" rows="3"></textarea>
                        </div>
                    </div>
                    <div id="crmDealFormErrors" class="alert alert-danger mt-3 d-none"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-dark">Guardar oportunidad</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Quote modal --}}
<div class="modal fade" id="quoteModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="quoteModalTitle">Cotización</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="quoteExisting" class="mb-3"></div>
                <form id="crmQuoteForm">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Moneda</label>
                            <select name="currency" id="crmQuoteCurrency" class="form-select">
                                <option value="USD">USD</option>
                                <option value="COP">COP</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Descuento</label>
                            <input type="number" name="discount_total" class="form-control" min="0" step="0.01" value="0">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Impuesto (0-1)</label>
                            <input type="number" name="tax_rate" id="crmQuoteTaxRate" class="form-control" min="0" max="1" step="0.01" value="0">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Ítem *</label>
                            <input type="text" name="item_description" id="crmQuoteDescription" class="form-control" placeholder="Implementación Power Platform / Auditoría Cloud" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Cantidad</label>
                            <input type="number" name="quantity" class="form-control" min="0.01" step="0.01" value="1">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Precio unitario</label>
                            <input type="number" name="unit_price" class="form-control" min="0" step="0.01" value="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">TRM usada</label>
                            <input type="number" name="exchange_rate_snapshot" class="form-control" min="0" step="0.0001" placeholder="1 para USD">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Referencia de factura</label>
                            <input type="text" name="external_invoice_ref" class="form-control" maxlength="255">
                        </div>
                    </div>
                    <div id="crmQuoteFormErrors" class="alert alert-danger mt-3 d-none"></div>
                    <div id="crmQuoteFormResult" class="alert alert-success mt-3 d-none"></div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-dark" id="crmQuoteSubmit">Crear cotización</button>
            </div>
        </div>
    </div>
</div>

{{-- Lost reason --}}
<div class="modal fade" id="lostReasonModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Motivo de pérdida</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="text" id="crmLostReasonInput" class="form-control" maxlength="255" placeholder="Ej. presupuesto, competencia, sin respuesta">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-dark" id="crmLostReasonConfirm">Marcar perdido</button>
            </div>
        </div>
    </div>
</div>

{{-- Activity modal --}}
<div class="modal fade" id="activityModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="activityModalTitle">Nueva actividad</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="crmActivityForm" method="POST" action="{{ route('admin.crm.activities.store') }}">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Título *</label>
                            <input type="text" name="title" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tipo *</label>
                            <select name="type" class="form-select" required>
                                <option value="task">Tarea</option>
                                <option value="email">Correo</option>
                                <option value="meeting">Reunión</option>
                                <option value="call">Llamada</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Estado *</label>
                            <select name="status" class="form-select" required>
                                <option value="not_started">No iniciada</option>
                                <option value="in_progress">En progreso</option>
                                <option value="blocked">Bloqueada</option>
                                <option value="completed">Completada</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Fecha</label>
                            <input type="date" name="due_date" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Empresa</label>
                            <select name="company_id" class="form-select">
                                <option value="">—</option>
                                @foreach($companiesList as $company)
                                    <option value="{{ $company->id }}">{{ $company->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Contacto</label>
                            <select name="contact_id" class="form-select">
                                <option value="">—</option>
                                @foreach($contactsList as $contact)
                                    <option value="{{ $contact->id }}">{{ $contact->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Notas</label>
                            <textarea name="notes" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                    <div id="crmActivityFormErrors" class="alert alert-danger mt-3 d-none"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-dark">Guardar actividad</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- CSV import --}}
<div class="modal fade" id="crmImportModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Importar CSV</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="crmImportForm" method="POST" action="{{ route('admin.crm.import.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <p class="text-muted small mb-3">
                        Sube un CSV (máx. ~15&nbsp;MB / 25.000 filas, UTF-8). Compatible con la plantilla CRM y con
                        exportaciones de <strong>Cámara de Comercio</strong> (RAZON SOCIAL, NIT, DIR-COMERCIAL, etc.).
                        Empresas: se actualizan por nombre. Contactos: primero ves una vista previa con duplicados y luego confirmas.
                    </p>
                    <div class="mb-3">
                        <label class="form-label">Tipo de importación *</label>
                        <select name="type" id="crmImportType" class="form-select" required>
                            <option value="companies">Empresas (incl. Cámara de Comercio)</option>
                            <option value="contacts">Contactos</option>
                        </select>
                    </div>
                    <div class="form-check mb-3" id="crmImportWithContactsWrap">
                        <input class="form-check-input" type="checkbox" value="1" id="crmImportWithContacts" name="with_contacts">
                        <label class="form-check-label" for="crmImportWithContacts">
                            También crear contactos (email comercial / representante legal)
                        </label>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Archivo CSV *</label>
                        <input type="file" name="csv_file" id="crmImportFile" class="form-control" accept=".csv,text/csv,text/plain" required>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.crm.import.template', 'contacts') }}">
                            <i class="bi bi-download"></i> Plantilla contactos
                        </a>
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.crm.import.template', 'companies') }}">
                            <i class="bi bi-download"></i> Plantilla empresas
                        </a>
                    </div>
                    <div id="crmImportPreview" class="crm-import-preview d-none">
                        <div class="crm-import-preview-summary" id="crmImportPreviewSummary"></div>
                        <div class="mb-3">
                            <label class="form-label" for="crmImportDuplicateAction">Duplicados en el CRM</label>
                            <select id="crmImportDuplicateAction" class="form-select">
                                <option value="skip">Omitir duplicados</option>
                                <option value="update_empty">Actualizar campos vacíos</option>
                            </select>
                        </div>
                        <ul class="crm-import-preview-list" id="crmImportPreviewList"></ul>
                    </div>
                    <input type="hidden" id="crmImportToken" value="">
                    <div id="crmImportFormErrors" class="alert alert-danger d-none"></div>
                    <div id="crmImportFormResult" class="alert alert-success d-none"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-dark" id="crmImportSubmit">
                        <i class="bi bi-upload"></i> Importar
                    </button>
                    <button type="button" class="btn btn-dark d-none" id="crmImportCommit">
                        Confirmar importación
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Send email to contact --}}
<div class="modal fade" id="emailModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="emailModalTitle">Enviar correo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="crmEmailForm">
                @csrf
                <div class="modal-body">
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label" for="crmEmailContactName">Contacto</label>
                            <input type="text" id="crmEmailContactName" class="form-control" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="crmEmailCompany">Empresa</label>
                            <input type="text" id="crmEmailCompany" class="form-control" readonly>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="crmEmailTo">Para</label>
                            <input type="text" id="crmEmailTo" class="form-control" readonly>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="form-label">Insertar datos del contacto</div>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-sm btn-outline-dark" data-crm-email-insert="name">Nombre</button>
                            <button type="button" class="btn btn-sm btn-outline-dark" data-crm-email-insert="first_name">Nombre de pila</button>
                            <button type="button" class="btn btn-sm btn-outline-dark" data-crm-email-insert="company">Empresa</button>
                            <button type="button" class="btn btn-sm btn-outline-dark" data-crm-email-insert="email">Email</button>
                        </div>
                        <div class="form-text">Estos datos salen de la ficha del contacto. No hace falta escribirlos a mano.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="crmEmailTemplateSelect">Plantilla</label>
                        <div class="d-flex flex-wrap gap-2">
                            <select id="crmEmailTemplateSelect" class="form-select" aria-label="Plantilla guardada">
                                <option value="">Sin plantilla</option>
                            </select>
                            <button type="button" class="btn btn-outline-dark" id="crmEmailTemplateLoad">Usar</button>
                            <button type="button" class="btn btn-outline-danger" id="crmEmailTemplateDelete">Eliminar</button>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="crmEmailSubject">Asunto *</label>
                        <input type="text" name="subject" id="crmEmailSubject" class="form-control" required maxlength="255">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="crmEmailHtmlFile">Plantilla HTML</label>
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            <input type="file" id="crmEmailHtmlFile" class="form-control" accept=".html,.htm,text/html">
                            <button type="button" class="btn btn-outline-dark" id="crmEmailHtmlApply">Usar HTML</button>
                        </div>
                        <textarea id="crmEmailHtmlSource" class="form-control crm-email-html-source" rows="8" placeholder="Pega aquí el HTML de la plantilla"></textarea>
                        <div class="form-text">Puedes subir un archivo .html o pegar el código. Las tablas y estilos seguros se conservan. Luego puedes guardarla para reutilizarla.</div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <label class="form-label mb-0" for="crmEmailEditor">Mensaje *</label>
                            <div class="btn-group btn-group-sm" role="group" aria-label="Modo del mensaje">
                                <button type="button" class="btn btn-outline-dark active" id="crmEmailModeVisual">Visual</button>
                                <button type="button" class="btn btn-outline-dark" id="crmEmailModeHtml">HTML</button>
                            </div>
                        </div>
                        <div id="crmEmailVisualWrap">
                        <div class="crm-email-toolbar" role="toolbar" aria-label="Formato del correo">
                            <button type="button" class="btn btn-sm btn-outline-dark" data-crm-email-cmd="bold" title="Negrita"><i class="bi bi-type-bold"></i></button>
                            <button type="button" class="btn btn-sm btn-outline-dark" data-crm-email-cmd="italic" title="Cursiva"><i class="bi bi-type-italic"></i></button>
                            <button type="button" class="btn btn-sm btn-outline-dark" data-crm-email-cmd="underline" title="Subrayado"><i class="bi bi-type-underline"></i></button>
                            <button type="button" class="btn btn-sm btn-outline-dark" data-crm-email-cmd="insertUnorderedList" title="Lista"><i class="bi bi-list-ul"></i></button>
                            <button type="button" class="btn btn-sm btn-outline-dark" data-crm-email-cmd="insertOrderedList" title="Lista numerada"><i class="bi bi-list-ol"></i></button>
                            <button type="button" class="btn btn-sm btn-outline-dark" data-crm-email-cmd="justifyLeft" title="Alinear a la izquierda"><i class="bi bi-text-left"></i></button>
                            <button type="button" class="btn btn-sm btn-outline-dark" data-crm-email-cmd="justifyCenter" title="Centrar"><i class="bi bi-text-center"></i></button>
                            <button type="button" class="btn btn-sm btn-outline-dark" data-crm-email-cmd="createLink" title="Enlace"><i class="bi bi-link-45deg"></i></button>
                            <button type="button" class="btn btn-sm btn-outline-dark" data-crm-email-cmd="image" title="Insertar imagen"><i class="bi bi-image"></i></button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-crm-email-cmd="removeFormat" title="Quitar formato"><i class="bi bi-eraser"></i></button>
                        </div>
                        <div id="crmEmailEditor" class="crm-email-editor" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Cuerpo del correo"></div>
                        <input type="hidden" name="body" id="crmEmailBody" value="">
                        <input type="file" id="crmEmailImage" class="d-none" accept="image/jpeg,image/png,image/gif,image/webp">
                        <div class="form-text">Al abrir el correo se completa el saludo con el contacto y la empresa. Si usas una plantilla con <code>@{{name}}</code>, <code>@{{first_name}}</code>, <code>@{{company}}</code> o <code>@{{email}}</code>, esos datos se colocan solos.</div>
                        <div id="crmEmailMediaStatus" class="small text-muted" role="status"></div>
                        </div>
                        <div id="crmEmailHtmlPreview" class="crm-email-html-preview d-none" aria-live="polite"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="crmEmailTemplateName">Guardar como plantilla</label>
                        <div class="d-flex flex-wrap gap-2">
                            <input type="text" id="crmEmailTemplateName" class="form-control" maxlength="255" placeholder="Nombre de la plantilla">
                            <button type="button" class="btn btn-outline-dark" id="crmEmailTemplateSave">Guardar plantilla</button>
                        </div>
                        <div id="crmEmailTemplateStatus" class="small text-muted mt-1" role="status"></div>
                    </div>
                    <div id="crmEmailFormErrors" class="alert alert-danger d-none"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-dark" id="crmEmailSubmit">Enviar correo</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- WhatsApp thread for a contact --}}
<div class="modal fade" id="whatsappHistoryModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-0" id="whatsappHistoryTitle">WhatsApp</h5>
                    <div class="small text-muted" id="whatsappHistorySubtitle"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="whatsappHistoryStatus" class="text-center text-muted py-4">Cargando…</div>
                <div id="whatsappHistoryList" class="crm-whatsapp-thread d-none"></div>
            </div>
        </div>
    </div>
</div>

{{-- Unified timeline --}}
<div class="modal fade" id="timelineHistoryModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-0" id="timelineHistoryTitle">Historial</h5>
                    <div class="small text-muted" id="timelineHistorySubtitle"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="timelineHistoryStatus" class="text-center text-muted py-4">Cargando…</div>
                <ol class="crm-timeline d-none" id="timelineHistoryList"></ol>
            </div>
        </div>
    </div>
</div>

{{-- Share tracked CMS content --}}
<div class="modal fade" id="contentShareModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-0">Compartir caso de éxito / artículo</h5>
                    <div class="small text-muted" id="contentShareSubtitle"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label class="form-label" for="contentShareSelect">Contenido</label>
                <select class="form-select" id="contentShareSelect"></select>
                <div class="mt-3 d-none" id="contentShareResult">
                    <label class="form-label" for="contentShareUrl">Enlace rastreable</label>
                    <input type="text" class="form-control" id="contentShareUrl" readonly>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-dark" id="contentShareGenerate">Generar enlace</button>
            </div>
        </div>
    </div>
</div>

{{-- Campaign history for a contact --}}
<div class="modal fade" id="campaignHistoryModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-0" id="campaignHistoryTitle">Historial de campañas</h5>
                    <div class="small text-muted" id="campaignHistorySubtitle"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <div class="crm-history-summary" id="campaignHistorySummary"></div>
                <div id="campaignHistoryStatus" class="text-center text-muted py-4">Cargando…</div>
                <div class="table-responsive d-none" id="campaignHistoryTableWrap">
                    <table class="table table-hover align-middle mb-0 crm-history-table">
                        <thead class="table-light">
                            <tr>
                                <th>Campaña</th>
                                <th>Estado</th>
                                <th>Enviado</th>
                                <th>Aperturas</th>
                                <th>Clics</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="campaignHistoryBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

