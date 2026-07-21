import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:mining_erp_mobile_blueprint/src/core/theme/app_theme.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/shift_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/catalog_option.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/offline_evidence_issue.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_catalogs.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_evidence.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_incident.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_production.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_segment_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_sync_status.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/presentation/create_shift_screen.dart';

void main() {
  testWidgets('starts operational shift with previous measurement and segments',
      (tester) async {
    final repository = _FakeCreateShiftRepository();

    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        darkTheme: AppTheme.dark(),
        home: CreateShiftScreen(
          repository: repository,
          initialSupervisorName: 'Supervisor Uno',
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(
      find.text('El folio del turno se genera automaticamente al guardar.'),
      findsOneWidget,
    );

    await tester.ensureVisible(find.byKey(const Key('previousShiftField')));
    await tester.pumpAndSettle();
    await tester.tap(
      find.byKey(const Key('previousShiftField')),
      warnIfMissed: false,
    );
    await tester.pumpAndSettle();
    await tester.tap(find.textContaining('SHIFT-120').last);
    await tester.pumpAndSettle();

    await tester.enterText(
      find.byKey(const Key('previousAdvanceMetersField')),
      '12.5',
    );
    await tester.enterText(
      find.byKey(const Key('previousMeasuredVolumeField')),
      '33.1',
    );

    await tester.drag(find.byType(Scrollable).first, const Offset(0, -900));
    await tester.pumpAndSettle();
    await tester.tap(find.widgetWithText(FilledButton, 'Iniciar turno'));
    await tester.pumpAndSettle();

    expect(repository.startCalls, 1);
    expect(repository.lastSupervisorName, 'Supervisor Uno');
    expect(repository.lastPreviousShiftId, 120);
    expect(repository.lastPreviousAdvanceMeters, 12.5);
    expect(repository.lastPreviousMeasuredVolume, 33.1);
    expect(repository.lastSegments, hasLength(1));
  });
}

final class _FakeCreateShiftRepository implements ShiftRepository {
  int startCalls = 0;
  String? lastSupervisorName;
  int? lastPreviousShiftId;
  double? lastPreviousAdvanceMeters;
  double? lastPreviousMeasuredVolume;
  List<ShiftSegmentSummary> lastSegments = const [];

  @override
  Future<ShiftCatalogs> getCatalogs() async => const ShiftCatalogs(
        fronts: [
          CatalogOption(code: 'FR-01', label: 'Frente Norte'),
          CatalogOption(code: 'FR-02', label: 'Frente Sur'),
        ],
        crews: [
          CatalogOption(code: 'CREW-A', label: 'Cuadrilla Alfa'),
          CatalogOption(code: 'CREW-B', label: 'Cuadrilla Beta'),
        ],
      );

  @override
  Future<List<ShiftSummary>> list({String? status}) async => [
        _sampleShift(id: 120, shiftCode: 'SHIFT-120'),
      ];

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
  }) async {
    startCalls += 1;
    lastSupervisorName = supervisorName;
    lastPreviousShiftId = previousShiftId;
    lastPreviousAdvanceMeters = previousAdvanceMeters;
    lastPreviousMeasuredVolume = previousMeasuredVolume;
    lastSegments = segments;

    return _sampleShift(
      id: 121,
      shiftCode: 'TUR-20260626-0001',
      supervisorName: supervisorName,
      segments: segments,
    );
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
  Future<ShiftSummary> getById(int shiftId) {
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
  }) {
    throw UnimplementedError();
  }

  @override
  Future<ShiftSyncStatus> getSyncStatus() {
    throw UnimplementedError();
  }

  @override
  Future<ShiftSyncStatus> syncPending() {
    throw UnimplementedError();
  }

  @override
  Future<List<OfflineEvidenceIssue>> listOfflineEvidenceIssues({
    int? shiftId,
  }) {
    throw UnimplementedError();
  }

  @override
  Future<DownloadedShiftEvidence> loadOfflineEvidence({
    required String localPath,
    required String fileName,
    String? mimeType,
  }) {
    throw UnimplementedError();
  }
}

ShiftSummary _sampleShift({
  required int id,
  required String shiftCode,
  String supervisorName = 'Supervisor Base',
  List<ShiftSegmentSummary> segments = const [],
}) {
  return ShiftSummary(
    id: id,
    shiftCode: shiftCode,
    frontId: 'FR-01',
    crewName: 'CREW-A',
    supervisorName: supervisorName,
    status: 'open',
    incidents: const <ShiftIncident>[],
    evidences: const <ShiftEvidence>[],
    productions: const <ShiftProduction>[],
    segments: segments,
    validation: null,
    capturedMeasurements: const [],
  );
}
