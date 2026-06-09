# MineOS

## UML para revision funcional

Esta carpeta contiene diagramas UML en `PlantUML` pensados para:

- explicar el alcance funcional actual
- facilitar validacion de procesos
- detectar reglas confusas o faltantes
- revisar dependencias entre modulos sin entrar al codigo

## Convencion recomendada

### 1. Contexto general

- `Use Case Diagram`
- sirve para ver actores vs modulos

### 2. Flujo funcional

- `Activity Diagram`
- sirve para ver donde nace la data, quien la captura, como se procesa y que salida produce

### 3. Interaccion entre capas

- `Sequence Diagram`
- sirve para ver actor -> app/web -> API -> reglas -> DB -> notificaciones/reporting

### 4. Ciclo de vida

- `State Diagram`
- sirve para ver estados permitidos de cada entidad clave

## Diagramas incluidos

| Archivo | Tipo UML | Uso |
| --- | --- | --- |
| `00-style.puml` | Tema compartido | Estilo visual base |
| `01-system-context-use-cases.puml` | Use Case | Actores y modulos principales |
| `02-shift-operations-activity.puml` | Activity | Flujo de turno de punta a punta |
| `03-shift-validation-sequence.puml` | Sequence | Captura, cierre, validacion y conflicto |
| `04-topography-conciliation-activity.puml` | Activity | Conciliacion topografica |
| `05-operational-payroll-activity.puml` | Activity | Pre-nomina operativa |
| `06-supply-chain-activity.puml` | Activity | Requisicion -> compra -> recepcion |
| `07-environmental-compliance-activity.puml` | Activity | Hallazgo ambiental y cierre |
| `08-core-state-models.puml` | State | Estados clave del dominio |

## Sugerencia de uso

1. Abrir `01-system-context-use-cases.puml` para revisar alcance y actores.
2. Validar cada flujo critico con los activity diagrams.
3. Usar el sequence de turnos para explicar donde y por que aparecen conflictos.
4. Confirmar los estados de negocio con `08-core-state-models.puml`.

## Render recomendado

Se puede renderizar con PlantUML Desktop, VS Code PlantUML, Kroki o cualquier pipeline compatible.

Ejemplo local:

```bash
plantuml *.puml
```

## Nota

Estos diagramas describen el comportamiento actualmente desarrollado y sirven como base para su revision y refinamiento. No sustituyen criterios de aceptacion detallados ni reglas futuras.
