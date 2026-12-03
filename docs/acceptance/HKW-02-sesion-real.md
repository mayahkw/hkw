# HKW-02 · Validación del gestor con una sesión real

## 1. Prepara una cuenta de prueba

1. Enciende Kettle con PHP 8.5 y MySQL. Para probar con los registros locales actuales, abre HKW desde [localhost:8443/login](https://localhost:8443/login). Si la dirección está apagada, ejecuta `sh infra/kettle-oidc-local.sh start` desde el repositorio.
2. Habilita Microsoft o Google siguiendo la [guía de identidad](HKW-01-identidad.md). Un proveedor basta para comprobar HKW-02 en el navegador. HKW-01 conserva su propia prueba pendiente con ambos proveedores.
3. Usa una empresa de prueba y un usuario de HKW con rol **Gestor** en esa empresa. Si todavía no tienes cuentas ficticias, ejecuta una sola vez desde el repositorio:

   ```sh
   php artisan db:seed --class=TenantSeeder --no-interaction
   ```

   Esto crea **Cliente ejemplo Norte** y **Cliente ejemplo Sur**, con una empresa y un gestor en cada uno. En el visor MySQL de Kettle, consulta `tenants`, `companies` y `company_user` para identificar el cliente, la empresa y el ID del gestor. Usa únicamente cuentas de prueba.
4. Desde el navegador, entra con la cuenta de prueba del proveedor y completa el segundo factor. Si HKW indica que la identidad aún no está vinculada, vincula el identificador verificado con el ID del gestor según la [guía de identidad](HKW-01-identidad.md) y repite el acceso. Guarda los identificadores y secretos en la Mac.

## 2. Comprueba que activar y desactivar conserva la nota

1. En la pantalla de sesión iniciada, pulsa **Abrir gestor de módulos** y elige la empresa de prueba.
2. En **Notas de ejemplo**, pulsa **Activar**. Comprueba que aparezca el enlace del módulo. Ábrelo y guarda una nota de dos líneas que puedas reconocer.
3. Vuelve al gestor y pulsa **Desactivar**. Comprueba que el enlace desaparezca. Si intentas volver a abrir la URL de la nota directamente, debe mostrar que el recurso no está disponible.
4. Pulsa **Activar** otra vez y abre el módulo. Confirma que ambas líneas se conservaron tal cual. Edita el texto y confirma que aumenta el número de revisión.

## 3. Comprueba los controles del cliente

1. Desde el repositorio, otorga la administración del cliente de prueba al mismo usuario. Sustituye ambos valores por los ID encontrados antes:

   ```sh
   php artisan hkw:module-control grant-admin ID_CLIENTE ID_USUARIO --no-interaction
   ```

2. En el gestor, vuelve a la lista de empresas y abre **Administración por cliente**. En el cliente de prueba, pulsa **Bloquear** en **Notas de ejemplo**. Vuelve a la empresa y comprueba que el módulo queda sin acceso. Pulsa **Permitir** en el panel del cliente y comprueba que la nota vuelve a estar disponible.
3. En **Permisos por función**, elige la empresa y el usuario de prueba. Selecciona **Denegar** en **Editar**. Abre las notas y confirma que puedes leerlas y que desaparece el control de edición. Regresa al panel y selecciona **Según su rol** para restaurar el permiso de gestor.
4. Si tienes un segundo usuario de prueba de otro cliente, inicia otra sesión privada con esa cuenta. La empresa original no debe aparecer en la lista y su URL directa no debe abrirse.

Registra fecha, proveedor utilizado, empresa ficticia y resultado de cada paso. Comparte únicamente esa evidencia. El ensayo de licencia y actualización de versiones se verifica con la suite y con la evidencia MySQL del roadmap.
