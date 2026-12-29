# Secuencia de Correos Programados en 3 Fases por Fechas (CRM CloudLab Latam)

**Stack:** PHP / Laravel (Single-tenant, uso interno CloudLab Latam)  
**Objetivo:** Permitir crear y gestionar campañas de correo divididas en **3 fases programadas por fecha y hora exacta**, con reglas automáticas de detención (respuesta, clic o baja), control de duplicados y monitoreo por fase.

---

## 1. Modelo de Base de Datos (Migraciones)

Se separa la definición de la secuencia, las 3 fases, los contactos inscritos y el registro de envíos para garantizar idempotencia y permitir pausar o detener contactos sin perder historial.

```bash
php artisan make:migration create_email_sequences_tables
```

### 1.1 Estructura de tablas

1. **`email_sequences`**
   * `id` (PK)
   * `name` (`string`) — ej. *Prospección Retail Q1*
   * `status` (`enum`: `draft`, `active`, `paused`, `completed`)
   * `timezone` (`string`, default `America/Bogota`)
   * `created_by` (`foreignId` a `users`, nullable)
   * `timestamps`

2. **`email_sequence_steps`** *(las 3 fases)*
   * `id` (PK)
   * `sequence_id` (`foreignId` -> `email_sequences`, cascadeOnDelete)
   * `step_number` (`unsignedTinyInteger`: `1`, `2`, `3`)
   * `subject` (`string`)
   * `body_html` (`longText`)
   * `scheduled_at` (`timestamp`) — **guardado siempre en UTC**
   * `stop_if_replied` (`boolean`, default `true`)
   * `stop_if_clicked` (`boolean`, default `false`)
   * `reply_in_same_thread` (`boolean`, default `false`) — opcional para enviar Fase 2 y 3 en el mismo hilo
   * **Índice único:** `unique(['sequence_id', 'step_number'])`

3. **`email_sequence_enrollments`** *(contactos inscritos)*
   * `id` (PK)
   * `sequence_id` (`foreignId` -> `email_sequences`, cascadeOnDelete)
   * `contact_id` (`foreignId` -> `contacts`, cascadeOnDelete)
   * `current_step` (`unsignedTinyInteger`, default `1`)
   * `status` (`enum`: `active`, `stopped_replied`, `stopped_clicked`, `stopped_unsubscribed`, `completed`, `paused`)
   * `enrolled_at` (`timestamp`)
   * `last_sent_at` (`timestamp`, nullable)
   * **Índice único:** `unique(['sequence_id', 'contact_id'])`

4. **`email_sequence_dispatches`** *(auditoría e idempotencia)*
   * `id` (PK)
   * `enrollment_id` (`foreignId` -> `email_sequence_enrollments`, cascadeOnDelete)
   * `step_id` (`foreignId` -> `email_sequence_steps`, cascadeOnDelete)
   * `status` (`enum`: `pending`, `sent`, `skipped`, `failed`)
   * `skip_reason` (`string`, nullable)
   * `provider_message_id` (`string`, nullable)
   * `sent_at` (`timestamp`, nullable)
   * `timestamps`
   * **Índice único:** `unique(['enrollment_id', 'step_id'])` *(evita envíos duplicados)*

---

## 2. Lógica de Programación (`Scheduler` + Comando Artisan)

### 2.1 Crear el comando
```bash
php artisan make:command ProcessEmailSequences
```

### 2.2 Programarlo en `routes/console.php`
```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('crm:process-email-sequences')
    ->everyFiveMinutes()
    ->withoutOverlapping();
```

### 2.3 Flujo del comando (`handle()`)
1. Consultar `email_sequence_steps` cuya secuencia esté en `status = 'active'` y `scheduled_at <= now('UTC')`.
2. Por cada paso, obtener los `enrollments` de esa secuencia con `status = 'active'` que **no** tengan un registro previo en `email_sequence_dispatches` para ese `step_id`.
3. Antes de encolar cada envío, validar condiciones de parada:
   * Si el contacto está en `email_suppressions` o `email_status !== 'valid'` → marcar `enrollment.status = 'stopped_unsubscribed'` y crear dispatch `skipped`.
   * Si `step.stop_if_replied === true` y el contacto ya tiene un evento de respuesta registrado → marcar `stopped_replied` y crear dispatch `skipped`.
   * Si `step.stop_if_clicked === true` y el contacto hizo clic en una fase previa → marcar `stopped_clicked` y crear dispatch `skipped`.
