import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/application/session_controller.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/data/fake_auth_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/domain/auth_session.dart';
import 'package:mining_erp_mobile_blueprint/src/core/theme/app_theme.dart';
import 'package:mining_erp_mobile_blueprint/src/features/admin/data/admin_catalog_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/admin/presentation/mobile_admin_screen.dart';
import 'package:mining_erp_mobile_blueprint/src/features/dashboard/presentation/dashboard_screen.dart';
import 'package:mining_erp_mobile_blueprint/src/features/reporting/data/operations_reporting_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/reporting/domain/operations_report.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/shift_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/catalog_option.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/offline_evidence_issue.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_catalogs.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_evidence.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_incident.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_production.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_sync_conflict.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_sync_status.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_validation.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_segment_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/presentation/shift_detail_screen.dart';

void main() {
  group('shift sync widgets', () {
    testWidgets('dashboard shows sync state and allows manual retry',
        (tester) async {
      final sessionController = SessionController(
        authRepository: FakeAuthRepository(
          initialSession: const AuthSession(
            userName: 'Supervisor Uno',
            email: 'ops@mineos.test',
            token: 'fake-token',
            roles: ['supervisor'],
            permissions: ['shift.validation.review'],
          ),
        ),
      );
      await sessionController.restoreSession();

      final repository = _FakeShiftRepository(
        shifts: [_sampleShift()],
        initialSyncStatus: const ShiftSyncStatus(
          pendingOperations: 3,
          lastSuccessfulSyncAt: '2026-04-22 08:10',
          recentConflicts: [
            ShiftSyncConflictEntry(
              shiftId: 7,
              shiftCode: 'A-302',
              operationType: 'production',
              message:
                  'El turno cambio en servidor antes de aplicar la operacion.',
              discardedAt: '2026-04-22 08:40',
            ),
          ],
        ),
        syncedStatus: const ShiftSyncStatus(
          pendingOperations: 0,
          lastSuccessfulSyncAt: '2026-04-22 08:45',
        ),
      );

      await tester.pumpWidget(
        _TestApp(
          child: DashboardScreen(
            sessionController: sessionController,
            repository: repository,
            reportingRepository: const _FakeOperationsReportingRepository(),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('ops@mineos.test'), findsOneWidget);
      expect(
        find.text('3 pendientes - ultimo sync 2026-04-22 08:10'),
        findsOneWidget,
      );
      expect(find.textContaining('1 conflictos recientes'), findsOneWidget);
      expect(
        find.textContaining('Turno A-302 - produccion descartada'),
        findsOneWidget,
      );

      await tester.tap(find.widgetWithText(TextButton, 'Reintentar sync'));
      await tester.pump();
      await tester.pumpAndSettle();

      expect(repository.syncPendingCalls, 1);
      expect(
        find.text('Sin pendientes - ultimo sync 2026-04-22 08:45'),
        findsOneWidget,
      );
    });

    testWidgets('shift detail shows pending sync state and refreshes it',
        (tester) async {
      final repository = _FakeShiftRepository(
        shifts: [
          _sampleShift(
            evidences: const [
              ShiftEvidence(
                id: 21,
                fileName: 'frente-norte.jpg',
                mimeType: 'image/jpeg',
                sizeBytes: 4096,
                uploadedAt: '2026-04-22 08:00',
                isPendingSync: true,
              ),
            ],
          ),
        ],
        initialSyncStatus: const ShiftSyncStatus(
          pendingOperations: 2,
          lastSuccessfulSyncAt: '2026-04-22 09:00',
          recentConflicts: [
            ShiftSyncConflictEntry(
              shiftId: 7,
              shiftCode: 'A-302',
              operationType: 'validation',
              message:
                  'El turno cambio en servidor antes de aplicar la operacion.',
              discardedAt: '2026-04-22 09:20',
            ),
          ],
        ),
        syncedStatus: const ShiftSyncStatus(
          pendingOperations: 0,
          lastSuccessfulSyncAt: '2026-04-22 09:30',
        ),
      );

      await tester.pumpWidget(
        _TestApp(
          child: ShiftDetailScreen(
            repository: repository,
            shiftId: 7,
            canReviewValidation: true,
          ),
        ),
      );
      await tester.pumpAndSettle();

      await tester.scrollUntilVisible(
        find.text('2 operaciones pendientes'),
        220,
        scrollable: find.byType(Scrollable).first,
      );
      expect(find.text('2 operaciones pendientes'), findsOneWidget);
      expect(
        find.text('Ultimo sync exitoso: 2026-04-22 09:00'),
        findsOneWidget,
      );
      expect(find.text('Conflictos de sincronizacion'), findsOneWidget);
      expect(find.textContaining('Validacion descartada'), findsOneWidget);
      final syncButton = find.widgetWithText(FilledButton, 'Sincronizar');
      await tester.scrollUntilVisible(
        syncButton,
        200,
        scrollable: find.byType(Scrollable).first,
      );
      final button = tester.widget<FilledButton>(syncButton);
      button.onPressed!.call();
      await tester.pump();
      await tester.pumpAndSettle();

      expect(repository.syncPendingCalls, 1);
      expect(find.text('Sin operaciones pendientes'), findsOneWidget);
      expect(
        find.text('Ultimo sync exitoso: 2026-04-22 09:30'),
        findsOneWidget,
      );
    });

    testWidgets('initial production conflict opens prefilled recapture dialog',
        (tester) async {
      final repository = _FakeShiftRepository(
        shifts: [_sampleShift(status: 'open')],
        initialSyncStatus: const ShiftSyncStatus(),
        syncedStatus: const ShiftSyncStatus(),
      );

      await tester.pumpWidget(
        _TestApp(
          child: ShiftDetailScreen(
            repository: repository,
            shiftId: 7,
            canReviewValidation: true,
            initialConflict: const ShiftSyncConflictEntry(
              shiftId: 7,
              shiftCode: 'A-302',
              operationType: 'production',
              message: 'conflict',
              discardedAt: '2026-04-22 10:00',
              payload: {
                'metricType': 'advance',
                'quantity': 12.5,
                'unit': 'meters',
                'notes': 'Recaptura requerida',
              },
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('Registrar producción'), findsOneWidget);
      expect(find.text('12.5'), findsOneWidget);
      expect(find.text('Recaptura requerida'), findsOneWidget);

      await tester.tap(find.widgetWithText(FilledButton, 'Guardar'));
      await tester.pumpAndSettle();

      expect(repository.addProductionCalls, 1);
      expect(repository.lastProductionMetricType, 'advance');
      expect(repository.lastProductionUnit, 'meters');
    });

    testWidgets('initial validation conflict opens prefilled review dialog',
        (tester) async {
      final repository = _FakeShiftRepository(
        shifts: [_sampleShift()],
        initialSyncStatus: const ShiftSyncStatus(),
        syncedStatus: const ShiftSyncStatus(),
      );

      await tester.pumpWidget(
        _TestApp(
          child: ShiftDetailScreen(
            repository: repository,
            shiftId: 7,
            canReviewValidation: true,
            initialConflict: const ShiftSyncConflictEntry(
              shiftId: 7,
              shiftCode: 'A-302',
              operationType: 'validation',
              message: 'conflict',
              discardedAt: '2026-04-22 10:10',
              payload: {
                'decision': 'rework',
                'notes': 'Volver a revisar soporte',
              },
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.widgetWithText(AlertDialog, 'Revisar validación'),
          findsOneWidget);
      expect(find.text('Volver a revisar soporte'), findsOneWidget);

      await tester.tap(find.widgetWithText(FilledButton, 'Guardar'));
      await tester.pumpAndSettle();

      expect(repository.reviewValidationCalls, 1);
      expect(repository.lastValidationDecision, 'rework');
    });

    testWidgets('initial incident conflict opens prefilled recapture dialog',
        (tester) async {
      final repository = _FakeShiftRepository(
        shifts: [_sampleShift(status: 'open')],
        initialSyncStatus: const ShiftSyncStatus(),
        syncedStatus: const ShiftSyncStatus(),
      );

      await tester.pumpWidget(
        _TestApp(
          child: ShiftDetailScreen(
            repository: repository,
            shiftId: 7,
            canReviewValidation: true,
            initialConflict: const ShiftSyncConflictEntry(
              shiftId: 7,
              shiftCode: 'A-302',
              operationType: 'incident',
              message: 'conflict',
              discardedAt: '2026-04-22 10:20',
              payload: {
                'category': 'safety',
                'description': 'Recapturar observacion',
                'isSensitive': true,
              },
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('Nueva incidencia'), findsOneWidget);
      expect(find.text('Recapturar observacion'), findsOneWidget);

      await tester.tap(find.widgetWithText(FilledButton, 'Guardar'));
      await tester.pumpAndSettle();

      expect(repository.addIncidentCalls, 1);
      expect(repository.lastIncidentCategory, 'safety');
      expect(repository.lastIncidentSensitive, isTrue);
    });

    testWidgets('dashboard shows attach action for evidence conflicts',
        (tester) async {
      final sessionController = SessionController(
        authRepository: FakeAuthRepository(
          initialSession: const AuthSession(
            userName: 'Supervisor Uno',
            email: 'ops@mineos.test',
            token: 'fake-token',
            roles: ['supervisor'],
            permissions: ['shift.validation.review'],
          ),
        ),
      );
      await sessionController.restoreSession();

      final repository = _FakeShiftRepository(
        shifts: [_sampleShift()],
        initialSyncStatus: const ShiftSyncStatus(
          recentConflicts: [
            ShiftSyncConflictEntry(
              shiftId: 7,
              shiftCode: 'A-302',
              operationType: 'evidence',
              message: 'conflict',
              discardedAt: '2026-04-22 10:30',
            ),
          ],
        ),
        syncedStatus: const ShiftSyncStatus(),
      );

      await tester.pumpWidget(
        _TestApp(
          child: DashboardScreen(
            sessionController: sessionController,
            repository: repository,
            reportingRepository: const _FakeOperationsReportingRepository(),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.widgetWithText(TextButton, 'Adjuntar'), findsOneWidget);
    });

    testWidgets('dashboard opens the conflict center with the full ledger',
        (tester) async {
      final sessionController = SessionController(
        authRepository: FakeAuthRepository(
          initialSession: const AuthSession(
            userName: 'Supervisor Uno',
            email: 'ops@mineos.test',
            token: 'fake-token',
            roles: ['supervisor'],
            permissions: ['shift.validation.review'],
          ),
        ),
      );
      await sessionController.restoreSession();

      final repository = _FakeShiftRepository(
        shifts: [_sampleShift()],
        initialSyncStatus: const ShiftSyncStatus(
          recentConflicts: [
            ShiftSyncConflictEntry(
              shiftId: 7,
              shiftCode: 'A-302',
              operationType: 'production',
              message: 'conflict',
              discardedAt: '2026-04-22 10:30',
            ),
            ShiftSyncConflictEntry(
              shiftId: 7,
              shiftCode: 'A-302',
              operationType: 'incident',
              message: 'conflict',
              discardedAt: '2026-04-22 10:31',
            ),
            ShiftSyncConflictEntry(
              shiftId: 7,
              shiftCode: 'A-302',
              operationType: 'evidence',
              message: 'conflict',
              discardedAt: '2026-04-22 10:32',
            ),
            ShiftSyncConflictEntry(
              shiftId: 7,
              shiftCode: 'A-302',
              operationType: 'validation',
              message: 'conflict',
              discardedAt: '2026-04-22 10:33',
              payload: {
                'decision': 'approved',
                'notes': 'Lista para aprobar',
              },
            ),
          ],
        ),
        syncedStatus: const ShiftSyncStatus(),
      );

      await tester.pumpWidget(
        _TestApp(
          child: DashboardScreen(
            sessionController: sessionController,
            repository: repository,
            reportingRepository: const _FakeOperationsReportingRepository(),
          ),
        ),
      );
      await tester.pumpAndSettle();

      await tester.tap(find.widgetWithText(TextButton, 'Ver centro completo'));
      await tester.pumpAndSettle();

      expect(find.text('Centro de conflictos'), findsOneWidget);
      expect(find.textContaining('4 conflictos listos para revisión'),
          findsOneWidget);
    });

    testWidgets('dashboard opens mobile reporting from bottom navigation',
        (tester) async {
      final sessionController = SessionController(
        authRepository: FakeAuthRepository(
          initialSession: const AuthSession(
            userName: 'Supervisor Uno',
            email: 'ops@mineos.test',
            token: 'fake-token',
            roles: ['supervisor'],
            permissions: ['shift.validation.review'],
          ),
        ),
      );
      await sessionController.restoreSession();

      final repository = _FakeShiftRepository(
        shifts: [_sampleShift()],
        initialSyncStatus: const ShiftSyncStatus(
          lastSuccessfulSyncAt: '2026-04-23 09:00',
        ),
        syncedStatus: const ShiftSyncStatus(),
      );

      await tester.pumpWidget(
        _TestApp(
          child: DashboardScreen(
            sessionController: sessionController,
            repository: repository,
            reportingRepository: const _FakeOperationsReportingRepository(),
          ),
        ),
      );
      await tester.pumpAndSettle();

      await tester.tap(find.text('Reportes'));
      await tester.pumpAndSettle();

      expect(find.text('Reportes'), findsOneWidget);
      expect(find.text('Desde'), findsOneWidget);
      expect(find.text('Hasta'), findsOneWidget);

      await tester.tap(find.text('Solo brechas'));
      await tester.pumpAndSettle();

      expect(find.text('Solo brechas'), findsOneWidget);
    });

    testWidgets('dashboard opens mobile admin from safety navigation',
        (tester) async {
      final sessionController = SessionController(
        authRepository: FakeAuthRepository(
          initialSession: const AuthSession(
            userName: 'Supervisor Uno',
            email: 'ops@mineos.test',
            token: 'fake-token',
            roles: ['supervisor'],
            permissions: ['shift.validation.review', 'shift.capture.evidence'],
          ),
        ),
      );
      await sessionController.restoreSession();

      final repository = _FakeShiftRepository(
        shifts: [_sampleShift()],
        initialSyncStatus: const ShiftSyncStatus(),
        syncedStatus: const ShiftSyncStatus(),
      );

      await tester.pumpWidget(
        _TestApp(
          child: DashboardScreen(
            sessionController: sessionController,
            repository: repository,
          ),
        ),
      );
      await tester.pumpAndSettle();

      await tester.tap(find.text('Seguridad'));
      await tester.pumpAndSettle();

      expect(find.text('Administracion movil'), findsOneWidget);
      expect(find.text('Supervisor Uno'), findsOneWidget);
      expect(find.textContaining('ops@mineos.test'), findsOneWidget);
      expect(find.textContaining('2'), findsWidgets);
    });

    testWidgets('mobile admin can create catalog entries when permitted',
        (tester) async {
      final repository = _FakeShiftRepository(
        shifts: [_sampleShift()],
        initialSyncStatus: const ShiftSyncStatus(),
        syncedStatus: const ShiftSyncStatus(),
      );
      final adminRepository = _FakeAdminCatalogRepository();

      await tester.pumpWidget(
        _TestApp(
          child: MobileAdminScreen(
            repository: repository,
            adminRepository: adminRepository,
            session: const AuthSession(
              userName: 'Catalog Admin',
              email: 'admin@mineos.test',
              token: 'fake-token',
              roles: ['admin'],
              permissions: ['operations.catalogs.manage'],
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('EDITABLE'), findsOneWidget);
      await tester.drag(find.byType(ListView), const Offset(0, -700));
      await tester.pumpAndSettle();
      expect(find.text('Agregar'), findsWidgets);

      await tester.tap(find.widgetWithText(TextButton, 'Agregar').first);
      await tester.pumpAndSettle();
      await tester.enterText(find.byType(TextFormField).at(0), 'FR-77');
      await tester.enterText(find.byType(TextFormField).at(1), 'Frente 77');
      await tester.tap(find.widgetWithText(FilledButton, 'Guardar'));
      await tester.pumpAndSettle();

      expect(adminRepository.createCalls, 1);
      expect(adminRepository.lastKind, AdminCatalogKind.front);
      expect(adminRepository.lastOption?.code, 'FR-77');
    });

    testWidgets('mobile admin hides management actions without permission',
        (tester) async {
      final repository = _FakeShiftRepository(
        shifts: [_sampleShift()],
        initialSyncStatus: const ShiftSyncStatus(),
        syncedStatus: const ShiftSyncStatus(),
      );

      await tester.pumpWidget(
        _TestApp(
          child: MobileAdminScreen(
            repository: repository,
            session: const AuthSession(
              userName: 'Read Only',
              email: 'readonly@mineos.test',
              token: 'fake-token',
              roles: ['supervisor'],
              permissions: ['shift.capture.view'],
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      expect(
        find.text('READ ONLY').evaluate().isNotEmpty ||
            find.text('SOLO LECTURA').evaluate().isNotEmpty,
        isTrue,
      );
      expect(find.text('Agregar'), findsNothing);
      expect(find.byIcon(Icons.edit), findsNothing);
      expect(find.byIcon(Icons.delete_outline), findsNothing);
    });

    testWidgets('mobile admin validates catalog code before submit',
        (tester) async {
      final repository = _FakeShiftRepository(
        shifts: [_sampleShift()],
        initialSyncStatus: const ShiftSyncStatus(),
        syncedStatus: const ShiftSyncStatus(),
      );
      final adminRepository = _FakeAdminCatalogRepository();

      await tester.pumpWidget(
        _TestApp(
          child: MobileAdminScreen(
            repository: repository,
            adminRepository: adminRepository,
            session: const AuthSession(
              userName: 'Catalog Admin',
              email: 'admin@mineos.test',
              token: 'fake-token',
              roles: ['admin'],
              permissions: ['operations.catalogs.manage'],
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();

      await tester.drag(find.byType(ListView), const Offset(0, -700));
      await tester.pumpAndSettle();
      await tester.tap(find.widgetWithText(TextButton, 'Agregar').first);
      await tester.pumpAndSettle();
      await tester.enterText(find.byType(TextFormField).at(0), 'FR 77');
      await tester.enterText(
          find.byType(TextFormField).at(1), 'Frente invalido');
      await tester.tap(find.widgetWithText(FilledButton, 'Guardar'));
      await tester.pumpAndSettle();

      expect(find.text('Usa solo letras, números, guion y guion bajo.'),
          findsOneWidget);
      expect(adminRepository.createCalls, 0);
    });
  });
}

class _TestApp extends StatelessWidget {
  const _TestApp({
    required this.child,
  });

  final Widget child;

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      theme: AppTheme.light(),
      darkTheme: AppTheme.dark(),
      home: child,
    );
  }
}

final class _FakeShiftRepository implements ShiftRepository {
  _FakeShiftRepository({
    required List<ShiftSummary> shifts,
    required this.initialSyncStatus,
    required this.syncedStatus,
  })  : _shifts = {
          for (final shift in shifts) shift.id: shift,
        },
        _syncStatus = initialSyncStatus;

  final ShiftSyncStatus initialSyncStatus;
  final ShiftSyncStatus syncedStatus;
  final Map<int, ShiftSummary> _shifts;

  ShiftSyncStatus _syncStatus;
  int syncPendingCalls = 0;
  int addIncidentCalls = 0;
  int addProductionCalls = 0;
  int reviewValidationCalls = 0;
  String? lastIncidentCategory;
  bool? lastIncidentSensitive;
  String? lastProductionMetricType;
  String? lastProductionUnit;
  String? lastValidationDecision;

  @override
  Future<ShiftCatalogs> getCatalogs() async => const ShiftCatalogs(
        fronts: [
          CatalogOption(code: 'Frente Norte', label: 'Frente Norte'),
        ],
        crews: [
          CatalogOption(code: 'Cuadrilla Alfa', label: 'Cuadrilla Alfa'),
        ],
        incidentCategories: [
          CatalogOption(
            code: 'safety',
            label: 'Safety',
            isSensitiveDefault: true,
          ),
        ],
      );

  @override
  Future<List<ShiftSummary>> list({String? status}) async => _shifts.values
      .where((shift) => status == null || shift.status == status)
      .toList();

  @override
  Future<ShiftSummary> getById(int shiftId) async => _shifts[shiftId]!;

  @override
  Future<ShiftSyncStatus> getSyncStatus() async => _syncStatus;

  @override
  Future<ShiftSyncStatus> syncPending() async {
    syncPendingCalls += 1;
    _syncStatus = syncedStatus;
    return _syncStatus;
  }

  @override
  Future<List<OfflineEvidenceIssue>> listOfflineEvidenceIssues({
    int? shiftId,
  }) async =>
      const [];

  @override
  Future<DownloadedShiftEvidence> loadOfflineEvidence({
    required String localPath,
    required String fileName,
    String? mimeType,
  }) {
    throw UnimplementedError();
  }

  @override
  Future<ShiftSummary> create({
    required String frontId,
    required String crewName,
    required String supervisorName,
    String? notes,
  }) {
    throw UnimplementedError();
  }

  @override
  Future<ShiftSummary> startOperationalShift({
    required String supervisorName,
    required List<ShiftSegmentSummary> segments,
    String? notes,
    int? previousShiftId,
    String? previousFrontId,
    String? previousCrewCode,
    double? previousAdvanceMeters,
    double? previousMeasuredVolume,
    String? previousMeasurementComments,
    String? previousMeasuredAt,
  }) {
    throw UnimplementedError();
  }

  @override
  Future<ShiftSummary> addIncident({
    required int shiftId,
    required String category,
    required String description,
    required bool isSensitive,
    String? clientRevision,
  }) async {
    addIncidentCalls += 1;
    lastIncidentCategory = category;
    lastIncidentSensitive = isSensitive;
    return _shifts[shiftId]!;
  }

  @override
  Future<ShiftSummary> uploadEvidence({
    required int shiftId,
    required Uint8List bytes,
    required String fileName,
    int? shiftIncidentId,
    String? clientRevision,
  }) {
    throw UnimplementedError();
  }

  @override
  Future<DownloadedShiftEvidence> downloadEvidence({
    required int shiftId,
    required int evidenceId,
  }) {
    throw UnimplementedError();
  }

  @override
  Future<ShiftSummary> relinkEvidence({
    required int shiftId,
    required int evidenceId,
    int? shiftIncidentId,
  }) {
    throw UnimplementedError();
  }

  @override
  Future<ShiftSummary> addProduction({
    required int shiftId,
    required String metricType,
    required double quantity,
    required String unit,
    String? notes,
    String? clientRevision,
  }) async {
    addProductionCalls += 1;
    lastProductionMetricType = metricType;
    lastProductionUnit = unit;
    return _shifts[shiftId]!;
  }

  @override
  Future<ShiftSummary> addBlastingReport({
    required int shiftId,
    required int blastHoleCount,
    required String blastHoleType,
    required int loadedHoleCount,
    required bool fired,
    String? notes,
    Uint8List? photoBytes,
    String? photoFileName,
    String? clientRevision,
  }) async {
    return _shifts[shiftId]!;
  }

  @override
  Future<ShiftSummary> addHaulageRecord({
    required int shiftId,
    required String equipmentType,
    required String operatorName,
    String? frontId,
    int? bucketCount,
    int? tripCount,
    String? notes,
    required List<Map<String, dynamic>> lines,
    String? clientRevision,
  }) async {
    return _shifts[shiftId]!;
  }

  @override
  Future<ShiftSummary> closeSegment({
    required int shiftId,
    required int segmentId,
    String? clientRevision,
  }) async {
    return _shifts[shiftId]!;
  }

  @override
  Future<ShiftSummary> close(
    int shiftId, {
    String? clientRevision,
  }) {
    throw UnimplementedError();
  }

  @override
  Future<ShiftSummary> reviewValidation({
    required int shiftId,
    required String decision,
    String? notes,
    String? clientRevision,
  }) async {
    reviewValidationCalls += 1;
    lastValidationDecision = decision;
    return _shifts[shiftId]!;
  }
}

final class _FakeOperationsReportingRepository
    implements OperationsReportingRepository {
  const _FakeOperationsReportingRepository();

  @override
  Future<OperationsReport> getOperationsReport({
    String? status,
    String? frontId,
    String? dateFrom,
    String? dateTo,
    bool onlyEvidenceGaps = false,
  }) async {
    if (onlyEvidenceGaps) {
      return const OperationsReport(
        metrics: OperationsReportMetrics(
          shifts: 0,
          open: 0,
          closed: 0,
          closureRate: 0,
          productions: 0,
          incidents: 0,
          evidences: 0,
          evidenceGap: 0,
          approved: 0,
        ),
        fronts: [],
        trend: [],
      );
    }

    return const OperationsReport(
      metrics: OperationsReportMetrics(
        shifts: 1,
        open: 0,
        closed: 1,
        closureRate: 100,
        productions: 1,
        incidents: 1,
        evidences: 1,
        evidenceGap: 0,
        approved: 0,
      ),
      fronts: [
        OperationsFrontReport(
          frontId: 'Frente Norte',
          shifts: 1,
          closed: 1,
          open: 0,
          productions: 1,
          incidents: 1,
          evidences: 1,
          evidenceGap: 0,
          approved: 0,
        ),
      ],
      trend: [
        OperationsTrendReport(
          date: '2026-04-23',
          shifts: 1,
          closed: 1,
          productions: 1,
          incidents: 1,
          evidences: 1,
        ),
      ],
    );
  }
}

final class _FakeAdminCatalogRepository implements AdminCatalogRepository {
  int createCalls = 0;
  int updateCalls = 0;
  int deleteCalls = 0;
  AdminCatalogKind? lastKind;
  CatalogOption? lastOption;
  String? lastCode;

  @override
  Future<void> createCatalogOption({
    required AdminCatalogKind kind,
    required CatalogOption option,
  }) async {
    createCalls += 1;
    lastKind = kind;
    lastOption = option;
  }

  @override
  Future<void> updateCatalogOption({
    required AdminCatalogKind kind,
    required String currentCode,
    required CatalogOption option,
  }) async {
    updateCalls += 1;
    lastKind = kind;
    lastCode = currentCode;
    lastOption = option;
  }

  @override
  Future<void> deleteCatalogOption({
    required AdminCatalogKind kind,
    required String code,
  }) async {
    deleteCalls += 1;
    lastKind = kind;
    lastCode = code;
  }
}

ShiftSummary _sampleShift({
  String status = 'closed',
  List<ShiftIncident> incidents = const [
    ShiftIncident(
      id: 11,
      category: 'safety',
      description: 'Observacion de seguridad',
      isSensitive: true,
    ),
  ],
  List<ShiftEvidence> evidences = const [],
  List<ShiftProduction> productions = const [
    ShiftProduction(
      id: 17,
      metricType: 'volume',
      quantity: 32.5,
      unit: 'm3',
      notes: 'Corte inicial',
    ),
  ],
}) {
  return ShiftSummary(
    id: 7,
    shiftCode: 'A-302',
    frontId: 'Frente Norte',
    crewName: 'Cuadrilla Alfa',
    supervisorName: 'M. Reyes',
    status: status,
    revision: '2026-04-22T09:00:00Z',
    closedAt: '2026-04-22 08:00',
    incidents: incidents,
    evidences: evidences,
    productions: productions,
    validation: const ShiftValidation(
      id: 31,
      decision: 'pending',
      reviewedBy: 5,
      reviewedByName: 'Supervisor Uno',
      reviewedAt: '2026-04-22 08:05',
      notes: 'Esperando conciliacion',
    ),
  );
}
