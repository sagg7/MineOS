# MineOS

## Client Review Pack

Documento maestro para su revision funcional.

## 1. Portada ejecutiva

Ver:

- [EXECUTIVE-COVER.md](C:\Users\garci\Documents\code\MineOS\mining-erp-backend\docs\uml-client\EXECUTIVE-COVER.md)

## 2. Documento funcional base

Ver:

- [client-use-case-scenarios.md](C:\Users\garci\Documents\code\MineOS\mining-erp-backend\docs\client-use-case-scenarios.md)

## 3. Diagramas renderizados

Ver indice visual:

- [rendered/README.md](C:\Users\garci\Documents\code\MineOS\mining-erp-backend\docs\uml-client\rendered\README.md)

## 4. Orden sugerido de revision

### 4.1 Entendimiento general

- [Contexto general de casos de uso](C:\Users\garci\Documents\code\MineOS\mining-erp-backend\docs\uml-client\rendered\png\01-system-context-use-cases.png)

### 4.2 Operacion critica

- [Flujo operativo de turno](C:\Users\garci\Documents\code\MineOS\mining-erp-backend\docs\uml-client\rendered\png\02-shift-operations-activity.png)
- [Secuencia de captura, cierre y validacion](C:\Users\garci\Documents\code\MineOS\mining-erp-backend\docs\uml-client\rendered\png\03-shift-validation-sequence.png)
- [Conciliacion topografica](C:\Users\garci\Documents\code\MineOS\mining-erp-backend\docs\uml-client\rendered\png\04-topography-conciliation-activity.png)
- [Calculo de pre-nomina operativa](C:\Users\garci\Documents\code\MineOS\mining-erp-backend\docs\uml-client\rendered\png\05-operational-payroll-activity.png)
- [Requisicion, compra y recepcion](C:\Users\garci\Documents\code\MineOS\mining-erp-backend\docs\uml-client\rendered\png\06-supply-chain-activity.png)
- [Hallazgo ambiental y cumplimiento](C:\Users\garci\Documents\code\MineOS\mining-erp-backend\docs\uml-client\rendered\png\07-environmental-compliance-activity.png)

## 5. Gobierno y soporte

- [Estados clave del dominio](C:\Users\garci\Documents\code\MineOS\mining-erp-backend\docs\uml-client\rendered\png\08-core-state-models.png)
- [Autenticacion y perfil](C:\Users\garci\Documents\code\MineOS\mining-erp-backend\docs\uml-client\rendered\png\09-auth-profile-activity.png)
- [Catalogos operativos](C:\Users\garci\Documents\code\MineOS\mining-erp-backend\docs\uml-client\rendered\png\10-catalogs-activity.png)
- [Reporting y monitoreo](C:\Users\garci\Documents\code\MineOS\mining-erp-backend\docs\uml-client\rendered\png\11-reporting-use-cases.png)
- [Notificaciones y action center](C:\Users\garci\Documents\code\MineOS\mining-erp-backend\docs\uml-client\rendered\png\12-notifications-sequence.png)
- [Seguridad, roles y permisos](C:\Users\garci\Documents\code\MineOS\mining-erp-backend\docs\uml-client\rendered\png\13-security-iam-activity.png)
- [Equipo y consumos](C:\Users\garci\Documents\code\MineOS\mining-erp-backend\docs\uml-client\rendered\png\14-equipment-consumption-activity.png)
- [Auditoria, logs y trazabilidad](C:\Users\garci\Documents\code\MineOS\mining-erp-backend\docs\uml-client\rendered\png\15-observability-activity.png)

## 6. CRUDs especificos

- [CRUD de usuarios, roles y permisos](C:\Users\garci\Documents\code\MineOS\mining-erp-backend\docs\uml-client\rendered\png\16-users-roles-permissions-use-cases.png)
- [CRUD de turnos](C:\Users\garci\Documents\code\MineOS\mining-erp-backend\docs\uml-client\rendered\png\17-shifts-crud-activity.png)
- [CRUD de produccion](C:\Users\garci\Documents\code\MineOS\mining-erp-backend\docs\uml-client\rendered\png\18-productions-crud-activity.png)
- [CRUD de incidencias y evidencias](C:\Users\garci\Documents\code\MineOS\mining-erp-backend\docs\uml-client\rendered\png\19-incidents-evidence-crud-activity.png)
- [CRUD de conciliaciones topograficas](C:\Users\garci\Documents\code\MineOS\mining-erp-backend\docs\uml-client\rendered\png\20-topography-crud-activity.png)
- [CRUD de pagos y reglas](C:\Users\garci\Documents\code\MineOS\mining-erp-backend\docs\uml-client\rendered\png\21-payments-rates-crud-activity.png)
- [CRUD de almacen y compras](C:\Users\garci\Documents\code\MineOS\mining-erp-backend\docs\uml-client\rendered\png\22-warehouse-purchases-crud-activity.png)
- [CRUD de hallazgos ambientales](C:\Users\garci\Documents\code\MineOS\mining-erp-backend\docs\uml-client\rendered\png\23-environment-crud-activity.png)

## 7. Resultado esperado de su revision

- confirmar origen y responsables de cada dato
- confirmar estados de negocio
- detectar reglas faltantes
- validar que los modulos desarrollados correspondan al proceso real
- priorizar ajustes sobre lenguaje, flujo o permisos
