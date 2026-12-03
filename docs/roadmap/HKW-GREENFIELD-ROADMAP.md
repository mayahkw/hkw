# HKW Platform — Roadmap Greenfield v2.0

Estado: desarrollo desde cero. HKW-00 completada, HKW-01 y HKW-02 pendientes de validación final, y HKW-03 a HKW-32 pendientes. No se requiere código de Globalia, NEXA ni MIA; sus conceptos se conservan como requisitos. Actualizado el 2026-12-02.

## Estado de avance

| Alcance | Estado | Nota |
|---|---|---|
| HKW-00 — Arranque greenfield | Completada | Kettle y MySQL verificados localmente. GitHub Actions aprobó la configuración inicial. |
| HKW-01 — Core y multiempresa | Pendiente de aceptación | Microsoft y Google integrados. Se pospuso la prueba de segundo factor con cuentas reales en ambos proveedores. |
| HKW-02 — Gestor modular | Pendiente de validación final | Criterios funcionales verificados localmente. Faltan PostgreSQL en CI y la prueba manual con una sesión real. |
| HKW-03 a HKW-32 | Pendientes | Sin iniciar. |

### Entorno local elegido

HKW se ejecuta directamente en Kettle con Apache, PHP y MySQL. Para trabajar en la plataforma, inicia Kettle y abre `https://hkw.test`. Laravel guarda la sesión y la caché en archivos locales. Docker queda como referencia de la configuración anterior.

GitHub Actions está configurado para comprobar las migraciones y las pruebas con MySQL y PostgreSQL. El desarrollo local sigue usando MySQL en Kettle.

## Decisiones iniciales
Monolito modular Laravel + Vue 3/TypeScript/Inertia/Pinia. Kettle y MySQL para desarrollo local. PostgreSQL y Redis para CI y como referencia para staging. Git, CI/CD y S3. Ant Design Vue como candidato; Electron y Python para MIA. Validar versiones estables y compatibilidad antes de fijar dependencias. Separar tenant (cliente SaaS) de empresa legal y sucursal. Núcleo obligatorio; módulos opcionales por tenant y empresa; permisos por usuario. API REST versionada y adaptadores externos. No crear microservicios hasta justificarlo.

## Estructura inicial del repositorio (propuesta)
```text
hkw/
  app/Core/
  modules/<Module>/
    hkw-module.json
    src/
    database/migrations/
    resources/
    tests/
  resources/js/
  apps/mia-desktop/
  services/mia-agent/
  contracts/
  docs/adr/
  tests/
  infra/
```

## Reglas de arquitectura
- Separar instalación global de activación por tenant y permisos por usuario. Desactivar no elimina datos; exportación y eliminación son operaciones independientes. Validar dependencias y migraciones compatibles.
- APIs versionadas, eventos con outbox, claves de idempotencia, transacciones y contratos de datos comunes. No compartir tablas internas sin contrato explícito.
- Identidad y aislamiento obligatorios en API, jobs, archivos, búsquedas, cachés y agentes. Cifrado, secretos fuera del código, mínimos privilegios y auditoría.
- Odoo: JSON-2 cuando disponible, adaptador RPC legado, webhooks y Bridge opcional solo donde se admitan módulos personalizados. Verificar plan, versión y permisos. Definir fuente de verdad por entidad/campo; no escribir directamente en su base de datos.
- IA: datos y cálculos verificables, referencias a fuentes, permisos por herramienta, aprobación de acciones sensibles, límites de consumo y protección contra instrucciones maliciosas. Consentimiento de grabación y retención configurable.
- Analytics: distinguir métricas propias y externas, atribución y deduplicación; GTM es instrumentación, no fuente principal de estadísticas. No sumar conversiones de plataformas sin conciliación.

## Backlog ejecutable

P0: fundamento; P1: piloto; P2: expansión. Las dependencias son puertas mínimas. Cada épica se divide en historias pequeñas; ninguna implica duración fija.

### HKW-00 — Arranque greenfield

