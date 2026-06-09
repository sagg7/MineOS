# Security Baseline

## Identidad y acceso
- MFA para panel administrativo
- RBAC granular por módulo y acción
- Policies y gates cubiertos con pruebas
- sesiones/token con expiración y revocación

## App/API
- validación de entrada estricta
- rate limiting
- protección de upload de archivos
- content-type y tamaño de archivos restringidos
- logs sin datos sensibles
- sanitización de exportaciones y nombres de archivo

## Infra
- secretos fuera del repo
- principle of least privilege
- backups probados
- cifrado en tránsito y en reposo donde aplique
- WAF / reverse proxy si la exposición lo requiere

## Revisiones obligatorias
- auth
- autorización
- import/export
- reportes con datos sensibles
- integraciones externas
- almacenamiento de evidencias/documentos
