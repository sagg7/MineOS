# MineOS

## Escenarios de Uso y Flujo de Datos

Fecha de corte: 2026-05-18

## Proposito

Este documento resume, en lenguaje cliente-friendly, como funciona cada proceso actualmente desarrollado en MineOS:

- donde nace la data
- que actor la captura o la autoriza
- por que medio entra
- como se procesa
- donde se muestra
- que salida genera
- que modulo o proceso alimenta despues

La intencion es facilitar validacion funcional, correccion de reglas y conversaciones de mejora con su equipo.

## Superficies del sistema

### Web

- Panel Filament para supervision, administracion, seguridad, reporting y workflows.
- CRUDs operativos y extendidos.
- Consolas de auditoria, conflictos, notificaciones y action center.

### Mobile

- Captura de campo.
- Flujo offline-first para operacion base.
- Login, dashboard, alta de turno, detalle, incidencias, produccion, evidencias, cierre, validacion y conflictos.

## Actores base

| Actor | Responsabilidad principal | Superficie habitual |
| --- | --- | --- |
| Supervisor de turno | Abre, da seguimiento y cierra turnos | Mobile / Web |
| Capturista de campo | Registra incidencias, produccion y evidencias | Mobile |
| Validador / coordinacion | Revisa y decide validacion del turno | Web |
| Topografia | Concilia mediciones contra lo reportado | Web |
| Operaciones administrativas / nomina | Revisa pre-nomina operativa | Web |
| Almacenista | Solicita, despacha y recibe materiales | Web |
| Compras | Atiende requisiciones aprobadas y seguimiento a pedido | Web |
| Seguridad / medio ambiente | Registra hallazgos y cumplimiento | Web |
| Gerencia / coordinacion | Consulta reporting, action center y alertas | Web |
| Administrador del sistema | Administra usuarios, roles, permisos y catalogos | Web |

## Flujo general de punta a punta

```mermaid
flowchart LR
    A["Captura en Mobile o Web"] --> B["Persistencia en Laravel / Postgres"]
    B --> C["Reglas y estados del dominio"]
    C --> D["Validacion / conciliacion / aprobacion"]
    D --> E["Reporting y monitoreo"]
    C --> F["Notificaciones y action center"]
    C --> G["Auditoria y system logs"]
    E --> H["Decision operativa o administrativa"]
```

## Mapa de origen de datos

| Origen | Tipo de data | Entra por | Observaciones |
| --- | --- | --- | --- |
| Captura de turno | Cabecera operativa del dia | Mobile / Web | Es la raiz de gran parte del flujo |
| Produccion | Avance, volumen o metrica | Mobile / Web | Alimenta reporting y pre-nomina |
| Incidencias | Eventos, hallazgos o desviaciones | Mobile / Web | Puede detonar evidencias y revisiones |
| Evidencias | Archivos, imagenes y soporte | Mobile / Web | Se vinculan al turno o a una incidencia |
| Validacion | Decision del revisor | Web | Cierra la revision formal del turno |
| Conciliacion topografica | Medicion real vs reportada | Web | Compara campo contra produccion declarada |
| Reglas de tarifa | Tabla base de pre-nomina | Web | Alimenta calculo de pagos operativos |
| Requisiciones de almacen | Demanda de materiales | Web | Alimenta compras |
| Solicitudes de compra | Seguimiento de abastecimiento | Web | Recibe data desde almacen |
| Hallazgos ambientales | Cumplimiento y riesgo | Web | Puede detonar alertas criticas |
| Preferencias y permisos | Gobierno del sistema | Web | Determina acceso, idioma, tema y alertas |

---

## 1. Autenticacion y perfil

### Escenario

Un usuario necesita entrar al sistema con su rol, idioma y preferencias aplicadas.

### Origen

- Usuario y credenciales administrados en web.
- Preferencias de idioma, tema y alertas guardadas a nivel usuario.

### Actor

- Cualquier usuario habilitado.

### Medio de ingreso

- Login web.
- Login mobile.

### Como se procesa

- Laravel autentica.
- Se revisa si el usuario esta activo.
- Se cargan roles y permisos.
- Se aplican preferencias de locale y tema.

### Como se muestra

- Web: panel Filament con modulos filtrados segun permiso.
- Mobile: acceso a las pantallas operativas permitidas.

### Salidas

- Sesion activa.
- Contexto de usuario para auditoria.
- Preferencias aplicadas.

