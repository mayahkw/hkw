# HKW-01 · Pruebas de inicio de sesión con Microsoft y Google

HKW ya tiene los dos flujos de inicio de sesión. La prueba con cuentas reales comienza después de configurar las dos aplicaciones en sus consolas, exigir el segundo factor y confirmar la dirección de acceso de Kettle.

## 1. Preparar la dirección local

1. Arranca Kettle con PHP 8.5 y MySQL. Desde el repositorio, ejecuta `sh infra/kettle-oidc-local.sh start` para abrir una entrada HTTPS en `https://localhost:8443/login`. El script usa Apache, PHP y el certificado raíz local de Kettle. El puerto solo escucha en la Mac y sirve la misma carpeta `public/` que `hkw.test`. Para terminar la sesión de pruebas, ejecuta `sh infra/kettle-oidc-local.sh stop`.
2. Usa la misma dirección para abrir HKW, iniciar sesión y recibir el retorno. La sesión del navegador se vincula a esa dirección. Google documenta `localhost` como opción de pruebas y aplica sus reglas de dominios a otras direcciones. [Reglas de retorno de Google](https://developers.google.com/identity/protocols/oauth2/web-server#uri-validation).
3. Prepara dos cuentas HKW existentes con datos ficticios. Asigna una a un cliente de prueba y otra a un cliente distinto. El administrador confirmará qué identidad externa corresponde a cada cuenta antes de vincularla.

## 2. Microsoft Entra ID

1. En el [centro de administración de Microsoft Entra](https://entra.microsoft.com/), entra a **App registrations → New registration**. Crea `HKW Local`, de tipo **Single tenant**, con plataforma **Web**. Registra como dirección de retorno `https://localhost:8443/auth/microsoft/callback`.
2. En **Overview**, copia **Application (client) ID** y **Directory (tenant) ID**. En **Certificates & secrets**, crea un secreto de corta duración para pruebas y guarda su **Value** para el archivo local. [Configuración de direcciones de retorno en Entra](https://learn.microsoft.com/en-us/entra/identity-platform/how-to-add-redirect-uri).
3. En **Enterprise applications**, asigna la aplicación al grupo de prueba y activa la asignación obligatoria si tu configuración de Entra lo permite. Usa cuentas de trabajo del directorio registrado.
4. En **Conditional Access**, selecciona el grupo de prueba y el recurso de HKW, o usa una política de prueba que cubra el inicio de sesión de la aplicación. En **Grant**, exige **multifactor authentication** y habilita la política para ese grupo. Inscribe antes a las cuentas de prueba en un método aprobado y comprueba en los registros de inicio de sesión que la política se aplicó realmente. Esto requiere los permisos y la licencia de Entra que correspondan. [Acceso condicional y MFA en Entra](https://learn.microsoft.com/en-us/entra/identity/conditional-access/policy-all-users-mfa-strength).

## 3. Google Workspace

1. En la [consola de Google Cloud](https://console.cloud.google.com/), crea o selecciona un proyecto de la organización Workspace. En **Google Auth Platform**, configura **Branding** y **Audience → Internal** si el proyecto pertenece a esa organización.
2. En **Clients**, crea un cliente de tipo **Web application**. Añade exactamente `https://localhost:8443/auth/google/callback` a **Authorized redirect URIs**. Guarda el ID y el secreto del cliente para el archivo local. [Configurar un cliente de Google para la web](https://developers.google.com/identity/oauth2/web/guides/get-google-api-clientid).
3. En la [consola de administración de Workspace](https://admin.google.com/), entra a **Seguridad → Autenticación → Verificación en dos pasos**. Selecciona el grupo o unidad de prueba, inscribe esas cuentas y pon el requisito en **Activado**. Usa el dominio gestionado de Workspace. [Exigir la verificación en dos pasos en Workspace](https://knowledge.workspace.google.com/admin/security/deploy-2-step-verification).

## 4. Configuración de HKW

Agrega estos valores al archivo local `.env` conservando su conexión MySQL y su clave de aplicación. Introduce los valores reales directamente en la Mac. Los secretos quedan fuera del repositorio.

```dotenv
OIDC_ORIGIN=https://localhost:8443
SESSION_SECURE_COOKIE=true
SANCTUM_STATEFUL_DOMAINS=localhost:8443,hkw.test
MICROSOFT_TENANT_ID=
MICROSOFT_CLIENT_ID=
MICROSOFT_CLIENT_SECRET=
MICROSOFT_REDIRECT_URI=https://localhost:8443/auth/microsoft/callback
MICROSOFT_MFA_ENFORCED=false
GOOGLE_WORKSPACE_DOMAIN=
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=https://localhost:8443/auth/google/callback
GOOGLE_MFA_ENFORCED=false
```

Los valores `*_MFA_ENFORCED` registran que un administrador comprobó la política correspondiente y habilitan el botón. HKW comprueba la identidad firmada y la organización. El proveedor aplica la política de segundo factor y el administrador comprueba su resultado. Cambia cada valor a `true` solo cuando la política cubra a las cuentas autorizadas y puedas verificarlo en su consola. Si cambias el origen, adapta también `SANCTUM_STATEFUL_DOMAINS` con el host y su puerto cuando corresponda. Aplica los cambios con `php artisan config:clear --no-interaction` y abre `/login` desde el origen elegido.

Antes de vincular, haz una primera prueba con cada proveedor. Tras verificar el token, HKW deja la sesión cerrada y muestra en el entorno local el identificador estable `sub` de la identidad sin vincular. El administrador confirma a quién pertenece esa identidad y la asocia al ID del usuario existente en HKW. Coincidir en correo no crea un vínculo:

```sh
php artisan hkw:identity-link microsoft 12 --subject='IDENTIFICADOR_VERIFICADO' --no-interaction
php artisan hkw:identity-link google 12 --subject='IDENTIFICADOR_VERIFICADO' --no-interaction
```

El número `12` es de ejemplo. Usar el mismo ID en ambos comandos conserva los mismos permisos al elegir cualquiera de los proveedores. Si todavía no tienes cuentas de ejemplo, `php artisan db:seed --class=TenantSeeder --no-interaction` crea dos clientes con usuarios ficticios en el entorno local. Revisa sus ID en MySQL antes de vincularlos. Vuelve a iniciar sesión con cada proveedor después de crear el vínculo.

## 5. Evidencia para cerrar la épica

Realiza los intentos en una ventana privada nueva para cada proveedor. Una sesión anterior del proveedor puede satisfacer el segundo factor sin volver a solicitarlo.

| Prueba | Resultado esperado |
|---|---|
| Microsoft con una cuenta vinculada y segundo factor completado | HKW abre la sesión del usuario esperado y el registro de Entra confirma la política y la autenticación. |
| Google con una cuenta vinculada y segundo factor completado | HKW abre la sesión del usuario esperado y el administrador de Workspace confirma que la política cubre la cuenta y que la prueba satisfizo el segundo factor. |
| Abandonar el segundo factor en cada proveedor | HKW queda sin sesión y la API protegida deniega el acceso. |
| Usuario autenticado en el proveedor sin vínculo HKW | HKW deniega el acceso y mantiene cerrada la sesión. |
| Misma cuenta HKW vinculada con ambos proveedores | Ambos accesos muestran los mismos permisos. |
| Usuario del segundo cliente intenta acceder a la empresa del primero | La API devuelve 404 y los datos permanecen intactos. |

Registra en el roadmap el proveedor, la fecha, el resultado y la referencia a los registros de prueba. Conserva tokens, códigos, secretos e identificadores personales fuera del roadmap.
