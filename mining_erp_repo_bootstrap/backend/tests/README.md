# Tests

- `Unit/`: reglas de negocio
- `Feature/`: flujos HTTP
- `Integration/`: integración entre módulos / DB
- `Architecture/`: boundaries y reglas de dependencia

## Gates mínimos
- Toda regla sensible debe tener pruebas positivas y negativas.
- Endpoints públicos deben tener al menos feature tests.
- Cambios de boundaries deben reflejarse en pruebas de arquitectura.