- Prioridad: P0. Dependencias: ninguna. Estado: completada (2026-12-02).
- Tareas: inicializar Git y Laravel/Vue; configurar los entornos local y de CI; documentar staging; fijar versiones y convenciones; documentar ADR de tenancy y módulos; crear pruebas de humo y pipeline; preparar datos sintéticos.
- Aceptación: un clon limpio arranca con instrucciones reproducibles; migraciones y pruebas pasan en CI; ningún secreto versionado.
- Entregables: repositorio inicial, README, ADR, pipeline y evidencia de ejecución.
- Evidencia local previa: scaffold Laravel 13 / Vue 3 / TypeScript / Inertia / Pinia; Compose y estándares documentados; las pruebas, Pint, npm, build, migraciones SQLite y `.env` ignorado se habían verificado en ejecuciones anteriores.
- Evidencia Compose (2026-12-02): PHP 8.5.13; PostgreSQL 18 y Redis 8 saludables; Vite y Laravel levantados; tres migraciones aplicadas en PostgreSQL; Redis contestó `PONG`; `/up` y `/api/v1/health` respondieron desde el contenedor; `php artisan test` pasó (4 pruebas, 18 aserciones); Pint pasó en 28 archivos; `npm run build` completó con 773 módulos transformados; la sintaxis YAML del workflow y `docker compose config` validaron correctamente.
- Revisión Git (2026-12-02): el commit `042fc7a` está publicado en `main` y sincronizado con `origin/main`; el workflow CI terminó correctamente. El `Dockerfile` usa PHP 8.5 y `.env` sigue ignorado.
- Verificación local con Kettle (2026-12-02): inicio y archivo JavaScript con HTTP 200, ruta de estado activa, tres migraciones aplicadas en MySQL, compilación del frontend y 4 pruebas con 18 aserciones. Los contenedores de HKW estaban detenidos.
- Aceptación cumplida (2026-12-02): clon reproducible documentado y verificado previamente; migraciones y pruebas pasaron en GitHub Actions con PostgreSQL/Redis definidos por el workflow; revisión de secretos y exclusión de `.env` aprobadas. HKW-00 queda cerrada.

### HKW-01 — Core y multiempresa

- Prioridad: P0. Dependencias: HKW-00. Estado: pendiente de aceptación (2026-12-02).
- Alcance: Tenants, empresas, sucursales, usuarios, identidad OIDC, MFA, roles y permisos por registro.
- Tareas: Crear esquema tenants/companies/branches y membresías; implementar login, MFA y OIDC; aplicar políticas de acceso en API y jobs; probar dos tenants con usuarios cruzados.
- Criterio de aceptación: Pruebas de aislamiento entre empresas y acceso denegado por defecto.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

#### HKW-01 explicado en lenguaje sencillo

HKW-01 construirá la base para que varias organizaciones usen la misma plataforma sin ver la información de las demás:

1. **Acordar cómo se organiza cada cliente.** Un cliente de HKW es una cuenta; dentro de esa cuenta puede haber una o más empresas legales y sucursales. La dirección `hkw.test` solo sirve para entrar a la instalación local; no representa por sí sola a un cliente.
2. **Registrar personas y pertenencias.** Cada persona tendrá una cuenta y se indicará a qué cliente, empresa y sucursal pertenece, y qué puede hacer allí.
3. **Cerrar el acceso por defecto.** Una persona solo verá la información para la que recibió permiso. No tener permiso significa no entrar.
4. **Probar la separación.** Se crearán dos clientes de prueba con personas diferentes; se comprobará que nadie pueda ver o modificar la información del otro.
5. **Conectar el inicio de sesión seguro.** HKW ofrecerá Microsoft Entra ID y Google Workspace. Cada persona podrá elegir entre las opciones habilitadas para su organización. Ambas deberán cumplir el requisito de verificación en dos pasos.

#### Avance y evidencia de aceptación

