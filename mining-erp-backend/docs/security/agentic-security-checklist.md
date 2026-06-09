# Agentic Security Checklist

## Diseno
- El flujo usa workflow simple antes de introducir autonomia abierta.
- Cada herramienta tiene alcance y permisos minimos.
- Se define que acciones requieren aprobacion humana.
- Se documentan entradas confiables y no confiables.

## Prompt / Input
- Se consideran prompt injection y datos maliciosos.
- Se separa instruccion del sistema de datos del usuario.
- Se limita el uso de contexto sensible y secretos.

## Output handling
- Salidas estructuradas se validan antes de persistir o ejecutar.
- Codigo, SQL, comandos y cambios de configuracion pasan por chequeos.
- Se rechazan outputs con campos faltantes o fuera de schema.

## Herramientas e integraciones
- No hay credenciales hardcodeadas.
- Se registran llamadas a herramientas criticas.
- Se revisan plugins, MCPs y dependencias con privilegios altos.

## Operacion
- Hay logs suficientes para auditar decisiones y acciones.
- Existen tests/evals para tareas agenticas recurrentes.
- Cambios de seguridad, datos y release exigen revisor humano.
