# HKW Platform — Roadmap Greenfield v2.0

Estado: propuesta de desarrollo desde cero. HKW-00 en progreso; las demás épicas pendientes. No se requiere código de Globalia, NEXA ni MIA; sus conceptos se conservan como requisitos. Actualizado el 2026-12-02.

## Estado de avance

| Alcance | Estado | Nota |
|---|---|---|
| HKW-00 — Arranque greenfield | En progreso | Compose local validado y workflow de CI creado; falta publicar los cambios y confirmar el pipeline en el remoto. |
| HKW-01 a HKW-32 | Pendientes | No se inicia HKW-01 hasta cerrar la aceptación de HKW-00. |

Revisión del entorno (2026-12-02): existe el commit local `387f464` (`Inicio`) en `main` y `origin` apunta a `https://github.com/mayahkw/hkw.git`. SourceTree llegó al remoto al intentar publicar los cambios, pero GitHub rechazó el push porque la credencial OAuth no tiene el scope `workflow`; ningún cambio de ese push quedó publicado. Docker Desktop quedó activo. El vhost `hkw.test` de Kettle se había verificado antes con configuración local, pero el `.env` actual se creó desde `.env.example` para Compose y apunta a los servicios `postgres` y `redis`; esa configuración está dirigida a Docker. La aceptación local de Compose ya pasó; la ejecución del pipeline en remoto sigue pendiente.

## Decisiones iniciales
Monolito modular Laravel + Vue 3/TypeScript/Inertia/Pinia + PostgreSQL; Redis, S3, Docker, Git, CI/CD. Ant Design Vue como candidato; Electron y Python para MIA. Validar versiones estables y compatibilidad antes de fijar dependencias. Separar tenant (cliente SaaS) de empresa legal y sucursal. Núcleo obligatorio; módulos opcionales por tenant y empresa; permisos por usuario. API REST versionada y adaptadores externos. No crear microservicios hasta justificarlo.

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

- Prioridad: P0. Dependencias: ninguna. Estado: en progreso (2026-12-02).
- Tareas: inicializar Git y Laravel/Vue; configurar Docker con PostgreSQL y Redis; crear entornos local, CI y staging; fijar versiones y convenciones; documentar ADR de tenancy y módulos; crear pruebas de humo y pipeline; preparar datos sintéticos.
- Aceptación: un clon limpio arranca con instrucciones reproducibles; migraciones y pruebas pasan en CI; ningún secreto versionado.
- Entregables: repositorio inicial, README, ADR, pipeline y evidencia de ejecución.
- Evidencia local previa: scaffold Laravel 13 / Vue 3 / TypeScript / Inertia / Pinia; Compose y estándares documentados; las pruebas, Pint, npm, build, migraciones SQLite y `.env` ignorado se habían verificado en ejecuciones anteriores.
- Evidencia Compose (2026-12-02): PHP 8.5.13; PostgreSQL 18 y Redis 8 saludables; Vite y Laravel levantados; tres migraciones aplicadas en PostgreSQL; Redis contestó `PONG`; `/up` y `/api/v1/health` respondieron desde el contenedor; `php artisan test` pasó (4 pruebas, 18 aserciones); Pint pasó en 28 archivos; `npm run build` completó con 773 módulos transformados; la sintaxis YAML del workflow y `docker compose config` validaron correctamente.
- Revisión Git (2026-12-02): el commit `387f464` está local. El `Dockerfile` se cambió de PHP 8.4 a 8.5 para coincidir con el estándar del proyecto y quedó modificado después del commit. `.env` sigue ignorado.
- Diagnóstico Kettle (2026-12-02): el virtual host `hkw.test` apunta a `public/` y SSL está configurado. El error `getaddrinfo for redis failed` se corrigió en el `.env` local usando cache/sesión en archivo y cola síncrona; el navegador ya renderiza la página inicial. La configuración local usa MySQL, mientras CI y el stack de referencia siguen usando PostgreSQL/Redis.
- Pendiente para aceptar: publicar los cambios cuando haya conectividad con el remoto y ejecutar `.github/workflows/ci.yml` con PostgreSQL/Redis en GitHub Actions. El workflow ya está definido, pero su resultado remoto sigue sin verificarse.

### HKW-01 — Core y multiempresa

- Prioridad: P0. Dependencias: HKW-00. Estado: pendiente.
- Alcance: Tenants, empresas, sucursales, usuarios, identidad OIDC, MFA, roles y permisos por registro.
- Tareas: Crear esquema tenants/companies/branches y membresías; implementar login, MFA y OIDC; aplicar políticas de acceso en API y jobs; probar dos tenants con usuarios cruzados.
- Criterio de aceptación: Pruebas de aislamiento entre empresas y acceso denegado por defecto.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

### HKW-02 — Gestor modular

- Prioridad: P0. Dependencias: HKW-01. Estado: pendiente.
- Alcance: Manifiesto hkw-module.json, dependencias, versiones, migraciones, licencias, flags y menús.
- Tareas: Definir esquema del manifiesto y registro; resolver grafo de dependencias y versiones; implementar activación transaccional por tenant y menú dinámico; probar desactivación con datos y dependientes.
- Criterio de aceptación: Activar/desactivar por empresa sin pérdida de datos; bloquear dependencias incompatibles.
- Entregables: código nuevo revisado, pruebas automatizadas, documentación técnica y funcional, evidencia de aceptación y procedimiento de rollback.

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