### Alimenta

- Todo el resto de los modulos.

---

## 2. Catalogos operativos

### Escenario

El administrador o usuario autorizado mantiene catalogos base para que la captura operativa sea consistente.

### Origen

- Frentes.
- Cuadrillas.
- Categorias de incidencia.

### Actor

- Administrador.
- Usuario con permiso `operations.catalogs.manage`.

### Medio de ingreso

- CRUD web.
- Mobile admin, solo si el permiso lo permite.

### Como se procesa

- Se almacenan como catalogos reutilizables.
- Se usan como referencia para turnos, incidencias y modulos extendidos.

### Como se muestra

- Recursos CRUD en web.
- Selectores y formularios en mobile y otros CRUDs.

### Salidas

- Taxonomia comun para el sistema.

### Alimenta

- Turnos.
- Incidencias.
- Topografia.
- Pagos.
- Consumos.
- Almacen.
- Medio ambiente.

---

## 3. Turnos operativos

### Escenario

El supervisor o capturista abre un turno para registrar actividad del frente.

### Origen

- `front_id`
- `crew_name`
- `supervisor_name`
- `notes`
- `status`

### Actor

- Supervisor de turno.
- Capturista autorizado.

### Medio de ingreso

- Mobile: alta de turno.
- Web: CRUD de turnos.
- API: `POST /api/v1/shifts`.

### Como se procesa

- El backend genera automaticamente el folio `shift_code`.
- Se crea la cabecera del turno.
- Se liga al usuario creador.
- Queda como contenedor de incidencias, evidencias, produccion y validacion.

### Como se muestra

- Dashboard web y mobile.
- Listado de turnos.
- Detalle del turno.

### Salidas

- Turno abierto o cerrado.
- Base para toda captura operativa posterior.

### Alimenta

- Produccion.
- Incidencias.
- Evidencias.
- Validacion.
- Conciliacion topografica.
- Pagos operativos.
- Consumos de equipo.
- Reporting.

---

## 4. Incidencias

### Escenario

Durante el turno se detecta un evento o desviacion operativa que debe quedar registrada.

### Origen

- Categoria.
- Descripcion.
- Bandera sensible.

### Actor

- Capturista.
- Supervisor.

### Medio de ingreso

- Mobile.
- Web.
- API del turno abierto.

### Como se procesa

- Solo se permite en turno abierto.
- Se registra el usuario creador.
- Puede marcarse como sensible.
- Toca el turno para que el detalle y la cola reflejen el cambio.

### Como se muestra

- Detalle del turno.
- Consolas de revision.
- Reporting agregado por turno o frente.

### Salidas

- Trazabilidad de eventos de campo.

### Alimenta

- Evidencias vinculadas.
- Validacion del turno.
- Centro de conflictos.
- Reporting operativo.

---

## 5. Evidencias

### Escenario

El usuario sube soporte fotografico o documental del turno o de una incidencia.

### Origen

- Nombre de archivo.
- Ruta almacenada.
- MIME type.
- Tamano.
- Viculo opcional a incidencia.

### Actor

- Capturista.
- Supervisor.

### Medio de ingreso

- Mobile.
- Web.
- API del turno.

### Como se procesa

- La evidencia se adjunta al turno.
- Puede ligarse a una incidencia del mismo turno o quedar general.
- Se guarda quien la subio.
- Puede re-vincularse a otra incidencia del mismo turno.

### Como se muestra

- Detalle del turno.
- Vistas de evidencia en web y mobile.
- Soporte de validacion y auditoria.

### Salidas

- Evidencia descargable y trazable.

### Alimenta

- Validacion.
- Auditoria operativa.
- Cumplimiento de cierre.
- Conflictos y revision manual.

---

## 6. Produccion

### Escenario

El capturista registra avance o volumen producido durante el turno.

### Origen

- `metric_type`
- `quantity`
- `unit`
- `notes`

### Actor

- Capturista.
- Supervisor.

### Medio de ingreso

- Mobile.
- Web.
- API del turno abierto.

### Como se procesa

- Solo se permite en turno abierto.
- Se registra usuario creador.
- La produccion se consolida por turno.
- Es insumo para calculos posteriores.

### Como se muestra

- Detalle del turno.
- Dashboard.
- Reporting operativo.

### Salidas

- Avance productivo estructurado.

### Alimenta

