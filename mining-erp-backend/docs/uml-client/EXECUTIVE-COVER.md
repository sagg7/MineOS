# MineOS

## Paquete Ejecutivo de Revision Funcional

Fecha de corte: 2026-05-18

## Objetivo

Este paquete traduce los modulos ya desarrollados de MineOS a un lenguaje visual y funcional para su revision.

Busca responder cuatro preguntas en cada proceso:

1. De donde nace la data.
2. Quien la captura o la autoriza.
3. Como se procesa y en que se convierte.
4. Que salida genera o a que otro proceso alimenta.

## Como leer el paquete

### Nivel 1. Alcance general

- `01-system-context-use-cases`
- muestra actores y modulos

### Nivel 2. Flujos criticos

- `02` a `07`
- explican los procesos de mayor impacto operativo

### Nivel 3. Gobierno y control

- `08` a `15`
- explican estados, autenticacion, catalogos, reporting, notificaciones, seguridad y observabilidad

### Nivel 4. CRUDs especificos

- `16` a `23`
- aterrizan la operacion recurso por recurso

## Bloques funcionales cubiertos

| Bloque | Contenido |
| --- | --- |
| Operacion base | Turnos, produccion, incidencias, evidencias, validacion, conflictos |
| Analitica operativa | Reporting, action center, notificaciones |
| Administracion extendida | Topografia, pagos, reglas de tarifa, equipo y consumos |
| Abasto | Almacen y compras |
| Cumplimiento | Medio ambiente, auditoria, logs |
| Gobierno | Usuarios, roles, permisos, catalogos, perfil |

## Entregables dentro del paquete

- Documento funcional maestro
- Diagramas UML fuente en PlantUML
- Diagramas renderizados en SVG y PNG

## Recomendacion para su revision

1. Empezar por el contexto general.
2. Validar procesos criticos.
3. Revisar reglas, estados y permisos.
4. Cerrar con observaciones, faltantes y decisiones.

## Criterio de uso

Este paquete sirve para revision funcional y entendimiento compartido.

No sustituye:

- backlog detallado
- criterios de aceptacion finos
- politicas operativas definitivas del cliente