- **Implementado.** Modelo cliente → empresa → sucursal en MySQL. Cada usuario requiere una membresía en la empresa y una asignación explícita para entrar a una sucursal. El rol lector consulta y el gestor puede cambiar el nombre de las sucursales asignadas. Al retirar la membresía de la empresa se eliminan sus asignaciones en sucursales.
- **Implementado.** La API comprueba la sesión, valida que los registros pertenezcan a la organización indicada y devuelve 404 si el usuario carece de acceso. El trabajo que cambia el nombre de una sucursal vuelve a comprobar la pertenencia y el permiso al ejecutarse.
- **Verificado.** 15 pruebas y 52 aserciones en MySQL de Kettle y en SQLite. Las pruebas cubren dos clientes, empresas del mismo cliente, sucursales de la misma empresa, acceso denegado por defecto y revocación de permisos. La migración se revirtió y se volvió a aplicar en una base MySQL temporal. Después se aplicó en la base local de HKW.
- **Identidad externa preparada.** La migración de vínculos de identidad se aplicó en MySQL de Kettle. El administrador puede vincular una identidad verificada de cada proveedor a una cuenta HKW existente. El vínculo usa proveedor, emisor e identificador estable. El correo no otorga acceso. Las dos identidades pueden apuntar a la misma cuenta y heredan sus permisos.
- **Verificación de identidad en base de datos.** 19 pruebas y 70 aserciones en MySQL y SQLite. Se comprobó que los dos vínculos pueden coexistir, que un vínculo no se reasigna a otra cuenta y que vincular no asigna acceso a empresas ni sucursales. La migración de identidad se revirtió y se reaplicó en una base MySQL temporal.
- **Inicio de sesión implementado.** Microsoft Entra ID y Google Workspace usan código de autorización con PKCE. HKW verifica firma, emisor, audiencia, vigencia, nonce y directorio o dominio antes de abrir sesión para una identidad vinculada. El proveedor aplica el segundo factor; habilitar el botón requiere la confirmación de su política por el administrador.
- **Pruebas automatizadas del acceso.** 38 pruebas y 265 aserciones pasaron en MySQL de Kettle y SQLite. Las pruebas usan respuestas de proveedor simuladas y tokens firmados para validar ambos accesos y el rechazo de sesiones inválidas. También pasaron la compilación del frontend y Pint. Kettle sirvió la pantalla de acceso por HTTPS en `hkw.test`.
- **Entorno para pruebas reales.** Kettle rechazó `localhost` como alias. La entrada HTTPS en `localhost:8443` usa Apache, PHP y la autoridad certificadora de Kettle, y comparte el MySQL de HKW. Las pantallas de acceso en `hkw.test` y `localhost:8443` devolvieron HTTP 200. La [guía de Microsoft Entra ID y Google Workspace](../acceptance/HKW-01-identidad.md) incluye las direcciones de retorno actualizadas.
- **Pendiente para cerrar HKW-01.** Completar en `.env` los datos de ambos registros de prueba y comprobar inicios de sesión reales con segundo factor en los dos proveedores. Registrar la evidencia y ejecutar CI en PostgreSQL para estos cambios.
- **Reversión.** Retirar primero el código que usa las tablas. Revertir `2026_12_02_230539_create_federated_identities_table` elimina los vínculos externos. Revertir `2026_12_02_224410_create_organization_tables` elimina los clientes, empresas, sucursales y membresías. Usar una base descartable o respaldar los datos y verificar las dependencias.

La persona responsable del proyecto autorizó iniciar HKW-02 durante la espera. La aceptación de HKW-01 todavía requiere las dos pruebas de segundo factor con cuentas reales.

### HKW-02 — Gestor modular

- Prioridad: P0. Dependencias: HKW-01. Estado: pendiente de validación final (2026-12-02), con el inicio autorizado mientras se verifica el segundo factor.
- Alcance: Manifiesto hkw-module.json, dependencias, versiones, migraciones, licencias, flags y menús.
- Tareas: Definir esquema del manifiesto y registro; resolver grafo de dependencias y versiones; implementar activación transaccional por tenant y menú dinámico; probar desactivación con datos y dependientes.
- Criterio de aceptación: Activar/desactivar por empresa sin pérdida de datos; bloquear dependencias incompatibles.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

#### Avance y decisiones

