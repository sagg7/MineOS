# Protocolo de Continuidad

## Objetivo
Dejar un rastro operativo claro para recuperar el trabajo cuando la terminal o la sesion se cierre de forma inesperada.

## Archivos de continuidad
- `.ai/current-session.md`: estado vivo del trabajo actual
- `.ai/session-template.md`: plantilla para nuevas sesiones o handoffs

## Cuando actualizar `.ai/current-session.md`
- al iniciar una tarea material
- despues de cerrar un bloque funcional
- antes de correr validaciones importantes
- al detectar un bloqueo real
- al terminar una sesion aunque no haya commit

## Campos obligatorios
- fecha y hora local
- fase
- objetivo actual
- alcance tocado
- ultimo cambio concreto
- validacion corrida
- riesgos o bloqueos
- siguiente paso exacto

## Regla operativa
Si la sesion se interrumpe, la reanudacion debe empezar revisando en este orden:
1. `.ai/current-session.md`
2. `git status`
3. `git log --oneline -5`
4. pruebas o analisis mas recientes

## Convencion
- escribir hechos, no intenciones vagas
- nombrar archivos reales
- dejar el siguiente paso en una sola accion ejecutable
- no borrar contexto previo sin reemplazarlo
