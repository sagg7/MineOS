# Quality Gate

Script operativo: `tools/scripts/quality-gate.sh`

## Uso
- `tools/scripts/quality-gate.sh`
- `tools/scripts/quality-gate.sh backend`
- `tools/scripts/quality-gate.sh mobile`

## Qué corre
- backend: `composer format:check`, `composer analyse`, `composer test`, `composer audit`
- mobile: `flutter pub get`, `flutter analyze`, `flutter test`, `dart pub outdated --no-dev-dependencies`