- **Catálogo.** HKW lee archivos `modules/*/hkw-module.json` incluidos en el despliegue. `id`, `name` y `version` identifican el módulo. `requires` fija las versiones exactas de dependencias. `features` declara las funciones y sus roles iniciales. `menu` puede exigir una función. `licenseRequired`, `migrations` y `upgradeFrom` declaran la licencia, las migraciones requeridas y las versiones desde las que se permite actualizar.
- **Activación por empresa.** El gestor de una empresa puede activar y desactivar módulos instalados mediante la API. Cada cambio se guarda en una transacción. Un módulo solo puede activarse si sus dependencias están activas en esa empresa y coinciden sus versiones. Un módulo activo bloquea la desactivación de sus dependencias.
- **Datos y navegación.** La desactivación conserva la fila de estado y su versión, y actualiza exclusivamente la tabla del gestor. La API devuelve entradas de menú para los módulos habilitados y compatibles. Un cambio de versión instalada queda bloqueado para activación hasta que exista un procedimiento de actualización.
- **Verificado.** 45 pruebas y 315 aserciones en MySQL de Kettle y SQLite. Los casos del gestor cubren permisos, aislamiento por empresa, activación, desactivación, versiones incompatibles y ciclos. Se probó la reversión en MySQL temporal y se aplicó la migración en Kettle. La API de módulos devolvió 401 sin sesión.
- **Pantalla y módulo de ejemplo.** La pantalla **Módulos** lista las empresas asignadas al usuario. En una empresa, el gestor puede activar o desactivar **Notas de ejemplo** y el lector puede consultar la nota mientras el módulo esté activo. El menú solo enlaza módulos disponibles y el acceso directo a la nota devuelve 404 cuando el módulo está inactivo.
- **Prueba funcional.** Iniciar sesión, abrir **Módulos**, elegir una empresa donde se tenga rol gestor, activar **Notas de ejemplo**, abrir el módulo y guardar una nota. Volver al gestor, desactivar el módulo y comprobar que desaparece del menú. Reactivarlo y abrir de nuevo la nota para confirmar que el texto sigue ahí.
- **Evidencia de la pantalla.** 49 pruebas y 449 aserciones en MySQL de Kettle y SQLite. Las pruebas de las rutas web con sesión de prueba guardaron una nota de dos líneas, bloquearon su lectura y escritura al desactivar el módulo y recuperaron el texto exacto al reactivarlo. También verificaron los permisos y la separación entre empresas. Pasaron la compilación de Vue y la reversión de la migración en MySQL temporal. La migración quedó aplicada en Kettle y `hkw.test/modules` redirigió al acceso sin sesión. La prueba manual con una sesión real sigue pendiente de habilitar un proveedor de HKW-01.
- **Administración y licencias.** El operador de HKW otorga el rol de administración por cliente con `php artisan hkw:module-control grant-admin ID_CLIENTE ID_USUARIO --no-interaction` y lo retira con `revoke-admin`. Desde **Módulos → Administración por cliente**, el administrador permite o bloquea módulos para su cliente y ajusta cada función por usuario y empresa. La licencia se emite desde operación con `php artisan hkw:module-control license ID_CLIENTE ID_MODULO --through=AAAA-MM-DD --no-interaction` y se revoca con `revoke-license`. La fecha es el último día válido en UTC. Una licencia vencida o un bloqueo suspende el acceso y el menú del módulo y de sus dependientes. Restaurar la licencia o el permiso recupera las activaciones guardadas.
- **Permisos por función.** El administrador puede permitir, denegar o volver al permiso del rol. El vínculo de empresa sigue siendo obligatorio. En **Notas de ejemplo**, la lectura y la edición se controlan de forma independiente. La edición también exige lectura. Las excepciones se eliminan al retirar la membresía. La API y las pantallas comparten las reglas.
- **Actualización por empresa.** Publicar código y manifiestos revisados, respaldar los datos y aplicar las migraciones con `php artisan migrate --no-interaction`. Ejecutar `php artisan hkw:module-upgrade ID_EMPRESA ID_MODULO --no-interaction` para cada estado de la versión anterior. HKW valida el origen, las migraciones, la licencia y las dependencias. Si un dependiente activo sigue fijado a una versión incompatible, debe desactivarse antes. La actualización conserva el estado de activación y los datos. **Notas de ejemplo 1.1.0** añade un número de revisión a las notas existentes.
- **Evidencia final local (2026-12-02).** 54 pruebas y 577 aserciones en MySQL de Kettle y SQLite. Se verificaron el vencimiento y la revocación de licencias, el aislamiento del administrador, los permisos de lectura y edición, y el rechazo de actualizaciones sin sus migraciones o con dependientes incompatibles. En MySQL temporal se insertó una nota con el esquema anterior, se aplicó la migración y se actualizó el módulo de 1.0.0 a 1.1.0. El contenido y la activación se conservaron. Pasaron Pint y la compilación frontend. Se aplicaron ambas migraciones en la base local de Kettle y se comprobó el acceso al sitio.
- **Validación final.** La CI incluye MySQL 8.4 y PostgreSQL 18. La [guía de sesión real para HKW-02](../acceptance/HKW-02-sesion-real.md) describe cómo probar la conservación de notas, el bloqueo por cliente y los permisos de edición. La prueba manual está pendiente de habilitar un proveedor de HKW-01. HKW-03 sigue pendiente.
- **Reversión.** Retirar las rutas y el código correspondiente antes de revertir migraciones. Respaldar datos, controles y estados de versión. La reversión de la revisión de notas elimina solo ese campo. Revertir la creación de notas, controles o estados elimina los registros de esas tablas. Para volver a una versión anterior, restaurar el respaldo compatible con el código anterior. El comando de actualización solo admite avances.

### HKW-03 — Infraestructura y seguridad

- Prioridad: P0. Dependencias: HKW-01. Estado: pendiente.
- Alcance: CI/CD, entornos, colas, scheduler, almacenamiento S3, auditoría, observabilidad, backups y recuperación.
- Tareas: Configurar CI/CD, Redis, workers, scheduler y S3 local; implementar auditoría, métricas y alertas; automatizar backups y ejecutar restauración en staging.
- Criterio de aceptación: Restauración ensayada; despliegue y rollback documentados.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-04 — Datos maestros y eventos

- Prioridad: P0. Dependencias: HKW-01, HKW-03. Estado: pendiente.
- Alcance: Contactos, empresas, productos, variantes, UoM, monedas, impuestos, identificadores externos, outbox.
- Tareas: Diseñar contratos de contactos, productos y monedas; implementar CRUD y catálogos; crear outbox y consumidores idempotentes; probar integridad y reenvíos.
- Criterio de aceptación: Contratos versionados; eventos idempotentes; integridad referencial.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-05 — Studio y personalización