- Reporting.
- Conciliacion topografica.
- Pagos operativos.
- Dashboards ejecutivos.

---

## 7. Cierre de turno

### Escenario

Al finalizar la operacion del turno, se cierra la captura para evitar cambios improcedentes.

### Origen

- Cambio de `status` a `closed`.
- `closed_by`
- `closed_at`

### Actor

- Supervisor.
- Usuario con permiso de cierre.

### Medio de ingreso

- Mobile.
- Web / API si la operacion lo permite.

### Como se procesa

- El turno cambia a cerrado.
- Ya no se permite seguir agregando produccion o incidencias.
- Queda listo para revision y validacion.

### Como se muestra

- Dashboard.
- Listado y detalle.
- Consola de validacion.

### Salidas

- Corte formal de captura.

### Alimenta

- Validacion.
- Reporting consolidado.
- Eventual conciliacion y calculos administrativos.

---

## 8. Validacion del turno

### Escenario

Un revisor decide si la captura del turno es aceptada, observada o rechazada.

### Origen

- `decision`
- `notes`
- `reviewed_by`
- `reviewed_at`

### Actor

- Validador.
- Coordinacion operativa.

### Medio de ingreso

- Web: Validation Board.
- API de validacion.

### Como se procesa

- Se persiste una sola validacion por turno.
- Se captura decision, notas, revisor y fecha.
- La revision del turno cambia y puede generar conflictos en clientes desactualizados.

### Como se muestra

- Detalle del turno.
- Tablero de validacion.
- Reporting y dashboards.

### Salidas

- Resolucion formal de revision.

### Alimenta

- Centro de conflictos.
- Reporting.
- Trazabilidad operativa.
- Consistencia de datos para modulos derivados.

---

## 9. Centro de conflictos

### Escenario

La captura mobile o una revision web detecta que cierta operacion ya no coincide con el estado vigente del turno.

### Origen

- Operaciones locales obsoletas.
- Cambios de revision en servidor.
- Rechazos por reglas de vigencia.

### Actor

- Capturista.
- Supervisor.
- Validador.

### Medio de ingreso

- Mobile y web como consola de monitoreo.

### Como se procesa

- El sistema conserva historial de conflictos.
- Se explica que operacion fue descartada y por que.
- El usuario puede recapturar solo lo que siga aplicando.

### Como se muestra

- Conflict Monitor web.
- Shift Conflict Center mobile.
- Action Center.

### Salidas

- Lista priorizada de conflictos por resolver.

### Alimenta

- Recaptura operativa.
- Auditoria.
- Monitoreo de calidad de captura.

---

## 10. Conciliacion topografica

### Escenario

Topografia compara lo medido en campo contra lo reportado por operacion.

### Origen

- Turno relacionado.
- Frente.
- Fecha de medicion.
- Volumen medido.
- Volumen reportado.
- Diferencia.
- Referencia de levantamiento.
- Motivo de diferencia.
- Notas de evidencia.
- Responsable.

### Actor

- Area de topografia.
- Coordinacion que revisa conciliaciones.

### Medio de ingreso

- CRUD web de Topografia.

### Como se procesa

- El sistema calcula automaticamente `difference_volume`.
- Relaciona la conciliacion con turno y frente.
- Permite marcar estatus de conciliado o no conciliado.

### Como se muestra

- Recurso web de Topografia.
- Reporting ejecutivo o de seguimiento.

### Salidas

- Diferencia cuantificada entre realidad medida y captura operativa.

### Alimenta

- Revision de produccion.
- Ajustes operativos.
- Conversaciones de validacion y cierre administrativo.

---

## 11. Pagos operativos y pre-nomina

### Escenario

Operaciones administrativas calcula una pre-nomina basada en la captura del turno y reglas de tarifa.

### Origen

- Turno.
- Frente.
- Empleado.
- Concepto.
- Monto base.
- Ajuste.
- Monto final.
- Fuente de calculo.
- Fecha de calculo.
- Estatus.

### Actor

- Operaciones administrativas.
- Nomina.
- Revisor autorizado.

### Medio de ingreso

- CRUD web de pagos.
- Reglas de tarifa administradas en web.

### Como se procesa

- Si existe turno ligado, el sistema lee producciones.
- Usa reglas de tarifa por frente, cuadrilla, metrica y unidad.
- Si aplica, calcula base automaticamente.
- Suma ajustes para producir monto final.
- Puede aprobarse formalmente.

