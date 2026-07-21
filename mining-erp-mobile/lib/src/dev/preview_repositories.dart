import 'dart:typed_data';

import 'package:mining_erp_mobile_blueprint/src/core/auth/domain/auth_session.dart';
import 'package:mining_erp_mobile_blueprint/src/features/admin/data/admin_catalog_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/reporting/data/operations_reporting_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/reporting/domain/operations_report.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/shift_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/advance_measurement_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/catalog_option.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/haulage_line_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/haulage_record_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/offline_evidence_issue.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_blasting_report_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_catalogs.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_evidence.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_incident.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_production.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_segment_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_sync_status.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_validation.dart';

const AuthSession kPreviewSession = AuthSession(
  userName: 'Supervisor Demo',
  email: 'supervisor.demo@mining-erp.test',
  token: 'preview-token',
  roles: ['supervisor', 'admin'],
  permissions: [
    'shift.capture.create',
    'shift.capture.view',
    'shift.capture.close',
    'shift.capture.evidence',
    'shift.capture.incident',
    'shift.production.create',
    'shift.validation.review',
    'operations.catalogs.manage',
    'system.admin',
  ],
);

final class PreviewShiftRepository implements ShiftRepository {
  PreviewShiftRepository() {
    _seed();
  }

  final Map<int, ShiftSummary> _shifts = {};
  int _nextShiftId = 320;
  int _nextIncidentId = 900;
  int _nextEvidenceId = 1200;
  int _nextProductionId = 1500;
  int _nextValidationId = 2000;
  int _nextHaulageId = 2400;
  int _nextLineId = 2600;
  int _nextBlastId = 2800;

  ShiftCatalogs _catalogs = const ShiftCatalogs(
    fronts: [
      CatalogOption(code: 'FRENTE-120', label: 'Frente 120'),
      CatalogOption(code: 'FRENTE-325', label: 'Frente 325'),
      CatalogOption(code: 'Rampa Norte', label: 'Rampa Norte'),
    ],
    crews: [
      CatalogOption(code: 'CUAD-A', label: 'Cuadrilla Alfa'),
      CatalogOption(code: 'CUAD-B', label: 'Cuadrilla Beta'),
      CatalogOption(code: 'CUAD-C', label: 'Cuadrilla Gamma'),
    ],
    incidentCategories: [
      CatalogOption(
        code: 'seguridad',
        label: 'Seguridad',
        isSensitiveDefault: true,
      ),
      CatalogOption(code: 'operacion', label: 'Operacion'),
      CatalogOption(code: 'mantenimiento', label: 'Mantenimiento'),
    ],
  );

  void _seed() {
    final now = DateTime.now();
    final recentDate = now.subtract(const Duration(hours: 9)).toIso8601String();

    _shifts[301] = ShiftSummary(
      id: 301,
      shiftCode: 'TUR-20260629-0007',
      frontId: 'FRENTE-120',
      crewName: 'CUAD-A',
      supervisorName: 'Supervisor Demo',
      status: 'closed',
      createdAt: recentDate,
      operationalDate: recentDate,
      closedAt: now.subtract(const Duration(hours: 1)).toIso8601String(),
      notes: 'Turno anterior conciliado y listo para validacion.',
      segments: const [
        ShiftSegmentSummary(
          id: 7001,
          sequence: 1,
          frontId: 'FRENTE-120',
          crewCode: 'CUAD-A',
          startedAt: '2026-06-29T19:00:00',
          endedAt: '2026-06-30T01:00:00',
        ),
      ],
      incidents: const [
        ShiftIncident(
          id: 810,
          category: 'seguridad',
          description: 'Charla de seguridad registrada.',
          isSensitive: true,
        ),
      ],
      evidences: const [
        ShiftEvidence(
          id: 1100,
          fileName: 'charla-seguridad.jpg',
          sizeBytes: 182400,
          mimeType: 'image/jpeg',
          uploadedAt: '2026-06-30T00:10:00',
        ),
      ],
      productions: const [
        ShiftProduction(
          id: 1400,
          metricType: 'avance',
          quantity: 18.5,
          unit: 'm',
          notes: 'Avance neto conciliado',
        ),
      ],
      capturedMeasurements: const [
        AdvanceMeasurementSummary(
          id: 1,
          shiftId: 301,
          frontId: 'FRENTE-120',
          crewCode: 'CUAD-A',
          measuredAt: '2026-06-30T00:15:00',
          advanceMeters: 18.5,
          measuredVolume: 74.0,
          comments: 'Medicion preliminar',
        ),
      ],
      validation: const ShiftValidation(
        id: 1,
        decision: 'approved',
        reviewedByName: 'Residente Demo',
        reviewedAt: '2026-06-30T01:30:00',
      ),
    );
  }

