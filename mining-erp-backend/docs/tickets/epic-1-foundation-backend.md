# Epica 1 Backend: Fundacion de plataforma

## Objetivo
Dejar el backend listo para construir negocio sobre una base segura, observable y trazable, con autenticacion inicial, RBAC semilla y convenciones de desarrollo estables.

## Secuencia sugerida
1. contratos de autenticacion y roles
2. modelo de datos de usuarios, roles y permisos
3. bootstrap de auth y middleware
4. observabilidad y audit trail base
5. seeds, pruebas y hardening

## Historia BE-101: bootstrap de autenticacion API

### Como
equipo backend

### Quiero
un flujo base de autenticacion API con login, logout y usuario actual

### Para
proteger flujos sensibles desde el inicio

### Criterios de aceptación
- [ ] existe endpoint de login
- [ ] existe endpoint de logout
- [ ] existe endpoint `me` o equivalente
- [ ] credenciales invalidas regresan error consistente
- [ ] endpoints autenticados requieren token o sesion valida
- [ ] hay pruebas feature de happy path y credenciales invalidas

### Reglas de negocio
- solo usuarios activos pueden autenticarse
- logout invalida la credencial actual

### Casos negativos
- password invalido
- usuario inexistente
- usuario inactivo
- token revocado o ausente

### Seguridad / permisos
- rate limiting en login
- no exponer detalle sensible en errores
- registrar intento fallido sin secretos

### Observabilidad
- log estructurado de login exitoso/fallido
- metrica de intentos fallidos por ventana

### QA notes
- probar expiracion/revocacion
- validar que `me` no expone campos sensibles

## Historia BE-102: roles y permisos semilla

### Como
administrador del sistema

### Quiero
roles y permisos base sembrados

### Para
aplicar RBAC desde Fase 1

### Criterios de aceptación
- [ ] existen seeds para roles base
- [ ] permisos base cubren modulos Fase 1
- [ ] un usuario administrador inicial puede asignarse por seed o comando
- [ ] pruebas validan acceso permitido y denegado

### Reglas de negocio
- permisos se asignan por accion y modulo
- admin tiene acceso global inicial

### Casos negativos
- usuario sin permiso intenta acceder
- permiso inexistente o mal mapeado

### Seguridad / permisos
- no hardcodear permisos en controllers
- policies/gates cubiertos con pruebas

### Observabilidad
- auditar cambios de rol o permiso cuando se implementen endpoints de administracion

### QA notes
- matriz rol -> endpoint minimo

## Historia BE-103: configuracion de observabilidad base

### Como
equipo de desarrollo

### Quiero
logging estructurado y contexto por request

### Para
diagnosticar errores operativos y de seguridad

### Criterios de aceptación
- [ ] logs incluyen request id o correlacion equivalente
- [ ] errores 5xx quedan registrados con contexto seguro
- [ ] auth y acciones sensibles generan eventos auditables
- [ ] existe documentacion minima de campos de log

### Reglas de negocio
- no registrar PII innecesaria
- no registrar secretos ni tokens

### Casos negativos
- excepcion no controlada
- payload invalido

### Seguridad / permisos
- sanitizar headers y payloads sensibles

### Observabilidad
- canal dedicado o formato JSON configurable

### QA notes
- revisar muestra de logs de login fallido y excepcion 500

## Tareas técnicas

### Tarea BE-T1: ADR de auth y RBAC
- definir estrategia auth inicial
- definir esquema de roles base Fase 1
- definir ownership de policies/gates
- validacion: ADR aprobado y alineado con seguridad

### Tarea BE-T2: migraciones y seeds iniciales
- crear tablas necesarias para usuarios/roles/permisos
- crear seed de admin y catalogos base
- validacion: migracion limpia en entorno nuevo

### Tarea BE-T3: middleware y policies base
- proteger rutas por autenticacion
- introducir policies o gates por modulo
- validacion: pruebas de acceso permitido/denegado

### Tarea BE-T4: logging y audit support
- agregar request correlation
- definir helper o servicio de audit trail base
- validacion: logs estructurados visibles en pruebas locales

### Tarea BE-T5: suite de pruebas fundacionales
- feature tests de auth
- tests de RBAC
- tests de sanitizacion de errores
- validacion: `composer qa` verde

## Dependencias
- cierre fino de taxonomia de roles por `analyst` y `security-engineer`
- ADR de auth y permisos

## Riesgos
- sobre-diseñar RBAC antes de refinar todos los casos de uso
- mezclar auth de usuarios internos y externos demasiado pronto
