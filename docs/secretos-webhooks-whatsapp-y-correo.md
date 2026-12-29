# Cómo definir WHATSAPP_APP_SECRET y MAIL_WEBHOOK_SECRET

Estas dos claves sirven para comprobar que un webhook llega de verdad desde Meta o desde el proveedor de correo. Si faltan, la aplicación rechaza el evento.

- `WHATSAPP_APP_SECRET` vacío → el webhook de WhatsApp responde `403`.
- `MAIL_WEBHOOK_SECRET` vacío → el webhook de correo responde `401`.

No las subas a GitHub, no las pongas en capturas y no las copies en chats. Viven solo en el archivo `.env`.

## Dónde se escriben

### Local (XAMPP)

Archivo: `c:\xampp\htdocs\cloudlablatam1\.env`

```env
WHATSAPP_APP_SECRET=pega_aqui_el_app_secret_de_meta
MAIL_WEBHOOK_SECRET=pega_aqui_un_secreto_largo
```

### Producción (Hostinger)

Archivo: `/home/u987711641/domains/cloudlablatam.tech/laravel_app/.env`

Usa los mismos nombres de variable. No edites `public_html/.env` si no es el archivo que lee Laravel.

Después de guardar, limpia la configuración:

```bash
php artisan config:clear
```

En local, desde la carpeta del proyecto:

```powershell
C:\xampp\php\php.exe artisan config:clear
```

## WHATSAPP_APP_SECRET

Este valor **no se inventa**. Es el **App Secret** de la app de Meta que usa el WhatsApp Business de CloudLab Latam.

No lo confundas con:

| Variable | Qué es |
|---|---|
| `WHATSAPP_APP_SECRET` | App Secret de Meta. Firma cada POST del webhook. |
| `WHATSAPP_VERIFY_TOKEN` | Texto que tú eliges para que Meta verifique la URL del webhook. |
| `WHATSAPP_TOKEN` | Token de acceso para enviar mensajes. |
| `WHATSAPP_PHONE_NUMBER_ID` | ID del número de WhatsApp en Meta. |

### Cómo obtenerlo

1. Entra a [Meta for Developers](https://developers.facebook.com/apps/).
2. Abre la app que tiene el producto **WhatsApp**.
3. Ve a **App settings → Basic**.
4. En **App secret**, pulsa **Show**.
5. Copia el valor y pégalo en `.env` como `WHATSAPP_APP_SECRET=...`.

Si Meta te pide confirmar la contraseña de Facebook, hazlo. El secreto no lleva comillas, salvo que el valor tenga espacios.

### Cómo queda el webhook en Meta

En la app de Meta, producto WhatsApp → **Configuration**:

- Callback URL de producción: `https://cloudlablatam.tech/webhooks/whatsapp`
- Verify token: el mismo valor de `WHATSAPP_VERIFY_TOKEN`
- Campos suscritos: al menos `messages`

Meta firma cada POST con el encabezado `X-Hub-Signature-256`. Laravel calcula `sha256=` + HMAC-SHA256 del cuerpo con `WHATSAPP_APP_SECRET` y compara. Si no coincide, responde `403`.

### Cómo comprobarlo

1. Guarda el `.env` y ejecuta `php artisan config:clear`.
2. En Meta, pulsa **Verify and save** en el webhook. El GET de verificación usa `WHATSAPP_VERIFY_TOKEN`, no el App Secret.
3. Envía un WhatsApp de prueba al número corporativo.
4. El mensaje debe aparecer en CRM → WhatsApp y en el historial del contacto.

Si el mensaje no llega:

- Revisa `storage/logs/laravel.log`.
- Si ves `WHATSAPP_APP_SECRET is empty`, la variable no está cargada.
- Si el POST responde `403`, el App Secret del `.env` no es el de esa app de Meta, o hay espacios/comillas de más.

## MAIL_WEBHOOK_SECRET

Este valor **sí lo defines tú**, salvo que el proveedor de correo te entregue uno propio. Debe ser largo y aleatorio, por ejemplo 32 caracteres o más.

Generar uno en local:

```powershell
C:\xampp\php\php.exe -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Copia el resultado a `.env`:

```env
MAIL_WEBHOOK_SECRET=el_valor_generado
```

Usa el mismo secreto en el proveedor que envía los rebotes y quejas.

### URL del webhook

Producción:

```text
https://cloudlablatam.tech/webhooks/email/{provider}
```

`{provider}` debe ser uno de estos: `resend`, `mailgun`, `ses`, `postmark`, `generic`.

Ejemplo si usas un proveedor genérico o un proxy propio:

```text
https://cloudlablatam.tech/webhooks/email/generic
```

### Cómo debe firmar el proveedor

Laravel acepta la firma de dos formas:

1. **Mailgun:** campos `timestamp`, `token` y `signature`. El secreto de Mailgun (HTTP webhook signing key) debe coincidir con `MAIL_WEBHOOK_SECRET`.
2. **Resto de proveedores:** encabezado `X-Webhook-Signature`, `X-Mailgun-Signature` o `X-Postmark-Signature` con el HMAC-SHA256 del cuerpo, usando `MAIL_WEBHOOK_SECRET`. Puede ir como hex o como `sha256=...`.

Si el proveedor no puede firmar, no dejes el webhook abierto. Pon un intermediario que firme con este secreto, o no actives esa URL.

### Cómo comprobarlo

1. Guarda el `.env` y ejecuta `php artisan config:clear`.
2. Un POST sin firma, o con firma falsa, debe responder `401`.
3. Un POST firmado con el secreto correcto debe responder `200`.
4. Un evento repetido con el mismo id debe responder `200` y no crear otra baja.

No uses un correo real de un cliente para esta prueba. Usa una dirección de prueba.

## Qué no hacer

- No pongas estos valores en `fase_0_...md`, en Git ni en `.env.example`. En los ejemplos deben quedar vacíos.
- No reutilices `WHATSAPP_VERIFY_TOKEN` como `WHATSAPP_APP_SECRET`.
- No reutilices `WHATSAPP_TOKEN` como App Secret.
- No dejes las variables vacías en producción si WhatsApp o los webhooks de correo están activos.
- Si rotas un secreto, actualiza `.env`, limpia la config y actualiza también Meta o el proveedor de correo.

## Resumen rápido

1. Copia el App Secret desde Meta → App settings → Basic.
2. Genera `MAIL_WEBHOOK_SECRET` o usa el signing key del proveedor.
3. Pégalos en `.env` local y en el `.env` de Hostinger.
4. Ejecuta `php artisan config:clear`.
5. Prueba el webhook de WhatsApp y un POST de correo con firma válida e inválida.