  @override
  Future<ShiftCatalogs> getCatalogs() async => _catalogs;

  @override
  Future<List<ShiftSummary>> list({String? status}) async {
    final shifts = _shifts.values
        .where((shift) => status == null || shift.status == status)
        .toList()
      ..sort((a, b) => b.id.compareTo(a.id));
    return shifts;
  }

  @override
  Future<ShiftSummary> create({
    required String frontId,
    required String crewName,
    required String supervisorName,
    String? notes,
  }) async {
    final shift = _buildShift(
      id: _nextShiftId++,
      shiftCode: _nextShiftCode(),
      frontId: frontId,
      crewName: crewName,
      supervisorName: supervisorName,
      notes: notes,
      status: 'open',
      segments: [
        ShiftSegmentSummary(
          id: DateTime.now().millisecondsSinceEpoch,
          sequence: 1,
          frontId: frontId,
          crewCode: crewName,
          startedAt: DateTime.now().toIso8601String(),
        ),
      ],
    );

    _shifts[shift.id] = shift;
    return shift;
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
  }) async {
    final firstSegment = segments.first;
    final normalizedSegments = [
      for (var i = 0; i < segments.length; i++)
        ShiftSegmentSummary(
          id: segments[i].id ?? DateTime.now().millisecondsSinceEpoch + i,
          sequence: i + 1,
          frontId: segments[i].frontId,
          crewCode: segments[i].crewCode,
          notes: segments[i].notes,
          startedAt: segments[i].startedAt ?? DateTime.now().toIso8601String(),
          endedAt: segments[i].endedAt,
        ),
    ];

    final measurements = previousAdvanceMeters == null
        ? const <AdvanceMeasurementSummary>[]
        : [
            AdvanceMeasurementSummary(
              id: DateTime.now().millisecondsSinceEpoch,
              shiftId: _nextShiftId,
              frontId: previousFrontId ?? firstSegment.frontId,
              crewCode: previousCrewCode,
              measuredAt:
                  previousMeasuredAt ?? DateTime.now().toIso8601String(),
              advanceMeters: previousAdvanceMeters,
              measuredVolume: previousMeasuredVolume ?? 0,
              comments: previousMeasurementComments,
            ),
          ];

    final shift = _buildShift(
      id: _nextShiftId++,
      shiftCode: _nextShiftCode(),
      frontId: firstSegment.frontId,
      crewName: firstSegment.crewCode,
      supervisorName: supervisorName,
      notes: notes,
      status: 'open',
      segments: normalizedSegments,
      capturedMeasurements: measurements,
    );

    _shifts[shift.id] = shift;
    return shift;
  }

  @override
  Future<ShiftSummary> getById(int shiftId) async => _shifts[shiftId]!;

  @override
  Future<ShiftSummary> addIncident({
    required int shiftId,
    required String category,
    required String description,
    required bool isSensitive,
    String? clientRevision,
  }) async {
    final shift = _shifts[shiftId]!;
    final updated = _copyShift(
      shift,
      incidents: [
        ...shift.incidents,
        ShiftIncident(
          id: _nextIncidentId++,
          category: category,
          description: description,
          isSensitive: isSensitive,
        ),
      ],
    );
    _shifts[shiftId] = updated;
    return updated;
  }

  @override
  Future<ShiftSummary> uploadEvidence({
    required int shiftId,
    required Uint8List bytes,
    required String fileName,
    int? shiftIncidentId,
    String? clientRevision,
  }) async {
    final shift = _shifts[shiftId]!;
    final updated = _copyShift(
      shift,
      evidences: [
        ...shift.evidences,
        ShiftEvidence(
          id: _nextEvidenceId++,
          shiftIncidentId: shiftIncidentId,
          fileName: fileName,
          sizeBytes: bytes.length,
          mimeType: 'image/jpeg',
          uploadedAt: DateTime.now().toIso8601String(),
        ),
      ],
    );
    _shifts[shiftId] = updated;
    return updated;
  }

  @override
  Future<DownloadedShiftEvidence> downloadEvidence({
    required int shiftId,
    required int evidenceId,
  }) async {
    final evidence =
        _shifts[shiftId]!.evidences.firstWhere((item) => item.id == evidenceId);
    return DownloadedShiftEvidence(
      fileName: evidence.fileName,
      bytes: Uint8List.fromList(const [1, 2, 3, 4]),
      mimeType: evidence.mimeType,
    );
  }

  @override
  Future<ShiftSummary> relinkEvidence({
    required int shiftId,
    required int evidenceId,
    int? shiftIncidentId,
  }) async {
    final shift = _shifts[shiftId]!;
    final evidences = [
      for (final evidence in shift.evidences)
        if (evidence.id == evidenceId)
          ShiftEvidence(
            id: evidence.id,
            shiftIncidentId: shiftIncidentId,
            fileName: evidence.fileName,
            sizeBytes: evidence.sizeBytes,
            mimeType: evidence.mimeType,
            uploadedAt: evidence.uploadedAt,
            isPendingSync: evidence.isPendingSync,
          )
        else
          evidence,
    ];
    final updated = _copyShift(shift, evidences: evidences);
    _shifts[shiftId] = updated;
    return updated;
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
    final shift = _shifts[shiftId]!;
    final updated = _copyShift(
      shift,
      productions: [
        ...shift.productions,
        ShiftProduction(
          id: _nextProductionId++,
          metricType: metricType,
          quantity: quantity,
          unit: unit,
          notes: notes,
        ),
      ],
    );
    _shifts[shiftId] = updated;
    return updated;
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
    final shift = _shifts[shiftId]!;
    final updated = _copyShift(
      shift,
      blastingReport: ShiftBlastingReportSummary(
        id: _nextBlastId++,
        blastHoleCount: blastHoleCount,
        blastHoleType: blastHoleType,
        loadedHoleCount: loadedHoleCount,
        fired: fired,
        notes: notes,
        photoName: photoFileName,
        photoMimeType: photoBytes == null ? null : 'image/jpeg',
        photoSizeBytes: photoBytes?.length,
        createdAt: DateTime.now().toIso8601String(),
      ),
    );
    _shifts[shiftId] = updated;
    return updated;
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
    final shift = _shifts[shiftId]!;
    final updated = _copyShift(
      shift,
      haulageRecords: [
        ...shift.haulageRecords,
        HaulageRecordSummary(
          id: _nextHaulageId++,
          equipmentType: equipmentType,
          operatorName: operatorName,
          frontId: frontId,
          bucketCount: bucketCount,
          tripCount: tripCount,
          notes: notes,
          createdAt: DateTime.now().toIso8601String(),
          lines: [
            for (final line in lines)
              HaulageLineSummary(
                id: _nextLineId++,
                originType: line['originType'] as String? ?? 'front',
                originReference: line['originReference'] as String?,
                destinationType: line['destinationType'] as String? ?? 'yard',
                destinationReference: line['destinationReference'] as String?,
                tripCount: line['tripCount'] as int?,
                bucketCount: line['bucketCount'] as int?,
              ),
          ],
        ),
      ],
    );
    _shifts[shiftId] = updated;
    return updated;
  }

  @override
  Future<ShiftSummary> closeSegment({
    required int shiftId,
    required int segmentId,
    String? clientRevision,
  }) async {
    final shift = _shifts[shiftId]!;
    final segments = [
      for (final segment in shift.segments)
        if (segment.id == segmentId)
          ShiftSegmentSummary(
            id: segment.id,
            sequence: segment.sequence,
            frontId: segment.frontId,
            crewCode: segment.crewCode,
            notes: segment.notes,
            startedAt: segment.startedAt,
            endedAt: DateTime.now().toIso8601String(),
          )
        else
          segment,
    ];
    final updated = _copyShift(shift, segments: segments);
    _shifts[shiftId] = updated;
    return updated;
  }

  @override
  Future<ShiftSummary> close(
    int shiftId, {
    String? clientRevision,
  }) async {
    final shift = _shifts[shiftId]!;
    final updated = _copyShift(
      shift,
      status: 'closed',
      closedAt: DateTime.now().toIso8601String(),
      segments: [
        for (final segment in shift.segments)
          ShiftSegmentSummary(
            id: segment.id,
            sequence: segment.sequence,
            frontId: segment.frontId,
            crewCode: segment.crewCode,
            notes: segment.notes,
            startedAt: segment.startedAt,
            endedAt: segment.endedAt ?? DateTime.now().toIso8601String(),
          ),
      ],
    );
    _shifts[shiftId] = updated;
    return updated;
  }

  @override
  Future<ShiftSummary> reviewValidation({
    required int shiftId,
    required String decision,
    String? notes,
    String? clientRevision,
  }) async {
    final shift = _shifts[shiftId]!;
    final updated = _copyShift(
      shift,
      validation: ShiftValidation(
        id: _nextValidationId++,
        decision: decision,
        notes: notes,
        reviewedByName: 'Residente Demo',
        reviewedAt: DateTime.now().toIso8601String(),
      ),
    );
    _shifts[shiftId] = updated;
    return updated;
  }

  @override
  Future<ShiftSyncStatus> getSyncStatus() async => ShiftSyncStatus(
        pendingOperations: 0,
        isSyncing: false,
        lastSuccessfulSyncAt: DateTime.now().toIso8601String(),
      );

  @override
  Future<ShiftSyncStatus> syncPending() async => getSyncStatus();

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
  }) async {
    return DownloadedShiftEvidence(
      fileName: fileName,
      bytes: Uint8List.fromList(const [1, 2, 3, 4]),
      mimeType: mimeType,
    );
  }

  String _nextShiftCode() {
    final now = DateTime.now();
    final serial = _nextShiftId.toString().padLeft(4, '0');
    return 'TUR-${now.year}${now.month.toString().padLeft(2, '0')}${now.day.toString().padLeft(2, '0')}-$serial';
  }

  ShiftSummary _buildShift({
    required int id,
    required String shiftCode,
    required String frontId,
    required String crewName,
    required String supervisorName,
    required String status,
    String? notes,
    List<ShiftSegmentSummary> segments = const [],
    List<AdvanceMeasurementSummary> capturedMeasurements = const [],
  }) {
    final now = DateTime.now().toIso8601String();

    return ShiftSummary(
      id: id,
      shiftCode: shiftCode,
      frontId: frontId,
      crewName: crewName,
      supervisorName: supervisorName,
      status: status,
      createdAt: now,
      operationalDate: now,
      notes: notes,
      segments: segments,
      capturedMeasurements: capturedMeasurements,
    );
  }

  ShiftSummary _copyShift(
    ShiftSummary source, {
    String? status,
    String? closedAt,
    List<ShiftIncident>? incidents,
    List<ShiftEvidence>? evidences,
    List<ShiftProduction>? productions,
    List<ShiftSegmentSummary>? segments,
    List<AdvanceMeasurementSummary>? capturedMeasurements,
    ShiftBlastingReportSummary? blastingReport,
    List<HaulageRecordSummary>? haulageRecords,
    ShiftValidation? validation,
  }) {
    return ShiftSummary(
      id: source.id,
      shiftCode: source.shiftCode,
      frontId: source.frontId,
      crewName: source.crewName,
      supervisorName: source.supervisorName,
      status: status ?? source.status,
      createdAt: source.createdAt,
      operationalDate: source.operationalDate,
      revision: source.revision,
      notes: source.notes,
      closedAt: closedAt ?? source.closedAt,
      incidents: incidents ?? source.incidents,
      evidences: evidences ?? source.evidences,
      productions: productions ?? source.productions,
      segments: segments ?? source.segments,
      capturedMeasurements: capturedMeasurements ?? source.capturedMeasurements,
      haulageRecords: haulageRecords ?? source.haulageRecords,
      blastingReport: blastingReport ?? source.blastingReport,
      validation: validation ?? source.validation,
    );
  }
}

