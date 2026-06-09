# Database Standards

## Base
- PostgreSQL como fuente principal
- UUID/ULID en entidades externas
- timestamps y soft deletes solo cuando tengan sentido
- índices según patrones de consulta
- constraints para integridad real

## Reglas
- Tablas de catálogo separadas
- tablas pivot con nombre claro
- no usar JSON sin razón fuerte
- crear migraciones reversibles
- nunca editar migraciones aplicadas en productivo

## Auditoría
Toda entidad crítica debe contemplar:
- created_by
- updated_by
- audit trail o bitácora de eventos
