# Coding Standards

## Filosofía
- Nombres explícitos
- Funciones cortas
- Responsabilidad única
- Sin lógica de negocio en controllers
- Sin queries complejos incrustados en vistas o widgets

## Laravel
- Controllers delgados
- Casos de uso / acciones por flujo
- Policies para autorización
- Form Requests para validación
- DTOs cuando el contrato crezca
- Eventos de dominio para procesos relevantes
- Repositorios solo donde aporten, no por dogma

## Flutter
- Feature-first
- Estado predecible
- Widgets pequeños
- Navegación declarativa
- Manejo explícito de estados: loading/success/error/empty

## Prohibido
- lógica de negocio en Blade/Widget tree
- helpers globales oscuros
- god classes
- side effects no documentados