final class PreviewOperationsReportingRepository
    implements OperationsReportingRepository {
  const PreviewOperationsReportingRepository();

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
          shifts: 1,
          open: 0,
          closed: 1,
          closureRate: 100,
          productions: 1,
          incidents: 0,
          evidences: 1,
          evidenceGap: 0,
          approved: 1,
        ),
        fronts: [
          OperationsFrontReport(
            frontId: 'FRENTE-120',
            shifts: 1,
            closed: 1,
            open: 0,
            productions: 1,
            incidents: 0,
            evidences: 1,
            evidenceGap: 0,
            approved: 1,
          ),
        ],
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
        approved: 1,
      ),
      fronts: [
        OperationsFrontReport(
          frontId: 'FRENTE-120',
          shifts: 1,
          closed: 1,
          open: 0,
          productions: 1,
          incidents: 1,
          evidences: 1,
          evidenceGap: 0,
          approved: 1,
        ),
      ],
      trend: [
        OperationsTrendReport(
          date: '2026-06-30',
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

final class PreviewAdminCatalogRepository implements AdminCatalogRepository {
  PreviewAdminCatalogRepository(this.repository);

  final PreviewShiftRepository repository;

  @override
  Future<void> createCatalogOption({
    required AdminCatalogKind kind,
    required CatalogOption option,
  }) async {
    repository._catalogs =
        _updatedCatalogs(kind, (items) => [...items, option]);
  }

  @override
  Future<void> updateCatalogOption({
    required AdminCatalogKind kind,
    required String currentCode,
    required CatalogOption option,
  }) async {
    repository._catalogs = _updatedCatalogs(
      kind,
      (items) => [
        for (final item in items)
          if (item.code == currentCode) option else item,
      ],
    );
  }

  @override
  Future<void> deleteCatalogOption({
    required AdminCatalogKind kind,
    required String code,
  }) async {
    repository._catalogs = _updatedCatalogs(
      kind,
      (items) => items.where((item) => item.code != code).toList(),
    );
  }

  ShiftCatalogs _updatedCatalogs(
    AdminCatalogKind kind,
    List<CatalogOption> Function(List<CatalogOption>) transform,
  ) {
    switch (kind) {
      case AdminCatalogKind.front:
        return ShiftCatalogs(
          fronts: transform(repository._catalogs.fronts),
          crews: repository._catalogs.crews,
          incidentCategories: repository._catalogs.incidentCategories,
        );
      case AdminCatalogKind.crew:
        return ShiftCatalogs(
          fronts: repository._catalogs.fronts,
          crews: transform(repository._catalogs.crews),
          incidentCategories: repository._catalogs.incidentCategories,
        );
      case AdminCatalogKind.incidentCategory:
        return ShiftCatalogs(
          fronts: repository._catalogs.fronts,
          crews: repository._catalogs.crews,
          incidentCategories:
              transform(repository._catalogs.incidentCategories),
        );
    }
  }
}
