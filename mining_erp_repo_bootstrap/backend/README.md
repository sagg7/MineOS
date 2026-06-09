# Backend

Base Laravel modular del ERP Minero.

## Estructura
- `app/Modules/*`: modulos de negocio
- `app/Shared/*`: codigo transversal
- `routes/api.php`: API publica
- `tests/`: pruebas
- `config/security.php`: defaults de seguridad del dominio

## Inicio rapido
1. `composer install`
2. `cp .env.example .env`
3. `php artisan key:generate`
4. `php artisan migrate`
5. `composer qa`

## Quality gates recomendados
- Laravel Pint
- PHPStan/Larastan
- PHPUnit
- Rector opcional

## Regla estructural
- No meter logica de negocio en controllers.
- Mantener modulos por dominio y soporte transversal en `app/Shared`.
