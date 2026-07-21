import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mining_erp_mobile_blueprint/src/core/theme/app_theme.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/shift_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/catalog_option.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/offline_evidence_issue.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_evidence.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_incident.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_production.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_sync_status.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_validation.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_catalogs.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_segment_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/presentation/shift_detail_screen.dart';

void main() {
  group('shift detail evidence', () {
    testWidgets('can preview image evidence and relink it', (tester) async {
      final repository = _EvidenceShiftRepository();

      await tester.pumpWidget(
        MaterialApp(
          theme: AppTheme.light(),
          darkTheme: AppTheme.dark(),
          home: ShiftDetailScreen(
            repository: repository,
            shiftId: 7,
            canReviewValidation: true,
          ),
        ),
      );
      await tester.pumpAndSettle();

      final evidenceFile = find.text('frente-norte.png', skipOffstage: false);
      for (var i = 0; i < 28; i += 1) {
        if (evidenceFile.evaluate().isNotEmpty) {
          break;
        }

        await tester.drag(
          find.byType(Scrollable).first,
          const Offset(0, -260),
        );
        await tester.pumpAndSettle();
      }

      expect(evidenceFile, findsWidgets);

      expect(
        find.text('Ver o descargar', skipOffstage: false),
        findsWidgets,
      );
      expect(find.text('Volver a vincular', skipOffstage: false), findsWidgets);

      final previewButton = find
          .widgetWithText(
            OutlinedButton,
            'Ver o descargar',
            skipOffstage: false,
          )
          .first;
      await tester.ensureVisible(previewButton);
      await tester.pumpAndSettle();
      await tester.tap(previewButton);
      await tester.pumpAndSettle();

      expect(repository.downloadCalls, 1);
      expect(find.byType(InteractiveViewer), findsOneWidget);

      await tester.tapAt(const Offset(8, 8));
      await tester.pumpAndSettle();

      final relinkButton = find
          .widgetWithText(TextButton, 'Volver a vincular', skipOffstage: false)
          .first;
      await tester.ensureVisible(relinkButton);
      await tester.pumpAndSettle();
      await tester.tap(relinkButton);
      await tester.pumpAndSettle();
      expect(find.text('Volver a vincular evidencia'), findsOneWidget);

      await tester.tap(find.widgetWithText(FilledButton, 'Guardar'));
      await tester.pumpAndSettle();

      expect(repository.relinkCalls, 1);
      expect(repository.lastRelinkEvidenceId, 51);
      expect(repository.lastRelinkIncidentId, 11);
      expect(find.text('Evidencia vinculada.'), findsOneWidget);
    });
  });
}

final class _EvidenceShiftRepository implements ShiftRepository {
  int downloadCalls = 0;
  int offlinePreviewCalls = 0;
  int relinkCalls = 0;
  int? lastRelinkEvidenceId;
  int? lastRelinkIncidentId;

  ShiftSummary _shift = ShiftSummary(
    id: 7,
    shiftCode: 'A-302',
    frontId: 'Frente Norte',
    crewName: 'Cuadrilla Alfa',
    supervisorName: 'M. Reyes',
    status: 'open',
    revision: '2026-04-24T10:00:00Z',
    closedAt: null,
    incidents: const [
      ShiftIncident(
        id: 11,
        category: 'safety',
        description: 'Observacion de seguridad',
        isSensitive: true,
      ),
    ],
    evidences: const [
      ShiftEvidence(
        id: 51,
        shiftIncidentId: 11,
        fileName: 'frente-norte.png',
        mimeType: 'image/png',
        sizeBytes: 2048,
        uploadedAt: '2026-04-24 09:40',
      ),
    ],
    productions: const [
      ShiftProduction(
        id: 17,
        metricType: 'volume',
        quantity: 32.5,
        unit: 'm3',
        notes: 'Corte inicial',
      ),
    ],
    validation: const ShiftValidation(
      id: 91,
      decision: 'approved',
      notes: 'Todo en orden',
      reviewedAt: '2026-04-24 09:55',
    ),
  );

