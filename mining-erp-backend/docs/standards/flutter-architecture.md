# Flutter Architecture

## Enfoque
- `features/` por módulo
- `core/` para infraestructura compartida
- `shared/` para widgets y utilidades reusables
- separación UI / state / data

## Recomendación
- Riverpod o Bloc, pero una sola estrategia
- Freezed/json_serializable para modelos si el equipo está cómodo
- Offline-first solo donde agregue valor real