### Como se muestra

- CRUD de pagos operativos.
- Reporte de pre-nomina.
- Dashboard / widgets.

### Salidas

- Pre-nomina calculada.
- Trazabilidad del origen del pago.

### Alimenta

- Revision administrativa.
- Autorizacion final fuera o dentro del sistema.
- Reporting financiero-operativo inicial.

---

## 12. Reglas de tarifa de pre-nomina

### Escenario

El administrador define la tabla operativa usada para calcular pagos.

### Origen

- Frente.
- Cuadrilla.
- Metrica.
- Unidad.
- Tarifa.
- Vigencia o criterio operativo.

### Actor

- Administrador.
- Responsable de nomina/operaciones con permiso.

### Medio de ingreso

- CRUD web de `Payroll Rate Rules`.

### Como se procesa

- Se consulta al recalcular pagos operativos.
- Si no encuentra regla, el sistema cae a configuracion de respaldo.

### Como se muestra

- CRUD web.

### Salidas

- Parametrizacion del calculo.

### Alimenta

- Pagos operativos.
- Reporte de pre-nomina.

---

## 13. Equipo y consumos

### Escenario

Se registra uso de equipo e insumos por actividad o por turno.

### Origen

- Turno.
- Frente.
- Equipo.
- Insumo.
- Cantidad.
- Unidad.
- Actividad.
- Notas.
- Evidencia.

### Actor

- Supervisor.
- Operacion de campo.
- Capturista autorizado.

### Medio de ingreso

- CRUD web de consumos.

### Como se procesa

- Se relaciona al turno cuando aplica.
- Se registra el usuario creador.
- Queda la traza del consumo por contexto operativo.

### Como se muestra

- CRUD web.
- Widgets o reportes posteriores.

### Salidas

- Bitacora estructurada de uso de equipo e insumos.

### Alimenta

- Analisis de costo operativo.
- Revision por frente o actividad.

---

## 14. Requisiciones de almacen

### Escenario

Un responsable solicita material para una necesidad operativa.

### Origen

- Codigo de requisicion.
- Frente.
- Item.
- Cantidad.
- Unidad.
- Fecha requerida.
- Notas.
- Evidencia.
- Responsable.
- Solicitante.

### Actor

- Almacenista.
- Supervisor o responsable operativo.

### Medio de ingreso

- CRUD web de almacen.

### Como se procesa

- Se crea en estado inicial.
- Puede aprobarse.
- Puede despacharse y recibirse.
- Para despachar o recibir exige evidencia.
- Al aprobar, el sistema notifica a compras.

### Como se muestra

- CRUD web.
- Reporte de supply chain.
- Action Center.

### Salidas

- Demanda formal de materiales.

### Alimenta

- Solicitudes de compra.
- Cola de abastecimiento.
- Notificaciones por workflow.

---

## 15. Solicitudes de compra

### Escenario

Compras toma una requisicion aprobada y la convierte en seguimiento de surtido.

### Origen

- Requisicion de almacen asociada.
- Codigo de solicitud.
- Proveedor.
- Item.
- Cantidad.
- Unidad.
- Fecha requerida.
- Notas.
- Comprador.
- Aprobacion.
- Fechas de orden y recepcion.

### Actor

- Compras.
- Responsable de abastecimiento.

### Medio de ingreso

- CRUD web de compras.

### Como se procesa

- Si se liga a requisicion, hereda item, unidad, cantidad y fecha requerida.
- Puede aprobarse, ordenarse, recibirse o cancelarse.
- No permite ordenar sin aprobacion.
- Al ordenarse, notifica a usuarios de almacen.

### Como se muestra

- CRUD web.
- Reporte de supply chain.
- Notificaciones.

### Salidas

- Seguimiento del abastecimiento.

### Alimenta

- Almacen.
- Reporte de abasto.
- Action Center.

---

## 16. Hallazgos ambientales

### Escenario

Se detecta un hallazgo de cumplimiento ambiental y debe quedar gestionado con evidencia.

### Origen

- Frente.
- Tipo de hallazgo.
- Severidad.
- Estatus.
- Referencia de permiso.
- Fecha observada.
- Descripcion.
- Accion correctiva.
- Evidencia.
- Fecha de cierre.
- Reportante.

### Actor

- Seguridad y medio ambiente.
- Supervisor o coordinacion de cumplimiento.

### Medio de ingreso