  @override
  Future<ShiftCatalogs> getCatalogs() async => const ShiftCatalogs(
        fronts: [CatalogOption(code: 'Frente Norte', label: 'Frente Norte')],
        crews: [CatalogOption(code: 'Cuadrilla Alfa', label: 'Cuadrilla Alfa')],
        incidentCategories: [
          CatalogOption(
            code: 'safety',
            label: 'Safety',
            isSensitiveDefault: true,
          ),
        ],
      );

  @override
  Future<ShiftSummary> getById(int shiftId) async => _shift;

  @override
  Future<ShiftSyncStatus> getSyncStatus() async => const ShiftSyncStatus();

  @override
  Future<List<OfflineEvidenceIssue>> listOfflineEvidenceIssues({
    int? shiftId,
  }) async =>
      const [];

  @override
  Future<DownloadedShiftEvidence> downloadEvidence({
    required int shiftId,
    required int evidenceId,
  }) async {
    downloadCalls += 1;
    return DownloadedShiftEvidence(
      fileName: 'frente-norte.png',
      mimeType: 'image/png',
      bytes: _onePixelPng,
    );
  }

  @override
  Future<DownloadedShiftEvidence> loadOfflineEvidence({
    required String localPath,
    required String fileName,
    String? mimeType,
  }) async {
    offlinePreviewCalls += 1;
    return DownloadedShiftEvidence(
      fileName: fileName,
      mimeType: mimeType,
      bytes: _onePixelPng,
    );
  }

  @override
  Future<ShiftSummary> relinkEvidence({
    required int shiftId,
    required int evidenceId,
    int? shiftIncidentId,
  }) async {
    relinkCalls += 1;
    lastRelinkEvidenceId = evidenceId;
    lastRelinkIncidentId = shiftIncidentId;
    _shift = ShiftSummary(
      id: _shift.id,
      shiftCode: _shift.shiftCode,
      frontId: _shift.frontId,
      crewName: _shift.crewName,
      supervisorName: _shift.supervisorName,
      status: _shift.status,
      revision: _shift.revision,
      closedAt: _shift.closedAt,
      incidents: _shift.incidents,
      evidences: [
        ShiftEvidence(
          id: 51,
          shiftIncidentId: shiftIncidentId,
          fileName: 'frente-norte.png',
          mimeType: 'image/png',
          sizeBytes: 2048,
          uploadedAt: '2026-04-24 09:40',
        ),
      ],
      productions: _shift.productions,
      validation: _shift.validation,
    );
    return _shift;
  }

  @override
  Future<List<ShiftSummary>> list({String? status}) {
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
  }) {
    throw UnimplementedError();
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
  Future<ShiftSummary> addProduction({
    required int shiftId,
    required String metricType,
    required double quantity,
    required String unit,
    String? notes,
    String? clientRevision,
  }) {
    throw UnimplementedError();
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
  }) {
    throw UnimplementedError();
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
  }) {
    throw UnimplementedError();
  }

  @override
  Future<ShiftSummary> closeSegment({
    required int shiftId,
    required int segmentId,
    String? clientRevision,
  }) {
    throw UnimplementedError();
  }

  @override
  Future<ShiftSummary> close(int shiftId, {String? clientRevision}) {
    throw UnimplementedError();
  }

  @override
  Future<ShiftSummary> reviewValidation({
    required int shiftId,
    required String decision,
    String? notes,
    String? clientRevision,
  }) {
    throw UnimplementedError();
  }

  @override
  Future<ShiftSyncStatus> syncPending() async => const ShiftSyncStatus();
}

const List<int> _onePixelPng = <int>[
  137,
  80,
  78,
  71,
  13,
  10,
  26,
  10,
  0,
  0,
  0,
  13,
  73,
  72,
  68,
  82,
  0,
  0,
  0,
  1,
  0,
  0,
  0,
  1,
  8,
  6,
  0,
  0,
  0,
  31,
  21,
  196,
  137,
  0,
  0,
  0,
  13,
  73,
  68,
  65,
  84,
  120,
  156,
  99,
  248,
  207,
  192,
  240,
  31,
  0,
  5,
  0,
  1,
  255,
  137,
  153,
  61,
  29,
  0,
  0,
  0,
  0,
  73,
  69,
  78,
  68,
  174,
  66,
  96,
  130,
];
