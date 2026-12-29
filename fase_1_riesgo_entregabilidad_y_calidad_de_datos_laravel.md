# Fase 1: Riesgo, Entregabilidad y Calidad de Datos (CRM CloudLab Latam)

**Stack:** PHP / Laravel (Single-tenant, uso interno CloudLab Latam)  
**Objetivo:** Proteger la reputación del dominio de correo (`cloudlablatam.tech`), evitar duplicados al importar contactos y centralizar el historial cronológico de cada contacto/empresa.

---

## 1. Gestión de Bajas (*Unsubscribe*), Rebotes y Lista de Supresión

### 1.1 Migración de base de datos
Agrega campos de supresión y consentimiento en `contacts` y crea una tabla `email_suppressions` para bloquear envíos futuros incluso si el contacto se vuelve a importar.

```bash
php artisan make:migration add_deliverability_fields_to_contacts_table
php artisan make:migration create_email_suppressions_table
```

**Campos clave en `contacts`:**
* `email_normalized` (`string`, indexado, único o con índice de búsqueda)
* `email_status` (`enum`: `valid`, `bounced`, `unsubscribed`, `complained`)
* `unsubscribed_at` (`timestamp`, nullable)
* `unsubscribe_reason` (`string`, nullable)
* `lead_source` (`string`, nullable — ej. `csv_import`, `blog`, `whatsapp`, `manual`)
* `consent_at` (`timestamp`, nullable)
* `is_test` (`boolean`, default `false` — para excluir pruebas internas de métricas reales)

**Campos clave en `email_suppressions`:**
* `email_normalized` (`string`, unique)
* `reason` (`enum`: `hard_bounce`, `unsubscribe`, `spam_complaint`, `manual`)
* `provider_event_id` (`string`, nullable)
* `created_at` / `updated_at`

### 1.2 Endpoint público de baja con firma (Signed URL)
Usa URLs firmadas de Laravel para evitar que terceros den de baja correos arbitrarios:

```php
// Generación del enlace en el Mailable / plantilla de campaña
$unsubscribeUrl = URL::signedRoute('campaigns.unsubscribe', [
    'contact' => $contact->id,
]);
```

En `routes/web.php`:
```php
Route::get('/unsubscribe/{contact}', [UnsubscribeController::class, 'show'])
    ->name('campaigns.unsubscribe')
    ->middleware('signed');

Route::post('/unsubscribe/{contact}', [UnsubscribeController::class, 'confirm'])
    ->name('campaigns.unsubscribe.confirm')
    ->middleware('signed');
```

**Regla en el `Job` de envío de campañas:**  
Antes de enviar cualquier correo, verificar:
1. `contacts.email_status === 'valid'`
2. No existe en `email_suppressions` por `email_normalized`
3. Respetar cabecera `List-Unsubscribe` y `List-Unsubscribe-Post: List-Unsubscribe=One-Click`.

### 1.3 Webhooks de proveedor de correo
Crea un endpoint `POST /webhooks/email/{provider}` (ej. Resend, Mailgun, SES, Postmark) excluyéndolo de CSRF en `bootstrap/app.php` (Laravel 11/12) o `VerifyCsrfToken`:
* Validar firma criptográfica del webhook del proveedor.
* Procesar eventos de forma idempotente (guardar `provider_event_id`).
* Ante `hard_bounce` o `spam_complaint`: insertar en `email_suppressions` y actualizar `contacts.email_status`.

---

## 2. Deduplicación en Importación CSV

### 2.1 Flujo en 2 pasos (Preview → Confirmación)
En lugar de insertar directamente al subir el CSV:
1. **Paso 1 (`POST /crm/contacts/import/preview`):**
   * Leer el archivo en lotes.
   * Normalizar `email` (`strtolower(trim($email))`) y teléfono (solo dígitos / E.164).
   * Clasificar cada fila en:
     * **Nuevo** (no existe por `email_normalized`).
     * **Duplicado en DB** (coincide `email_normalized`).
     * **Duplicado en archivo** (repetido dentro del mismo CSV).
     * **Inválido** (email mal formado o en `email_suppressions`).
   * Devolver resumen al usuario con selector de acción: *Omitir duplicados* o *Actualizar campos vacíos*.
2. **Paso 2 (`POST /crm/contacts/import/commit`):**
   * Despachar un `Job` en cola (`php artisan queue:work`) para procesar la inserción/actualización sin timeouts.

---

## 3. Timeline Unificado por Contacto y Empresa

### 3.1 Migración
```bash
php artisan make:model CrmTimelineEvent -m
```
**Campos de `crm_timeline_events`:**
* `id`
* `subject_type` / `subject_id` (`morphs('subject')` → `Contact`, `Company`, `Opportunity`)
* `event_type` (`string`: `email_sent`, `email_opened`, `email_clicked`, `email_bounced`, `note_added`, `status_changed`, `whatsapp_in`, `whatsapp_out`, `task_completed`)
* `title` (`string`)
* `metadata` (`json`, nullable — ej. URL del clic, asunto del correo, usuario que editó)
* `actor_id` (`foreignId` a `users`, nullable para eventos automáticos)
* `occurred_at` (`timestamp`, indexado)

### 3.2 Registro centralizado mediante Service / Observer
Crea `app/Services/TimelineLogger.php` con un método limpio:
```php
public function log(Model $subject, string $type, string $title, array $metadata = [], ?int $actorId = null): CrmTimelineEvent
```
Llamarlo desde:
* Controladores de tracking de apertura/clic.
* Webhook de correo (bounces, spam).
* Observers de `Contact` (cambio de estado) y `Opportunity` (cambio de etapa).

---

## 4. Higiene de Datos y Checklist de Despliegue
- [ ] Agregar filtro global en el dashboard: excluir contactos con `is_test = true` de los KPIs principales.
- [ ] Ejecutar migraciones y verificar índices en `email_normalized` y `occurred_at`.
- [ ] Probar flujo completo: *Importar CSV con duplicado → Enviar campaña de prueba → Hacer clic → Dar de baja → Verificar bloqueo en siguiente envío*.