- Prioridad: P0. Dependencias: HKW-02, HKW-04. Estado: pendiente.
- Alcance: Modelos, campos, vistas, formularios, objetos personalizados, plantillas y permisos.
- Tareas: Crear metamodelo y tipos de campo; generar formularios y vistas; implementar validación, permisos y versiones de configuración; probar publicación y reversión.
- Criterio de aceptación: Crear objeto y vista sin código; validar permisos también en API.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-06 — Workflows y automatizaciones

- Prioridad: P0. Dependencias: HKW-05. Estado: pendiente.
- Alcance: Motor de estados, reglas, aprobaciones, eventos, acciones, scheduler y webhooks.
- Tareas: Definir estados y DSL de reglas; construir editor visual y ejecutor de jobs; implementar aprobaciones, límites, reintentos y webhooks firmados; probar ciclos y fallos.
- Criterio de aceptación: Flujo con aprobación, reintento y trazabilidad; prevención de ciclos.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-07 — Integraciones y Odoo

- Prioridad: P0. Dependencias: HKW-03, HKW-04, HKW-06. Estado: pendiente.
- Alcance: Connector Builder, JSON-2, RPC legado, webhooks, mapeos Studio, Bridge opcional, OAuth y secretos.
- Tareas: Crear almacén cifrado de credenciales y adaptadores; descubrir capacidades Odoo; implementar mapeo y sincronización incremental; probar conflictos, reintentos y Bridge opcional.
- Criterio de aceptación: Sincronización incremental y bidireccional sin duplicados; conflictos visibles; pruebas por versión y hosting.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-08 — Organización y diagnóstico

- Prioridad: P1. Dependencias: HKW-05, HKW-06. Estado: pendiente.
- Alcance: Departamentos, puestos, responsabilidades, diagnóstico, procesos, procedimientos y planes de mejora.
- Tareas: Modelar organigrama, procesos y diagnóstico; implementar matrices de responsabilidad y hallazgos; vincular planes de mejora a actividades.
- Criterio de aceptación: Diagnóstico convertido en plan con responsables e indicadores.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-09 — Proyectos y actividades

- Prioridad: P1. Dependencias: HKW-08. Estado: pendiente.
- Alcance: Gantt, Kanban, dependencias, hitos, tiempos, recursos, costos, seguimiento y archivos.
- Tareas: Crear proyectos, tareas y dependencias; implementar Gantt/Kanban, tiempos y bloqueos; añadir costos, hitos y seguimiento.
- Criterio de aceptación: Proyecto completo con tareas, bloqueos, avance y rentabilidad.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-10 — Documentos y conocimiento

- Prioridad: P1. Dependencias: HKW-05, HKW-08. Estado: pendiente.
- Alcance: Versiones, publicación, vigencia, enterado, wiki, búsqueda, OCR opcional, firma y Document Builder.
- Tareas: Implementar almacenamiento versionado y ACL; crear publicación, vigencia y enterado; construir wiki, búsqueda y plantillas; validar firma según proveedor.
- Criterio de aceptación: Acceso por permisos; historial y evidencia de aprobación.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-11 — Compras y proveedores

- Prioridad: P1. Dependencias: HKW-04, HKW-06. Estado: pendiente.
- Alcance: Solicitudes, cotizaciones, acuerdos, aprobaciones, órdenes, evaluación y portal.
- Tareas: Crear solicitudes, RFQ y órdenes; implementar aprobaciones y acuerdos; conectar recepciones y portal proveedor.
- Criterio de aceptación: Flujo solicitud a recepción con trazabilidad y autorización.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-12 — Inventario y logística

- Prioridad: P1. Dependencias: HKW-11. Estado: pendiente.
- Alcance: WMS, ubicaciones, lotes, series, caducidades, FIFO/FEFO, reservas, códigos de barras, rutas y entregas.
- Tareas: Crear libro de movimientos, ubicaciones y reservas; implementar lotes, series y reglas FIFO/FEFO; añadir escaneo y entregas; probar concurrencia.
- Criterio de aceptación: Recepción, transferencia y despacho conciliados; pruebas de concurrencia.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-13 — Manufactura y PLM

- Prioridad: P1. Dependencias: HKW-12, HKW-09. Estado: pendiente.
- Alcance: LdM multinivel, piezas, OF, OT, centros, Shop Floor, MPS, ECO, subcontratación, desperdicios, OEE.
- Tareas: Modelar LdM, revisiones, OF, piezas y OT; implementar capacidad, MPS y Shop Floor; registrar consumos, desperdicios, subcontratación y costos.
- Criterio de aceptación: Orden de fabricación completa con consumo, calidad y costo; integración Odoo validada.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-14 — Calidad y mantenimiento