4. Crear el registro en `email_sequence_dispatches` con `status = 'pending'`.
5. Despachar `SendSequenceEmailJob` a la cola (`->delay(...)` escalonado si hay muchos destinatarios).

---

## 3. Envío en Cola (`SendSequenceEmailJob`)

```bash
php artisan make:job SendSequenceEmailJob
```

**Responsabilidades del Job:**
1. Re-verificar en el momento del envío que el `enrollment` siga `active` y el contacto no esté suprimido.
2. Renderizar variables dinámicas en asunto y cuerpo: `{{nombre}}`, `{{empresa}}`, `{{cargo}}`.
3. Inyectar enlace de baja con firma (`URL::signedRoute('campaigns.unsubscribe', ...)`) y cabecera `List-Unsubscribe`.
4. **Hilo de conversación (opcional):** Si `step.reply_in_same_thread` es `true` y `step_number > 1`, buscar el `provider_message_id` de la Fase 1 y agregar los headers `In-Reply-To` y `References`.
5. Al enviar con éxito:
   * Actualizar `email_sequence_dispatches` (`status = 'sent'`, `sent_at = now()`, `provider_message_id`).
   * Actualizar `enrollment.last_sent_at = now()` y `current_step = step.step_number`.
   * Si `step.step_number === 3`, cambiar `enrollment.status = 'completed'`.
   * Registrar el evento en `crm_timeline_events`.
6. Si falla definitivamente: marcar `status = 'failed'` y registrar alerta/log.

---

## 4. Diseño de Interfaz (Admin Panel → Campañas Email)

### 4.1 Formulario de creación en 3 pasos (Tabs o Acordeón)
* **Datos generales:** Nombre de la secuencia, selección de destinatarios (manual, filtro por estado o importación) y zona horaria (`America/Bogota`).
* **Fase 1 (Presentación):** Fecha/hora, asunto, editor HTML/texto con variables.
* **Fase 2 (Seguimiento / Valor):** Fecha/hora, asunto, cuerpo + checkbox *"No enviar si ya respondió la Fase 1"*.
* **Fase 3 (Cierre / Último contacto):** Fecha/hora, asunto, cuerpo + checkboxes *"No enviar si ya respondió"* y *"No enviar si ya hizo clic"*.

**Validación del formulario:**
* `fase2.scheduled_at > fase1.scheduled_at`
* `fase3.scheduled_at > fase2.scheduled_at`
* Convertir fechas de `America/Bogota` (`-05:00`) a `UTC` antes de guardar en BD.

### 4.2 Vista de monitoreo de la secuencia
* **Tarjetas KPI por fase (1, 2 y 3):** *Pendientes*, *Enviados*, *Abiertos*, *Clics*, *Omitidos (respuesta/baja)*, *Fallidos*.
* **Botones de control:**
  * *Pausar secuencia* / *Reanudar secuencia*.
  * *Retirar contacto* puntual desde la tabla de inscritos.

---

## 5. Checklist de Pruebas y Despliegue
- [ ] Verificar que el `cron` del servidor ejecuta `php artisan schedule:run` cada minuto.
- [ ] Verificar que el worker de colas (`queue:work` bajo `Supervisor`) está activo.
- [ ] Crear una secuencia de prueba con contactos `is_test = true` y fechas separadas por 5 minutos.
- [ ] Confirmar que la Fase 1 se envía correctamente y guarda `provider_message_id`.
- [ ] Simular respuesta/clic en uno de los contactos de prueba y confirmar que la Fase 2 lo marca como `skipped`.
- [ ] Confirmar que la Fase 3 marca al contacto restante como `completed` al finalizar.