- CRUD web de medio ambiente.

### Como se procesa

- Si el hallazgo es critico y sigue abierto, notifica a perfiles relevantes.
- Para cerrar exige evidencia y accion correctiva.
- Puede reabrirse si la correccion no fue suficiente.

### Como se muestra

- CRUD web.
- Reporte de cumplimiento.
- Notificaciones y action center.

### Salidas

- Registro formal de cumplimiento y riesgo.

### Alimenta

- Reporte de compliance.
- Alertas criticas.
- Dashboard ejecutivo.

---

## 17. Reporting operativo

### Escenario

Coordinacion o gerencia necesita ver el pulso consolidado de la operacion.

### Origen

- Turnos.
- Produccion.
- Incidencias.
- Evidencias.
- Validaciones.

### Actor

- Coordinacion operativa.
- Gerencia.
- Supervisores con permiso.

### Medio de ingreso

- Pagina web `Operations Reporting`.
- Mobile reporting.
- API agregada.

### Como se procesa

- Se agregan datos por turno, fecha y frente.
- Se calculan tendencias, resumenes y brechas de evidencia.

### Como se muestra

- Pantallas de reporting web y mobile.
- Widgets y cards.

### Salidas

- Vista consolidada para lectura ejecutiva.

### Alimenta

- Toma de decisiones.
- Priorizacion operativa.

---

## 18. Reporting de pre-nomina

### Escenario

Administracion revisa los pagos operativos calculados antes de autorizarlos.

### Origen

- Pagos operativos.
- Reglas de tarifa.
- Turnos y producciones.

### Actor

- Operaciones administrativas.
- Nomina.

### Medio de ingreso

- Pagina web de payroll reporting.

### Como se procesa

- Se consolidan montos, estatus y desviaciones.
- Se resaltan pendientes de aprobacion o recalculo.

### Como se muestra

- Dashboard/reporting de pre-nomina.

### Salidas

- Resumen ejecutivo para autorizacion.

### Alimenta

- Decision administrativa.
- Ajustes a reglas o captura fuente.

---

## 19. Reporting de abasto

### Escenario

Compras y almacen necesitan ver la cola de demanda y abastecimiento.

### Origen

- Requisiciones de almacen.
- Solicitudes de compra.
- Estatus de despacho, orden y recepcion.

### Actor

- Almacen.
- Compras.
- Coordinacion administrativa.

### Medio de ingreso

- Pagina web de supply chain reporting.

### Como se procesa

- Se consolidan pendientes por estado.
- Se detectan cuellos de botella.

### Como se muestra

- Reporte ejecutivo de abasto.
- Action Center.

### Salidas

- Cola priorizada para seguimiento.

### Alimenta

- Planeacion de surtido.
- Priorizacion de compras y entrega.

---

## 20. Reporting de cumplimiento

### Escenario

Gerencia o cumplimiento revisa hallazgos abiertos y criticidad ambiental.

### Origen

- Hallazgos ambientales.
- Severidad.
- Estatus.
- Fechas y acciones correctivas.

### Actor

- Seguridad y medio ambiente.
- Gerencia.

### Medio de ingreso

- Pagina web de compliance reporting.

### Como se procesa

- Se filtran abiertos, en progreso y cerrados.
- Se resaltan criticos y vencidos.

### Como se muestra

- Reporte ejecutivo de cumplimiento.
- Action Center.

### Salidas

- Vista de riesgo y cumplimiento.

### Alimenta

- Seguimiento correctivo.
- Priorizacion gerencial.

---

## 21. Action Center y notificaciones

### Escenario

Un usuario necesita ver pendientes accionables sin navegar todo el sistema.

### Origen

- Requisiciones aprobadas.
- Compras ordenadas.
- Hallazgos criticos.
- Otras alertas de workflow.

### Actor

- Compras.
- Almacen.
- Cumplimiento.
- Coordinacion.

### Medio de ingreso

- Action Center.
- Inbox de notificaciones.
- Menu del usuario.

### Como se procesa

- El sistema genera notificaciones por permisos/roles.
- Se asigna severidad, dominio y URL de accion.
- El usuario puede filtrar, abrir o marcar como leida.

### Como se muestra

- Centro de accion.
- Bandeja de notificaciones.
- Indicadores y badges.

### Salidas

- Cola personal de trabajo.

### Alimenta

- Aprobaciones.
- Recepciones.
- Cierres de hallazgos.
- Seguimiento diario.