- Prioridad: P1. Dependencias: HKW-13. Estado: pendiente.
- Alcance: Inspecciones, no conformidades, CAPA, equipos, preventivo, correctivo, calibración, activos y flotillas.
- Tareas: Crear puntos de control, inspecciones y CAPA; modelar activos y planes preventivos; implementar órdenes de mantenimiento y calibración.
- Criterio de aceptación: Incidencia vinculada a acción correctiva y mantenimiento verificable.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-15 — Recursos humanos

- Prioridad: P1. Dependencias: HKW-08, HKW-06. Estado: pendiente.
- Alcance: Empleados, asistencia BioTime, turnos, ausencias, competencias, reclutamiento, LMS, evaluaciones, nómina localizada.
- Tareas: Crear expedientes y turnos; integrar asistencia y ausencias; añadir competencias, reclutamiento y LMS; separar nómina localizada como entrega posterior.
- Criterio de aceptación: Asistencia conciliada y acceso restringido a datos sensibles; nómina validada por especialista.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-16 — Cumplimiento y legal

- Prioridad: P1. Dependencias: HKW-10, HKW-14. Estado: pendiente.
- Alcance: ISO, NOM/STPS, riesgos, auditorías, requisitos, contratos, expedientes, Legal Hold y evidencias.
- Tareas: Crear catálogo de requisitos y matrices; vincular riesgos, evidencias y auditorías; implementar expedientes legales y retención.
- Criterio de aceptación: Matriz requisito-evidencia y auditoría con acciones de seguimiento.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-17 — Finanzas

- Prioridad: P2. Dependencias: HKW-04, HKW-11, HKW-12. Estado: pendiente.
- Alcance: Presupuestos, gastos, tesorería, costos, contabilidad analítica, activos, conciliación, consolidación, CFDI y localizaciones.
- Tareas: Crear plan contable y libro de doble partida; implementar impuestos, moneda, gastos y presupuestos; integrar bancos, conciliación y CFDI; validar con especialistas.
- Criterio de aceptación: Asientos balanceados y conciliación; validación fiscal externa antes de producción.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-18 — CRM y ventas NEXA

- Prioridad: P1. Dependencias: HKW-04, HKW-06. Estado: pendiente.
- Alcance: Contactos, empresas, oportunidades, pipeline, cotizaciones, listas de precios, comisiones y portal cliente.
- Tareas: Crear pipeline, actividades y asignaciones; implementar cotizaciones, pedidos y precios; conectar contactos y portal cliente.
- Criterio de aceptación: Prospecto a pedido con historial y permisos.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-19 — Comunicaciones NEXA

- Prioridad: P1. Dependencias: HKW-18, HKW-03. Estado: pendiente.
- Alcance: Buzones compartidos, correo, WhatsApp, chat, calendarios Google/Microsoft, notificaciones, consentimiento.
- Tareas: Implementar buzones autorizados y OAuth; crear hilos, chat y WhatsApp; sincronizar calendarios y preferencias; probar revocación y deduplicación.
- Criterio de aceptación: Enviar/recibir con identidad autorizada; sincronización calendario sin duplicados.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-20 — Marketing NEXA

- Prioridad: P1. Dependencias: HKW-19. Estado: pendiente.
- Alcance: Segmentación, email marketing, plantillas multilenguaje, campañas, UTM, smart links, QR, formularios, encuestas y eventos.
- Tareas: Crear segmentos y plantillas por idioma; implementar campañas, formularios, QR y enlaces; registrar entregas, bajas y métricas; probar límites y consentimiento.
- Criterio de aceptación: Campaña con consentimiento, baja, métricas y atribución documentada.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-21 — CMS y PIM

- Prioridad: P1. Dependencias: HKW-18, HKW-05. Estado: pendiente.
- Alcance: Constructor visual, dominios, idiomas, SEO, blogs, galerías privadas, catálogos y variantes.
- Tareas: Crear modelos de páginas, bloques y dominios; implementar editor, publicación y SEO; conectar PIM, galerías y permisos.
- Criterio de aceptación: Publicar sitio multilenguaje con control de acceso y rollback.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-22 — Ecommerce

- Prioridad: P1. Dependencias: HKW-21, HKW-12. Estado: pendiente.
- Alcance: Carrito, pedidos, pagos, envíos, promociones, suscripciones, fidelización, devoluciones y stock.
- Tareas: Crear carrito y checkout; integrar pagos y envíos; implementar promociones, devoluciones y fidelización; probar webhooks y reservas.
- Criterio de aceptación: Compra de prueba de extremo a extremo; pago idempotente y devolución conciliada.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-23 — POS

