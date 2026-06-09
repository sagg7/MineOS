import 'dart:convert';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/catalog_option.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_catalogs.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_evidence.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_incident.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_production.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_validation.dart';

class ShiftLocalStore {
  const ShiftLocalStore();

  static const FlutterSecureStorage _storage = FlutterSecureStorage();
  static const String _catalogsKey = 'shift_catalogs_cache';
  static const String _shiftListKey = 'shift_list_cache';
  static const String _shiftPrefix = 'shift_cache_';

  Future<ShiftCatalogs?> readCatalogs() async {
    final raw = await _storage.read(key: _catalogsKey);
    if (raw == null) {
      return null;
    }

    final json = jsonDecode(raw) as Map<String, dynamic>;

    return ShiftCatalogs(
      fronts: _catalogsFromJson(json['fronts'] as List<dynamic>? ?? const []),
      crews: _catalogsFromJson(json['crews'] as List<dynamic>? ?? const []),
      incidentCategories: _catalogsFromJson(
          json['incidentCategories'] as List<dynamic>? ?? const []),
    );
  }

  Future<void> writeCatalogs(ShiftCatalogs catalogs) {
    return _storage.write(
      key: _catalogsKey,
      value: jsonEncode({
        'fronts': catalogs.fronts.map(_catalogToJson).toList(),
        'crews': catalogs.crews.map(_catalogToJson).toList(),
        'incidentCategories':
            catalogs.incidentCategories.map(_catalogToJson).toList(),
      }),
    );
  }

  Future<List<ShiftSummary>> readShiftList() async {
    final raw = await _storage.read(key: _shiftListKey);
    if (raw == null) {
      return const [];
    }

    final json = jsonDecode(raw) as List<dynamic>;
    return json
        .map((item) => _shiftFromJson(item as Map<String, dynamic>))
        .toList();
  }

  Future<void> writeShiftList(List<ShiftSummary> shifts) async {
    await _storage.write(
      key: _shiftListKey,
      value: jsonEncode(shifts.map(_shiftToJson).toList()),
    );

    for (final shift in shifts) {
      await writeShift(shift);
    }
  }

  Future<ShiftSummary?> readShift(int shiftId) async {
    final raw = await _storage.read(key: '$_shiftPrefix$shiftId');
    if (raw == null) {
      return null;
    }

    return _shiftFromJson(jsonDecode(raw) as Map<String, dynamic>);
  }

  Future<void> writeShift(ShiftSummary shift) async {
    await _storage.write(
      key: '$_shiftPrefix${shift.id}',
      value: jsonEncode(_shiftToJson(shift)),
    );

    final list = await readShiftList();
    final next = [
      shift,
      ...list.where((item) => item.id != shift.id),
    ];
    await _storage.write(
      key: _shiftListKey,
      value: jsonEncode(next.map(_shiftToJson).toList()),
    );
  }

  List<CatalogOption> _catalogsFromJson(List<dynamic> items) {
    return items
        .map(
          (item) => CatalogOption(
            code: (item as Map<String, dynamic>)['code'] as String,
            label: item['label'] as String,
            isSensitiveDefault: item['isSensitiveDefault'] as bool? ?? false,
          ),
        )
        .toList();
  }

  Map<String, dynamic> _catalogToJson(CatalogOption item) => {
        'code': item.code,
        'label': item.label,
        'isSensitiveDefault': item.isSensitiveDefault,
      };

  Map<String, dynamic> _shiftToJson(ShiftSummary shift) => {
        'id': shift.id,
        'shiftCode': shift.shiftCode,
        'frontId': shift.frontId,
        'crewName': shift.crewName,
        'supervisorName': shift.supervisorName,
        'status': shift.status,
        'createdAt': shift.createdAt,
        'operationalDate': shift.operationalDate,
        'revision': shift.revision,
        'notes': shift.notes,
        'closedAt': shift.closedAt,
        'incidents': shift.incidents
            .map((item) => {
                  'id': item.id,
                  'category': item.category,
                  'description': item.description,
                  'isSensitive': item.isSensitive,
                })
            .toList(),
        'evidences': shift.evidences
            .map((item) => {
                  'id': item.id,
                  'shiftIncidentId': item.shiftIncidentId,
                  'fileName': item.fileName,
                  'mimeType': item.mimeType,
                  'sizeBytes': item.sizeBytes,
                  'uploadedAt': item.uploadedAt,
                  'isPendingSync': item.isPendingSync,
                })
            .toList(),
        'productions': shift.productions
            .map((item) => {
                  'id': item.id,
                  'metricType': item.metricType,
                  'quantity': item.quantity,
                  'unit': item.unit,
                  'notes': item.notes,
                })
            .toList(),
        'validation': shift.validation == null
            ? null
            : {
                'id': shift.validation!.id,
                'decision': shift.validation!.decision,
                'notes': shift.validation!.notes,
                'reviewedBy': shift.validation!.reviewedBy,
                'reviewedByName': shift.validation!.reviewedByName,
                'reviewedAt': shift.validation!.reviewedAt,
              },
      };

  ShiftSummary _shiftFromJson(Map<String, dynamic> json) => ShiftSummary(
        id: json['id'] as int,
        shiftCode: json['shiftCode'] as String,
        frontId: json['frontId'] as String,
        crewName: json['crewName'] as String,
        supervisorName: json['supervisorName'] as String,
        status: json['status'] as String,
        createdAt: json['createdAt'] as String?,
        operationalDate: json['operationalDate'] as String?,
        revision: json['revision'] as String?,
        notes: json['notes'] as String?,
        closedAt: json['closedAt'] as String?,
        incidents: (json['incidents'] as List<dynamic>? ?? const [])
            .map(
              (item) => ShiftIncident(
                id: (item as Map<String, dynamic>)['id'] as int,
                category: item['category'] as String,
                description: item['description'] as String,
                isSensitive: item['isSensitive'] as bool,
              ),
            )
            .toList(),
        evidences: (json['evidences'] as List<dynamic>? ?? const [])
            .map(
              (item) => ShiftEvidence(
                id: (item as Map<String, dynamic>)['id'] as int,
                shiftIncidentId: item['shiftIncidentId'] as int?,
                fileName: item['fileName'] as String,
                mimeType: item['mimeType'] as String?,
                sizeBytes: item['sizeBytes'] as int,
                uploadedAt: item['uploadedAt'] as String?,
                isPendingSync: item['isPendingSync'] as bool? ?? false,
              ),
            )
            .toList(),
        productions: (json['productions'] as List<dynamic>? ?? const [])
            .map(
              (item) => ShiftProduction(
                id: (item as Map<String, dynamic>)['id'] as int,
                metricType: item['metricType'] as String,
                quantity: (item['quantity'] as num).toDouble(),
                unit: item['unit'] as String,
                notes: item['notes'] as String?,
              ),
            )
            .toList(),
        validation: switch (json['validation']) {
          final Map<String, dynamic> item => ShiftValidation(
              id: item['id'] as int,
              decision: item['decision'] as String,
              notes: item['notes'] as String?,
              reviewedBy: item['reviewedBy'] as int?,
              reviewedByName: item['reviewedByName'] as String?,
              reviewedAt: item['reviewedAt'] as String?,
            ),
          _ => null,
        },
      );
}
