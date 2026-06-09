# Filament Gap Analysis

Fecha de corte: 2026-05-14

## Obligatorias

Estas secciones forman parte del alcance funcional web explicitado en la guia principal y deben existir con calidad de produccion en el panel:

- Dashboard
- Turnos
- Detalle de turno
- Validacion
- Centro de conflictos
- Auditoria operativa
- Catalogos operativos
- Reporting ejecutivo
- Seguridad
- System logs
- Perfil y preferencias del usuario

## Recomendadas

Estas piezas no siempre aparecen como modulo independiente en la guia, pero si cierran huecos reales de operacion y experiencia:

- Perfil del usuario con idioma, tema y cambio de password
- Persistencia de idioma por usuario
- Persistencia de light/dark/system por usuario
- Administracion completa de usuarios, roles y permisos dentro de Seguridad
- Pulido visual y bilingue de dashboard, catalogos y recursos CRUD

## Fase 1 extendida

Estas secciones aparecen en el alcance macro de fase 1 y aun no existen como modulos visibles en Filament:

- Topografia
- Pagos operativos
- Equipo y consumos
- Almacen
- Compras
- Medio ambiente

## Estado actual

Cubierto hoy en Filament:

- Dashboard
- Turnos
- Detalle de turno via vista del recurso
- Validacion
- Centro de conflictos
- Auditoria operativa
- Catalogos operativos
- Reporting ejecutivo
- Seguridad
- System logs

Gap principal confirmado:

- faltaba Perfil y preferencias del usuario
- idioma dependia de sesion o navegador
- tema dependia de localStorage del navegador