---

## 22. Seguridad, usuarios, roles y permisos

### Escenario

El administrador controla quien ve y opera cada modulo.

### Origen

- Usuarios.
- Roles.
- Permisos CRUD por seccion.
- Permisos adicionales por accion especializada.

### Actor

- Administrador del sistema.

### Medio de ingreso

- CRUD web de usuarios.
- CRUD web de roles.
- CRUD web de permisos.

### Como se procesa

- Se asignan roles y permisos por modulo.
- Las rutas, recursos y paginas consultan esas capacidades.
- La matriz de roles compacta simplifica configuracion por seccion.

### Como se muestra

- Modulo de seguridad.
- CRUDs de IAM.
- Perfil de usuario.

### Salidas

- Gobierno de acceso y segregacion de funciones.

### Alimenta

- Toda la plataforma.
- Notificaciones por rol.
- Visibilidad de modulos.

---

## 23. Auditoria operativa y system logs

### Escenario

Se requiere rastrear que paso, quien lo hizo y como responder a incidencias o disputas.

### Origen

- Eventos operativos.
- Request context.
- Logs del sistema.
- Acciones de auth y flujos sensibles.

### Actor

- Administrador.
- Auditor.
- Coordinacion operativa.

### Medio de ingreso

- Audit Trail.
- System Log Board.

### Como se procesa

- Laravel agrega contexto estructurado.
- El sistema conserva request id, path, metodo y eventos.
- Se presentan filtros para consulta por actor, fecha, modulo y evento.

### Como se muestra

- Pantallas de auditoria y logs.

### Salidas

- Evidencia de trazabilidad.
- Soporte para debugging y cumplimiento.

### Alimenta

- Revision funcional.
- Analisis de incidentes.
- Mejora de procesos.

---

## 24. Perfil y preferencias

### Escenario

Cada usuario ajusta su experiencia sin tocar configuracion global.

### Origen

- Nombre.
- Email.
- Password.
- Idioma.
- Tema.
- Preferencias de alerta por correo.

### Actor

- Usuario autenticado.

### Medio de ingreso

- Perfil web dentro del panel.

### Como se procesa

- Se guarda preferencia por usuario.
- Se aplica locale y tema.
- Se respeta configuracion de alertas externas.

### Como se muestra

- Pantalla de perfil.
- User menu.

### Salidas

- Experiencia personalizada y persistente.

### Alimenta

- Notificaciones.
- UI del panel.
- Comunicacion por correo.

---

## Dependencias clave entre modulos

| Modulo origen | Alimenta a | Tipo de dependencia |
| --- | --- | --- |
| Catalogos | Operacion, topografia, pagos, almacen, ambiente | Datos maestros |
| Turnos | Produccion, incidencias, evidencias, validacion, pagos, conciliacion, consumos | Cabecera operativa |
| Produccion | Reporting, topografia, pagos | Dato cuantitativo base |
| Incidencias | Evidencias, validacion, auditoria | Dato cualitativo de campo |
| Evidencias | Validacion, auditoria, cierres | Soporte documental |
| Validacion | Conflictos, reporting, control de calidad | Decision de revision |
| Requisiciones de almacen | Compras, supply chain reporting, notificaciones | Demanda de material |
| Compras | Almacen, action center, supply chain reporting | Seguimiento de surtido |
| Hallazgos ambientales | Compliance reporting, alertas | Riesgo y cumplimiento |
| Reglas de tarifa | Pagos operativos | Parametrizacion |

## Preguntas de validacion recomendadas

1. Que actor real debe capturar cada dato en operacion diaria?
2. Que datos deberian ser obligatorios por modulo y cuales opcionales?
3. Que evidencia es obligatoria para cierre, despacho, recepcion y hallazgos?
4. Que estados faltan o sobran en almacen, compras, validacion y cumplimiento?
5. Que reportes son solo consulta y cuales deben detonar acciones?
6. Que calculos de pre-nomina requieren ajuste fino antes de salir a produccion?
7. Que procesos nacen en mobile y cuales deben quedarse solo en web?
8. Que permisos deben existir por rol real del negocio?

## Proximo entregable sugerido

Convertir este documento en una version de trabajo por modulo con:

- BPM simple por proceso
- criterios de aceptacion por escenario
- reglas obligatorias
- excepciones conocidas
- responsables de aprobacion por parte de su equipo
