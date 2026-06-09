# Epica 1 Mobile: Fundacion de plataforma

## Objetivo
Dejar la app movil lista para crecer con autenticacion, manejo de sesion, navegacion base y una arquitectura estable para modulos de campo.

## Secuencia sugerida
1. estructura de app y navegacion
2. sesion y auth client
3. estado global minimo
4. manejo de errores y observabilidad
5. smoke tests de app base

## Historia MO-101: shell de aplicacion y navegacion base

### Como
equipo mobile

### Quiero
un shell de aplicacion con rutas y estructura de modulos

### Para
poder agregar features sin rehacer la base

### Criterios de aceptación
- [ ] existe estructura clara para `core`, `features` y `shared`
- [ ] la app tiene ruta inicial y espacio para modulos Fase 1
- [ ] la navegacion base es consistente y testeable
- [ ] hay smoke test de arranque

### Reglas de negocio
- la navegacion no debe contener reglas de negocio

### Casos negativos
- ruta desconocida
- error de bootstrap de app

### Seguridad / permisos
- no persistir secretos en codigo

### Observabilidad
- error handler global basico

### QA notes
- validar arranque en limpio y ruta inicial

## Historia MO-102: login y persistencia de sesion

### Como
usuario interno

### Quiero
iniciar sesion y mantener mi sesion activa de forma controlada

### Para
acceder a flujos protegidos de Fase 1

### Criterios de aceptación
- [ ] existe pantalla de login
- [ ] existe cliente API de auth
- [ ] la sesion se persiste de forma segura
- [ ] al expirar o invalidarse la sesion, la app vuelve a login
- [ ] hay pruebas de estado y UI base

### Reglas de negocio
- solo usuarios validos pueden entrar
- logout limpia estado local sensible

### Casos negativos
- credenciales invalidas
- backend no disponible
- token expirado

### Seguridad / permisos
- no almacenar credenciales en texto plano
- sanitizar errores visibles al usuario

### Observabilidad
- eventos de login fallido y expiracion de sesion

### QA notes
- probar reinicio de app con sesion vigente y expirada

## Historia MO-103: capa base de errores y telemetria

### Como
equipo mobile

### Quiero
manejo consistente de errores, estados vacios y carga

### Para
reducir deuda UX y mejorar soporte

### Criterios de aceptación
- [ ] estados de loading/error/empty definidos
- [ ] errores de red muestran mensaje controlado
- [ ] existe punto de integracion para telemetria futura
- [ ] la UI no crashea por respuestas inesperadas simples

### Reglas de negocio
- diferenciar error tecnico de error de negocio cuando sea visible

### Casos negativos
- timeout
- respuesta 401
- payload parcial

### Seguridad / permisos
- no mostrar detalles internos de backend en UI

### Observabilidad
- log basico o hook de telemetria

### QA notes
- validar placeholders y retries donde apliquen

## Tareas técnicas

### Tarea MO-T1: arquitectura de carpetas y rutas
- consolidar migracion desde `lib/src` a estructura operativa final o estandarizar una sola
- definir patron de routing
- validacion: estructura clara y documentada

### Tarea MO-T2: cliente HTTP y auth repository
- definir cliente API base
- interceptores o wrapper para auth
- validacion: manejo de token y 401 probado

### Tarea MO-T3: session store
- elegir persistencia segura
- definir ciclo login/logout/refresh
- validacion: reinicio de app conserva o invalida sesion correctamente

### Tarea MO-T4: componentes UX base
- pantalla login
- estados loading/error/empty reutilizables
- validacion: widget tests base

## Dependencias
- contratos de auth backend
- decision de almacenamiento seguro local

## Riesgos
- crear demasiada infraestructura antes de la primera feature funcional
- divergencia entre estructura real de app y arquitectura documentada