- Prioridad: P2. Dependencias: HKW-22, HKW-12. Estado: pendiente.
- Alcance: Cajas, arqueos, tickets, lectores, pagos, modo offline, devoluciones, comandas y sincronización.
- Tareas: Crear sesiones de caja y tickets; integrar lectores e impresoras; implementar cola offline y reconciliación; probar cierres, devoluciones y stock.
- Criterio de aceptación: Venta offline y posterior sincronización sin duplicar; cierre conciliado.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-24 — Servicios y soporte

- Prioridad: P2. Dependencias: HKW-09, HKW-18. Estado: pendiente.
- Alcance: Help Desk, SLA, garantías, servicios en campo, alquileres, reservaciones y portales.
- Tareas: Crear tickets, SLA y garantías; implementar agenda y asignación de técnicos; añadir alquileres y reservas con control de disponibilidad.
- Criterio de aceptación: Ticket a resolución con SLA; reserva sin doble asignación.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-25 — Analytics propio

- Prioridad: P1. Dependencias: HKW-03, HKW-04. Estado: pendiente.
- Alcance: SDK web, eventos servidor, sesiones, consentimiento, UTM, conversiones, métricas operativas y retención.
- Tareas: Crear SDK web y endpoint de eventos; implementar consentimiento, sesiones y UTM; deduplicar eventos y aplicar retención; probar métricas propias.
- Criterio de aceptación: Eventos verificables, deduplicados y aislados por tenant; exclusión de datos sensibles.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-26 — Data Warehouse e integraciones marketing

- Prioridad: P1. Dependencias: HKW-25, HKW-07. Estado: pendiente.
- Alcance: GA4, GTM, Google Ads, Search Console, Merchant Center, Meta Ads/Pixel/CAPI; Clarity y otros opcionales.
- Tareas: Crear conectores GA4, Ads, Search Console, Merchant y Meta; implementar inventario GTM; normalizar datos, cuotas y monedas; conciliar atribución.
- Criterio de aceptación: Ingesta incremental, cuotas, moneda/zona horaria, conciliación de métricas y frescura visible.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-27 — BI y reportes

- Prioridad: P1. Dependencias: HKW-26. Estado: pendiente.
- Alcance: Report Builder, dashboards, hojas de cálculo, KPI, OKR, BSC, informes programados.
- Tareas: Crear catálogo de métricas y consultas; implementar editor de dashboards, KPI y reportes; programar exportaciones y alertas.
- Criterio de aceptación: Indicadores reproducibles con fuente, periodo y filtros; exportación PDF/CSV.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-28 — AI Core

- Prioridad: P1. Dependencias: HKW-10, HKW-27. Estado: pendiente.
- Alcance: Gateway de modelos, RAG con ACL, herramientas, Agent Builder, evaluación, costos, auditoría y aprobación humana.
- Tareas: Crear gateway de modelos y RAG con ACL; registrar herramientas y agentes; implementar aprobaciones, presupuestos y evaluaciones; probar inyección y aislamiento.
- Criterio de aceptación: Pruebas de fuga entre tenants, inyección de prompts y acciones no autorizadas.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-29 — MIA reuniones

- Prioridad: P1. Dependencias: HKW-28, HKW-19. Estado: pendiente.
- Alcance: Desktop Electron/Vue, Python Agent Core, captura autorizada, cifrado, transcripción, diarización, resúmenes y acuerdos.
- Tareas: Crear cliente Electron y servicio Python; implementar captura consentida, cifrado y cola offline; transcribir, identificar hablantes y generar minuta revisable.
- Criterio de aceptación: Reunión de prueba con consentimiento, minuta revisable y eliminación conforme a política.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-30 — MIA agentes y voz

- Prioridad: P1. Dependencias: HKW-29, HKW-09, HKW-07. Estado: pendiente.
- Alcance: Teams/Meet/Zoom/Webex según APIs y permisos, tareas, consultas, voz, agentes por área y acciones autorizadas.
- Tareas: Validar APIs y permisos por plataforma; implementar consultas, voz y herramientas autorizadas; convertir acuerdos en tareas; probar aprobación y cancelación.
- Criterio de aceptación: Acuerdos a tareas sin duplicados; acciones sensibles requieren aprobación; pruebas por proveedor.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-31 — SaaS y comercialización

- Prioridad: P2. Dependencias: HKW-02, HKW-03, HKW-28. Estado: pendiente.
- Alcance: Suscripciones, medición de uso, facturación, onboarding, paquetes industriales, SDK y marketplace.
- Tareas: Crear planes, derechos y medición de uso; implementar onboarding y facturación SaaS; definir SDK, paquetes y revisión de extensiones.
- Criterio de aceptación: Alta de tenant, cambio de plan, exportación y baja; extensiones verificadas.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-32 — Pilotos y lanzamiento

