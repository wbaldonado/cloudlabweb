# Acceso al Admin Area con Autenticación en Dos Factores (2FA por SMS)

**Stack:** PHP / Laravel (Single-tenant, uso interno CloudLab Latam)  
**Objetivo:** Proteger el acceso al panel de administración exigiendo dos métodos de autenticación:
1. **Factor 1:** Usuario (email) y contraseña.
2. **Factor 2:** Código numérico de **4 dígitos** enviado por mensaje de texto (**SMS**) al número de teléfono del administrador registrado en la base de datos.

---

## 1. Modelo de Base de Datos (Migraciones)

### 1.1 Agregar teléfono al usuario administrador
```bash
php artisan make:migration add_phone_to_users_table
```
**Campos en `users`:**
* `phone_e164` (`string`, nullable, unique) — formato internacional obligatorio, ej. `+573167875086`.
* `is_admin` (`boolean`, default `false`) — para identificar quién puede ingresar al Admin Area.
* `two_factor_sms_enabled` (`boolean`, default `true`) — permite activar/exigir el segundo factor.

### 1.2 Tabla para códigos OTP de 4 dígitos
```bash
php artisan make:model AdminOtpCode -m
```
**Campos en `admin_otp_codes`:**
* `id` (PK)
* `user_id` (`foreignId` -> `users`, cascadeOnDelete)
* `code_hash` (`string`) — **nunca** guardar el código de 4 dígitos en texto plano; usar `Hash::make($code)`.
* `expires_at` (`timestamp`) — vigencia recomendada: **5 minutos**.
* `attempts` (`unsignedTinyInteger`, default `0`) — máximo **3 a 5 intentos** antes de invalidar.
* `used_at` (`timestamp`, nullable) — evita reutilización del código.
* `ip_address` (`string`, nullable)
* `timestamps`

---

## 2. Flujo de Autenticación (Paso a Paso)

### Paso 1: Validar usuario y contraseña
1. El administrador ingresa email y contraseña en `/admin/login`.
2. Verificar credenciales con `Auth::validate($credentials)` (**sin** iniciar la sesión definitiva todavía).
3. Validar que el usuario tenga `is_admin = true` y un `phone_e164` válido registrado en la base de datos.
   * Si no tiene teléfono registrado: bloquear el acceso con un mensaje claro (*"El usuario no tiene un teléfono configurado para verificación SMS"*).
4. Generar un código aleatorio seguro de **4 dígitos**:
   ```php
   $code = (string) random_int(1000, 9999);
   ```
5. Invalidar cualquier OTP previo sin usar de ese usuario.
6. Guardar el nuevo registro en `admin_otp_codes`:
   * `code_hash = Hash::make($code)`
   * `expires_at = now()->addMinutes(5)`
   * `ip_address = $request->ip()`
7. Enviar el SMS al `user->phone_e164` mediante un servicio (`SmsService`, ej. Twilio, AWS SNS, Hablame u otro proveedor para Colombia):
   * Mensaje sugerido: *"CloudLab Latam Admin: tu código de verificación es {$code}. Vence en 5 minutos."*
8. Guardar en sesión temporal (no autenticada aún):
   ```php
   $request->session()->put([
       'admin_2fa_user_id' => $user->id,
       'admin_2fa_pending_at' => now()->timestamp,
   ]);
   ```
9. Redirigir a `/admin/verify-otp`.

### Paso 2: Verificar el código de 4 dígitos
1. En `/admin/verify-otp`, mostrar el teléfono **enmascarado** (ej. `+57 ••• ••• 5086`) y un input numérico de 4 dígitos.
2. Al enviar el formulario (`POST /admin/verify-otp`):
   * Verificar que exista `admin_2fa_user_id` en sesión.
   * Buscar el último OTP activo (`used_at IS NULL` y `expires_at > now()`).
   * Si ya superó `attempts >= 5`: invalidar el código y obligar a iniciar sesión de nuevo.
   * Validar con `Hash::check($request->code, $otp->code_hash)`:
     * **Si NO coincide:** incrementar `attempts` y devolver error.
     * **Si SÍ coincide:**
       1. Marcar `$otp->update(['used_at' => now()])`.
       2. Limpiar claves temporales de sesión.
       3. Iniciar sesión real con `Auth::loginUsingId($user->id)`.
       4. Regenerar ID de sesión (`$request->session()->regenerate()`).
       5. Marcar en sesión `admin_2fa_verified = true`.
       6. Redirigir al **CRM Dashboard**.

---

## 3. Protección de Rutas (Middleware)

Crear un middleware `EnsureAdminTwoFactorVerified`:
```bash
php artisan make:middleware EnsureAdminTwoFactorVerified
```
**Lógica del middleware:**
* Si no está autenticado → redirigir a `/admin/login`.
* Si `!$request->user()->is_admin` → devolver `403`.
* Si `!$request->session()->get('admin_2fa_verified')` → cerrar sesión y redirigir a `/admin/login`.

Aplicarlo a todo el grupo de rutas del Admin Area en `routes/web.php`:
```php
Route::prefix('admin')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:5,1');

    Route::get('/verify-otp', [AdminAuthController::class, 'showOtpForm'])->name('admin.otp');
    Route::post('/verify-otp', [AdminAuthController::class, 'verifyOtp'])->middleware('throttle:5,1');
    Route::post('/resend-otp', [AdminAuthController::class, 'resendOtp'])->middleware('throttle:2,1');

    Route::middleware(['auth', EnsureAdminTwoFactorVerified::class])->group(function () {
        // Rutas protegidas del CRM / Admin Panel
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
    });
});
```

---

## 4. Seguridad y Buenas Prácticas (Clave para códigos de 4 dígitos)

Como un código de 4 dígitos solo tiene **10.000 combinaciones** (`0000`–`9999`), estas medidas son obligatorias:
* **Rate Limiting estricto:** `throttle:5,1` en `/admin/verify-otp` y máximo `5` intentos por código generado.
* **Vigencia corta:** `expires_at` de **5 minutos** máximo.
* **Reenvío controlado:** Botón *"Reenviar código"* con espera mínima (*cooldown*) de **60 segundos** y `throttle:2,1`.
* **No registrar el OTP en logs de producción:** Evitar `Log::info("OTP: $code")` fuera del entorno `local`.
* **Variables de entorno (`.env`):**
  ```env
  SMS_PROVIDER=twilio
  SMS_FROM=+1XXXXXXXXXX
  SMS_API_KEY=tu_api_key
  SMS_API_SECRET=tu_api_secret
  ```
* **Alternativa para pruebas locales:** En `APP_ENV=local`, usar un driver `log` en `SmsService` para no gastar saldo de SMS durante el desarrollo.

---

## 5. Checklist de QA y Despliegue
- [ ] Confirmar que el usuario administrador tiene `phone_e164` registrado y validado en BD.
- [ ] Probar login con contraseña incorrecta → no debe enviar SMS.
- [ ] Probar login correcto → llega SMS de 4 dígitos y **no** permite entrar a `/admin/dashboard` sin verificarlo.
- [ ] Probar 5 códigos erróneos consecutivos → el OTP se invalida y exige nuevo login.
- [ ] Probar código expirado (> 5 min) → rechazado.
- [ ] Probar reutilización del mismo código → rechazado.