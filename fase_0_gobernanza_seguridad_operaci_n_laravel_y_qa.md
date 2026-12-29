# Fase 0 (Transversal): Gobernanza, Seguridad, Operación Laravel y QA

**Stack:** PHP / Laravel (Single-tenant, uso interno CloudLab Latam)  
**Objetivo:** Blindar la seguridad del panel, asegurar la entregabilidad del dominio (`cloudlablatam.tech`), estandarizar la operación de colas/monitoreo y definir criterios claros de QA y *rollback* antes de desplegar las Fases 1, 2 y 3.

---

## 1. Seguridad, Privacidad y *Hardening*

### 1.1 Protección de *webhooks* y enlaces de *tracking*
* **Validación HMAC en webhooks:** Verificar siempre la firma criptográfica del proveedor de correo y de WhatsApp (`X-Hub-Signature-256`) antes de procesar el payload.
* **Prevención de *Open Redirect* en clics rastreados:** En el endpoint de tracking de clics (ej. `/t/c/{token}`), no aceptar una URL arbitraria por parámetro `GET ?url=...`. Guardar la URL destino en base de datos asociada a un `token` o validar que el host esté en una *allowlist* (`cloudlablatam.tech` y dominios permitidos).
* **Rate Limiting:** Aplicar `throttle` en rutas públicas de tracking, baja (*unsubscribe*) y formularios de captura:
  ```php
  Route::middleware('throttle:60,1')->group(function () {
      Route::get('/t/o/{token}', [TrackingController::class, 'open']);
      Route::get('/t/c/{token}', [TrackingController::class, 'click']);
  });
  ```

### 1.2 Control de acceso y datos personales (PII)
* **Policies de Laravel:** Definir `ContactPolicy`, `OpportunityPolicy`, `CampaignPolicy` y `QuotePolicy` para controlar acciones según rol (`admin`, `sales`, `viewer`).
* **Auditoría de exportaciones CSV:** Registrar en un log (`user_id`, filtros aplicados, cantidad de filas, IP y timestamp) cada vez que alguien exporte contactos o empresas.
* **Cifrado de credenciales:** Guardar API keys de proveedores (SMTP, WhatsApp, integraciones) en `.env` o con el cast `encrypted` de Laravel si se almacenan en base de datos.
* **Secretos y respaldos:** Rotar periódicamente credenciales de integración y probar restauraciones de *backup* (base de datos + `storage/app`) al menos una vez al mes.

---

## 2. Operación Laravel (Colas, Idempotencia y Observabilidad)

### 2.1 Idempotencia y reintentos seguros
* **Envío de campañas:** Usar una clave única por envío (`campaign_id` + `contact_id`) para evitar correos duplicados si un `Job` se reintenta por timeout.
* **Webhooks:** Guardar `provider_event_id` con índice `unique` en `email_suppressions` / `webhook_events` para ignorar eventos repetidos.
* **Supervisión de colas:** Ejecutar workers bajo `Supervisor` (o `Laravel Horizon` si usas Redis) con parámetros explícitos:
  ```bash
  php artisan queue:work --tries=3 --backoff=60,300,900 --max-time=3600
  ```

### 2.2 Limpieza y retención de datos
Crear un comando `php artisan crm:cleanup` programado semanalmente en `routes/console.php`:
* Purgar logs de webhooks procesados con más de 90 días.
* Limpiar tokens temporales expirados y jobs fallidos resueltos.
* Mantener separados (o marcados con `is_test = true`) los registros de prueba interna.

### 2.3 Observabilidad y alertas
* Configurar alertas (correo/Slack/Teams/WhatsApp) si:
  * La cola acumula fallos (`queue:failed`).
  * La tasa de *hard bounce* de una campaña supera el `2%`.
  * El cron de `schedule:run` deja de ejecutarse.

---

## 3. Gobernanza de Entregabilidad de Dominio

Antes de escalar campañas desde `cloudlablatam.tech`, verificar en el DNS (Hostinger / proveedor DNS):
* **SPF:** Un solo registro TXT válido que autorice únicamente a tus proveedores de envío.
* **DKIM:** Claves activas y firmando cada correo saliente.
* **DMARC:** Política inicial `p=none` para monitoreo, escalando gradualmente a `p=quarantine` / `p=reject` cuando todo pase alineación.
* **Separación de tráfico:** Idealmente enviar campañas masivas desde un subdominio dedicado (ej. `mail.cloudlablatam.tech`) para proteger la reputación del correo corporativo diario y transaccional.

---

## 4. Datos Comerciales y Contexto CloudLab Latam

### 4.1 Multimoneda (USD / COP) y referencia de facturación
* Al guardar una `Quote` o cerrar una `Opportunity` como `ganado`, almacenar:
  * `currency` (`USD` | `COP`)
  * `exchange_rate_snapshot` (`decimal(12,4)`, nullable) — tasa de cambio usada en ese momento para que los KPIs históricos en USD no cambien cuando varíe la TRM.
  * `external_invoice_ref` (`string`, nullable) — referencia o ID de factura en tu sistema contable/facturación electrónica.

### 4.2 Enriquecimiento y deduplicación B2B
* Además de deduplicar contactos por `email_normalized`, normalizar y indexar el **dominio corporativo** en `companies` (ej. `empresa.com`) para agrupar contactos de la misma organización.
* Guardar `lead_source` y `source_detail` (ej. `referido`, `linkedin`, `directorio`, `blog`, `evento`).

---

## 5. Checklist de QA y Plan de *Rollback*

### 5.1 Criterios de aceptación por fase
- [ ] **Antes de producción:** Probar migraciones en entorno *staging* o copia local de la base de datos.
- [ ] **Rollback:** Confirmar que cada migración implemente correctamente el método `down()` antes de ejecutarla en producción.
- [ ] **Seeders de prueba:** Contar con un `CrmTestSeeder` (con `is_test = true`) para validar flujos sin ensuciar datos reales.
- [ ] **Pruebas mínimas:**
  1. Webhook con firma inválida → devuelve `401/403`.
  2. Webhook duplicado → devuelve `200` pero no duplica registros.
  3. Enlace de tracking manipulado → bloqueado / no redirige a dominio externo no autorizado.
  4. Backup previo a despliegue confirmado y descargable.