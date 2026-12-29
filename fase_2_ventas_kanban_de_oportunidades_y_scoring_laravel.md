# Fase 2: Ventas, Kanban de Oportunidades y Scoring (CRM CloudLab Latam)

**Stack:** PHP / Laravel (Single-tenant, uso interno CloudLab Latam)  
**Objetivo:** Pasar de un gestor de contactos y correos a un embudo comercial accionable con etapas, cotizaciones, calificación automática y seguimiento oportuno.

---

## 1. Tablero Kanban de Oportunidades

### 1.1 Modelo de datos
Asegúrate de que `opportunities` contemple:
* `company_id`, `contact_id`, `owner_id` (usuario responsable)
* `title` (`string`)
* `stage` (`enum`: `nuevo`, `calificado`, `propuesta`, `negociacion`, `ganado`, `perdido`)
* `amount` (`decimal(12,2)`) y `currency` (`enum`: `USD`, `COP`)
* `probability` (`unsignedTinyInteger` — 0 a 100, precalculado según etapa o editable)
* `expected_close_date` (`date`, nullable)
* `lost_reason` (`string`, nullable — obligatorio cuando `stage = perdido`)
* `sort_order` (`integer`, default `0` para orden dentro de cada columna)

### 1.2 Endpoint de cambio de etapa (Drag & Drop)
```php
// PATCH /crm/opportunities/{opportunity}/stage
```
* Validar que si `stage === 'perdido'`, `lost_reason` sea requerido.
* Actualizar `stage`, `probability` (si aplica) y `sort_order`.
* Registrar automáticamente en `crm_timeline_events` el cambio de etapa (`stage_changed`).
* Si el cambio es a `ganado`, actualizar el KPI **Ganado** y la empresa a cliente activo.

---

## 2. Cotizaciones / Propuestas Vinculadas

### 2.1 Migraciones
```bash
php artisan make:model Quote -m
php artisan make:model QuoteItem -m
```

**`quotes`:**
* `opportunity_id` (`foreignId`)
* `quote_number` (`string`, único — ej. `CL-2026-001`)
* `currency` (`USD` | `COP`)
* `subtotal`, `discount_total`, `tax_total`, `grand_total` (`decimal(12,2)`)
* `valid_until` (`date`)
* `status` (`enum`: `draft`, `sent`, `approved`, `rejected`, `expired`)

**`quote_items`:**
* `quote_id` (`foreignId`)
* `description` (`string` — ej. *Implementación Power Platform / Auditoría Cloud*)
* `quantity` (`decimal(8,2)`)
* `unit_price` (`decimal(12,2)`)
* `line_total` (`decimal(12,2)`)

### 2.2 Generación de PDF y envío
* Instalar `barryvdh/laravel-dompdf` (o similar) para exportar la propuesta con el logo de CloudLab Latam.
* Al enviar la cotización por correo desde el CRM, adjuntar el PDF, cambiar `status` a `sent` y registrar el evento en el *timeline*.

---

## 3. Lead Scoring y Reglas de Calificación Automática

### 3.1 Campo en `contacts`
```bash
php artisan make:migration add_lead_score_to_contacts_table
```
* `lead_score` (`integer`, default `0`)
* `score_updated_at` (`timestamp`, nullable)

### 3.2 Reglas iniciales sugeridas (`LeadScoringService`)
| Evento | Puntos |
| :--- | :--- |
| Apertura de correo (primera por campaña) | `+5` |
| Clic en enlace de servicio / caso de éxito | `+15` |
| Clic en enlace de contacto / agenda / cotización | `+25` |
| Respuesta por correo o WhatsApp | `+30` |
| Rebote / baja | `-100` (descalificar) |

* **Umbral automático:** Si `lead_score >= 40` y el contacto está en estado `Nuevo`, promoverlo a `Calificado` y registrar el motivo en el *timeline*.

---

## 4. Tareas Automáticas por Clic de Interés
Cuando se detecte un clic de alta intención (ej. enlace de agenda o servicios clave):
1. Crear automáticamente una `Activity` (tipo `call` o `follow_up`, vencimiento `now()->addWeekday()`).
2. Asignarla al `owner_id` del contacto o al admin por defecto.
3. Mostrar un badge en el KPI **Actividades pendientes** del dashboard.

---

## 5. Checklist de Despliegue
- [ ] Probar drag & drop en Kanban y validación de `lost_reason`.
- [ ] Emitir una cotización PDF de prueba y verificar cálculos en USD y COP.
- [ ] Simular 2 clics de campaña en un contacto de prueba y confirmar subida de `lead_score` + creación automática de actividad.