- Prioridad: P1. Dependencias: HKW-31. Estado: pendiente.
- Alcance: Pilotos por industria, migración, capacitación, pruebas de carga, accesibilidad, soporte y recuperación.
- Tareas: Preparar datos sintéticos y pilotos; ejecutar UAT, carga y seguridad; capacitar usuarios y ensayar recuperación; publicar con soporte y monitoreo.
- Criterio de aceptación: UAT firmada, seguridad revisada, rollback ensayado y monitoreo operativo.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

## Diccionario inicial Odoo
| HKW | Odoo |
|---|---|
| Empresas/contactos | res.company / res.partner |
| Productos/variantes | product.template / product.product |
| Ventas/CRM | sale.order / crm.lead |
| Compras | purchase.order |
| Inventario | stock.warehouse / stock.picking / stock.move |
| Manufactura | mrp.bom / mrp.production / mrp.workorder / mrp.workcenter |
| Proyectos | project.project / project.task |
| RH | hr.employee / hr.attendance |
| Finanzas | account.move / account.payment |
| POS | pos.order |
| Calidad/mantenimiento | quality.check / maintenance.equipment |
| Documentos/actividades | ir.attachment / mail.activity |

Verificar modelos y campos en cada instalación; incluir campos Studio, reglas multiempresa, mapeo de estados, bajas lógicas, reconciliación periódica y pruebas de contrato.

## Hitos de entrega y orden de ejecución

| Fase | Épicas | Puerta de salida |
|---|---|---|
| 00 | 00 | Entorno reproducible |
| 01 | 01, 03 | Identidad y aislamiento verificados |
| 02 | 02 | Módulo piloto activable por empresa |
| 03 | 04 | Datos maestros y eventos |
| 04 | 05 | Objeto configurable |
| 05 | 06, 07 | Automatización y conector de prueba |
| 06 | 08–10 | Gestión y conocimiento |
| 07 | 18, 19 | CRM y comunicaciones |
| 08 | 20–22 | Marketing, CMS y tienda (checkout tras inventario) |
| 09 | 11, 12, 23 | Compras, inventario y POS |
| 10 | 13, 14, 24 | Operaciones y servicios |
| 11 | 15, 16 | RH y cumplimiento |
| 12 | 17 | Finanzas validadas |
| 13 | 25–27 | Analítica reproducible |
| 14 | 28 | IA con permisos |
| 15 | 29, 30 | MIA con consentimiento |
| 16 | 31 (paquetes) | Configuraciones industriales |
| 17 | 31 (SaaS), 32 | Lanzamiento |

Las fases son líneas de trabajo, no una secuencia rígida: ejecutar dependencias antes de cada entrega. Instrumentar eventos desde HKW-04; habilitar un piloto CRM/proyectos antes de completar todos los módulos. No fijar fechas sin capacidad del equipo.

## Primer sprint: backlog de arranque

| Historia | Entrega | Validación |
|---|---|---|
| 00.1 | Git, README y ADR | Clon limpio |
| 00.2 | Docker y configuración local | Servicios saludables |
| 00.3 | Laravel/Vue y navegación base | Pantalla y API de salud |
| 00.4 | CI y pruebas de humo | Pipeline verde |
| 01.1 | Tenants, empresas, sucursales | Migraciones y fixtures |
| 01.2 | Membresías y políticas | Acceso cruzado rechazado |
| 01.3 | Selector de empresa | Contexto validado en servidor |
| 02.1 | Manifiesto y módulo demo | Activación aislada |

No iniciar módulos de negocio hasta validar aislamiento y activación. Dividir el sprint si la capacidad no alcanza.

## Definition of Done
Pruebas unitarias, integración, E2E y aislamiento multiempresa; revisión de seguridad y permisos; migraciones y rollback; accesibilidad básica; observabilidad; documentación de API y usuario; aceptación del responsable funcional. No marcar completado por mera generación de código.

## Protocolo Codex
Leer este archivo y ADR; seleccionar una historia; proponer cambios y pruebas; implementar únicamente el alcance; ejecutar pruebas; registrar evidencia, archivos modificados, riesgos y rollback; actualizar estado. No declarar completado sin evidencia. No importar código histórico como requisito. No ejecutar acciones externas reales en pruebas.

## Limitaciones
Basado en el roadmap v1 y requisitos de la conversación. Arquitectura, fases y tareas son propuestas; versiones, licencias, APIs externas y normativa requieren validación. No se ha implementado código ni inspeccionado repositorios históricos. Referencia Odoo: https://www.odoo.com/documentation/19.0/ .
