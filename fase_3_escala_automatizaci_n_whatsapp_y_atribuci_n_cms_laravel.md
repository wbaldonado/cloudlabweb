# Fase 3: Escala, Automatización, WhatsApp y Atribución CMS (CRM CloudLab Latam)

**Stack:** PHP / Laravel (Single-tenant, uso interno CloudLab Latam)  
**Objetivo:** Escalar la prospección y seguimiento con secuencias automáticas, mensajería bidireccional por WhatsApp y aprovechamiento directo de los módulos `Blogs`, `Projects` y `Knowledge Base` del mismo panel.

---

## 1. Secuencias Automáticas (*Drip Campaigns*)

### 1.1 Modelos y migraciones
```bash
php artisan make:model CampaignSequence -m
php artisan make:model SequenceStep -m
php artisan make:model SequenceEnrollment -m
```

* **`campaign_sequences`**: `name`, `is_active`, `exit_on_reply` (`bool`), `exit_on_click` (`bool`).
* **`sequence_steps`**: `sequence_id`, `step_order`, `delay_hours` (`int`), `template_id`, `condition` (`enum`: `always`, `if_not_opened`, `if_opened_no_click`).
* **`sequence_enrollments`**: `sequence_id`, `contact_id`, `current_step_order`, `next_run_at` (`timestamp`), `status` (`enum`: `active`, `completed`, `paused`, `exited`).

### 1.2 Scheduler de Laravel
Crear un comando `php artisan crm:process-sequences` y programarlo en `routes/console.php`:
```php
Schedule::command('crm:process-sequences')->everyFifteenMinutes()->withoutOverlapping();
```
**Lógica del comando:**
1. Buscar `sequence_enrollments` con `status = 'active'` y `next_run_at <= now()`.
2. Validar que el contacto siga siendo elegible (no esté en `email_suppressions`).
3. Evaluar la `condition` del paso actual frente a los eventos de la campaña anterior.
4. Despachar el `Job` de envío y actualizar `next_run_at` al siguiente paso o marcar `completed`.

---

## 2. Canal WhatsApp Bidireccional

### 2.1 Modelo de mensajes
```bash
php artisan make:model WhatsappMessage -m
```
**Campos:**
* `contact_id` (`foreignId`, nullable si llega de un número nuevo)
* `phone_e164` (`string`, indexado)
* `direction` (`enum`: `inbound`, `outbound`)
* `message_type` (`text`, `template`, `media`)
* `body` (`text`)
* `provider_message_id` (`string`, unique)
* `status` (`enum`: `queued`, `sent`, `delivered`, `read`, `failed`)
* `sent_at` / `read_at` (`timestamp`, nullable)

### 2.2 Webhooks (WhatsApp Business Cloud API)
* **`GET /webhooks/whatsapp`**: verificación del hub challenge de Meta.
* **`POST /webhooks/whatsapp`**:
  * Validar firma `X-Hub-Signature-256`.
  * En mensajes entrantes (`inbound`): buscar `Contact` por `phone_e164` (si no existe, crear lead o bandeja de no identificados), guardar en `whatsapp_messages` y registrar en `crm_timeline_events`.
  * En actualizaciones de estado: actualizar `sent` → `delivered` → `read`.
* **UI en pestaña *WhatsApp***: vista tipo chat (lista de conversaciones a la izquierda, hilo a la derecha y selector de plantillas aprobadas para iniciar conversaciones).

---

## 3. Atribución y Sinergia con el CMS (`Blogs`, `Projects`, `Knowledge Base`)

Como tu CRM vive en el mismo panel Laravel que tu contenido, puedes medir qué contenido realmente genera ventas:

### 3.1 Enlaces rastreables por recurso
Agrega una tabla ligera `content_clicks` (o reutiliza tu tracker de clics):
* `contact_id`, `campaign_id` (nullable)
* `content_type` (`Blog`, `Project`, `KnowledgeBase`)
* `content_id`
* `clicked_at`

### 3.2 Uso práctico en el día a día
* **Desde la ficha del contacto:** botón rápido *"Compartir caso de éxito / artículo"* que inserta el enlace rastreable de `Projects` o `Knowledge Base` en el correo o WhatsApp.
* **Reportes simples:** widget en el dashboard con *"Top 5 artículos/proyectos que más clics generan en prospectos calificados"*.

---

## 4. Roles, Permisos y Acciones Masivas
* Instalar `spatie/laravel-permission` para separar al menos:
  * `admin` (acceso total, configuraciones, campañas masivas, usuarios).
  * `sales` (gestiona sus contactos, oportunidades, actividades y WhatsApp).
  * `viewer` (solo lectura de reportes).
* Añadir acciones masivas en la tabla de contactos:
  * Cambiar estado en lote.
  * Inscribir en una secuencia.
  * Exportar selección/vista filtrada a CSV.

---

## 5. Checklist de Despliegue
- [ ] Confirmar que `cron` del servidor ejecuta `php artisan schedule:run` cada minuto y que el worker de colas está supervisado.
- [ ] Probar webhook de WhatsApp con un mensaje entrante real y validar su aparición en el *timeline*.
- [ ] Verificar atribución de clic desde un enlace de `Projects` o `Knowledge Base` hacia un contacto calificado.