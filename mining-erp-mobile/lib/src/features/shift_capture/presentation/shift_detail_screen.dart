import 'dart:convert';
import 'dart:io';
import 'dart:typed_data';

import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:path_provider/path_provider.dart';
import 'package:mining_erp_mobile_blueprint/src/core/localization/app_strings.dart';
import 'package:mining_erp_mobile_blueprint/src/core/theme/app_theme.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/application/shift_detail_controller.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/shift_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/advance_measurement_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/catalog_option.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/offline_evidence_issue.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_evidence.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_incident.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_production.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_segment_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_sync_conflict.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_validation.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/haulage_record_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_blasting_report_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/presentation/shift_sync_conflict_copy.dart';
import 'package:mining_erp_mobile_blueprint/src/shared/widgets/language_toggle_button.dart';
import 'package:mining_erp_mobile_blueprint/src/shared/widgets/operational_panels.dart';

class ShiftDetailScreen extends StatefulWidget {
  const ShiftDetailScreen({
    required this.repository,
    required this.shiftId,
    required this.canReviewValidation,
    this.initialConflict,
    super.key,
  });

  final ShiftRepository repository;
  final int shiftId;
  final bool canReviewValidation;
  final ShiftSyncConflictEntry? initialConflict;

  @override
  State<ShiftDetailScreen> createState() => _ShiftDetailScreenState();
}

class _ShiftDetailScreenState extends State<ShiftDetailScreen> {
  static const int _cancelledIncidentSelection = -1;
  static const List<_ProductionOption> _metricOptions = [
    _ProductionOption('volume', 'Volumen'),
    _ProductionOption('advance', 'Avance'),
    _ProductionOption('equipment_hours', 'Horas de equipo'),
  ];
  static const List<_ProductionOption> _unitOptions = [
    _ProductionOption('m3', 'm3'),
    _ProductionOption('meters', 'Metros'),
    _ProductionOption('hours', 'Horas'),
  ];

  late final ShiftDetailController _controller;
  bool _handledInitialConflict = false;

  @override
  void initState() {
    super.initState();
    _controller = ShiftDetailController(
      repository: widget.repository,
      shiftId: widget.shiftId,
    )..load();
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _controller,
      builder: (context, child) {
        final compact = MediaQuery.sizeOf(context).width < 720;
        final shift = _controller.shift;
        if (shift != null &&
            widget.initialConflict != null &&
            !_handledInitialConflict) {
          _handledInitialConflict = true;
          WidgetsBinding.instance.addPostFrameCallback((_) {
            if (!mounted) {
              return;
            }
            _openConflictAction(widget.initialConflict!);
          });
        }

        return Scaffold(
          appBar: AppBar(
            title: Text(shift == null
                ? context.strings.t('shift.detail')
                : 'Turno ${shift.shiftCode}'),
            actions: const [
              LanguageToggleButton(),
            ],
          ),
          floatingActionButton: null,
          body: ListView(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 120),
            children: [
              if (_controller.isLoading && shift == null)
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 64),
                  child: Center(child: CircularProgressIndicator()),
                )
              else if (_controller.errorMessage case final message?)
                _ShiftError(message: message)
              else if (shift case final value?)
                ..._buildShiftContent(context, value, compact: compact),
            ],
          ),
        );
      },
    );
  }

  List<Widget> _buildShiftContent(
    BuildContext context,
    ShiftSummary shift, {
    required bool compact,
  }) {
    final isClosed = shift.status == 'closed';
    ShiftSegmentSummary? openSegment;
    for (final segment in shift.segments) {
      if (segment.endedAt == null) {
        openSegment = segment;
        break;
      }
    }
    final conflicts = _controller.syncStatus.recentConflicts
        .where((item) => item.shiftId == shift.id)
        .toList();
    final offlineEvidenceIssues = _controller.offlineEvidenceIssues;

    return [
      _ShiftHero(
        shift: shift,
        isClosed: isClosed,
        compact: compact,
      ),
      const SizedBox(height: 18),
      _ShiftWorkflowPanel(
        compact: compact,
        step: _recommendedWorkflowStep(
          shift,
          hasConflicts: conflicts.isNotEmpty,
        ),
        onPrimaryAction: () => _handleWorkflowStep(
          _recommendedWorkflowStep(
            shift,
            hasConflicts: conflicts.isNotEmpty,
          ),
          segment: openSegment,
        ),
      ),
      if (!compact) ...[
        const SizedBox(height: 18),
        _ShiftMetricBand(shift: shift, compact: compact),
      ],
      if (!compact) ...[
        const SizedBox(height: 18),
        _SectionPanel(
          title: context.strings.t('shift.active_fronts_title'),
          subtitle: context.strings.t('shift.active_fronts_copy'),
          compact: compact,
          child: shift.segments.isEmpty
              ? _SectionEmpty(
                  message: context.strings.t('shift.active_fronts_empty'),
                )
              : Column(
                  children: shift.segments
                      .map(
                        (segment) => Padding(
                          padding: const EdgeInsets.only(bottom: 12),
                          child: _SegmentStrip(segment: segment),
                        ),
                      )
                      .toList(),
                ),
        ),
      ],
      const SizedBox(height: 18),
      _SectionPanel(
        title: context.strings.t('shift.capture_by_front'),
        subtitle: context.strings.t('shift.capture_by_front_copy'),
        compact: compact,
        child: shift.segments.isEmpty
            ? _SectionEmpty(
                message: context.strings.t('shift.capture_by_front_empty'),
              )
            : Column(
                children: shift.segments
                    .map(
                      (segment) => Padding(
                        padding: const EdgeInsets.only(bottom: 12),
                        child: _SegmentActionCard(
                          segment: segment,
                          isBusy: _controller.isLoading,
                          onBlasting: () => _captureBlasting(segment),
                          onScooptram: () => _captureScooptram(segment),
                          onLowProfile: () => _captureLowProfile(segment),
                          onIncident: () => _captureIncident(segment),
                          onEvidence: () => _captureEvidence(segment),
                          onSummary: () => _showSegmentSummary(segment, shift),
                          onCloseSegment:
                              segment.id == null || segment.endedAt != null
                                  ? null
                                  : () => _closeSegment(segment),
                        ),
                      ),
                    )
                    .toList(),
              ),
      ),
      const SizedBox(height: 18),
      _SectionPanel(
        title: 'Relevo previo',
        subtitle: context.strings.t('shift.previous_measurements_copy'),
        compact: compact,
        child: shift.capturedMeasurements.isEmpty
            ? _SectionEmpty(
                message: context.strings.t('shift.previous_measurements_empty'),
              )
            : Column(
                children: shift.capturedMeasurements
                    .map(
                      (measurement) => Padding(
                        padding: const EdgeInsets.only(bottom: 12),
                        child:
                            _AdvanceMeasurementStrip(measurement: measurement),
                      ),
                    )
                    .toList(),
              ),
      ),
      const SizedBox(height: 18),
      if (shift.notes case final notes?) ...[
        _SectionPanel(
          title: context.strings.t('shift.log_title'),
          subtitle: 'Observaciones dejadas por supervision o captura.',
          compact: compact,
          child: Text(
            notes,
            style: Theme.of(context).textTheme.bodyLarge,
          ),
        ),
        const SizedBox(height: 18),
      ],
      OperationalSurface(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              isClosed ? 'Turno resguardado' : 'Turno aun operativo',
              style: Theme.of(context).textTheme.titleMedium,
            ),
            const SizedBox(height: 6),
            Text(
              isClosed
                  ? context.strings.t('shift.close_recorded')
                  : context.strings.t('shift.close_ready'),
              style: Theme.of(context).textTheme.bodyMedium,
            ),
            const SizedBox(height: 14),
            FilledButton(
              onPressed: _controller.isLoading || isClosed ? null : _closeShift,
              child: Text(isClosed
                  ? context.strings.t('shift.closed')
                  : context.strings.t('shift.workflow_close')),
            ),
          ],
        ),
      ),
      const SizedBox(height: 18),
      _SectionPanel(
        title: context.strings.t('shift.validation_title'),
        subtitle: context.strings.t('shift.validation_copy'),
        compact: compact,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _SyncStatusStrip(
              pendingOperations: _controller.syncStatus.pendingOperations,
              lastSyncAt: _controller.syncStatus.lastSuccessfulSyncAt,
              isSyncing: _controller.isLoading,
              onSync: _controller.isLoading ? null : _controller.syncPending,
            ),
            if (conflicts.isNotEmpty) ...[
              const SizedBox(height: 12),
              _SyncConflictPanel(
                conflicts: conflicts,
                onSelectConflict: _openConflictAction,
              ),
            ],
            const SizedBox(height: 12),
            _ValidationStrip(
              validation: shift.validation,
              readinessLabel: _validationReadinessLabel(shift),
              readinessTone: _validationReadinessTone(context, shift),
            ),
            if (widget.canReviewValidation) ...[
              const SizedBox(height: 12),
              Align(
                alignment: Alignment.centerLeft,
                child: FilledButton.icon(
                  onPressed:
                      _controller.isLoading ? null : _showValidationDialog,
                  icon: const Icon(Icons.rule),
                  label: Text(context.strings.t('shift.review_validation')),
                ),
              ),
            ],
          ],
        ),
      ),
      const SizedBox(height: 18),
      _SectionPanel(
        title: context.strings.t('shift.production'),
        subtitle: context.strings.t('shift.production_copy'),
        compact: compact,
        child: shift.productions.isEmpty
            ? _SectionEmpty(
                message: context.strings.t('shift.production_empty'),
              )
            : Column(
                children: shift.productions
                    .map(
                      (production) => Padding(
                        padding: const EdgeInsets.only(bottom: 12),
                        child: _buildProductionCard(production),
                      ),
                    )
                    .toList(),
              ),
      ),
      const SizedBox(height: 18),
      _SectionPanel(
        title: context.strings.t('shift.blasting'),
        subtitle: context.strings.t('shift.blasting_copy'),
        compact: compact,
        child: shift.blastingReport == null
            ? _SectionEmpty(
                message: context.strings.t('shift.blasting_empty'),
              )
            : _BlastingSummaryCard(report: shift.blastingReport!),
      ),
      const SizedBox(height: 18),
      _SectionPanel(
        title: context.strings.t('shift.haulage'),
        subtitle: context.strings.t('shift.haulage_copy'),
        compact: compact,
        child: shift.haulageRecords.isEmpty
            ? _SectionEmpty(
                message: context.strings.t('shift.haulage_empty'),
              )
            : Column(
                children: shift.haulageRecords
                    .map(
                      (record) => Padding(
                        padding: const EdgeInsets.only(bottom: 12),
                        child: _HaulageSummaryCard(record: record),
                      ),
                    )
                    .toList(),
              ),
      ),
      const SizedBox(height: 18),
      _SectionPanel(
        title: context.strings.t('dashboard.incidents'),
        subtitle: context.strings.t('shift.incidents_copy'),
        compact: compact,
        child: shift.incidents.isEmpty
            ? _SectionEmpty(
                message: context.strings.t('shift.incidents_empty'),
              )
            : Column(
                children: shift.incidents
                    .map(
                      (incident) => Padding(
                        padding: const EdgeInsets.only(bottom: 12),
                        child: _IncidentStrip(
                          title: _categoryLabel(incident.category),
                          description: incident.description,
                          isSensitive: incident.isSensitive,
                        ),
                      ),
                    )
                    .toList(),
              ),
      ),
      const SizedBox(height: 18),
      _SectionPanel(
        title: context.strings.t('dashboard.evidence'),
        subtitle:
            'Cobertura por incidencia, adjuntos generales y pendientes offline.',
        compact: compact,
        child: _EvidenceCoveragePanel(
          incidents: shift.incidents,
          evidences: shift.evidences,
          offlineIssues: offlineEvidenceIssues,
          offlineRetentionDays: _controller.offlineEvidenceRetentionDays,
          categoryLabel: _categoryLabel,
          onAttach: (incidentId) => _pickEvidenceFile(
            preferredIncidentId: incidentId,
          ),
          onPreview: _handleEvidencePreview,
          onPreviewOffline: _handleOfflineEvidencePreview,
          onDiscardOffline: _handleOfflineEvidenceDiscard,
          onRelink: _showEvidenceRelinkDialog,
        ),
      ),
    ];
  }

  Widget _buildProductionCard(ShiftProduction production) {
    return _ProductionStrip(
      title:
          '${_productionLabel(production.metricType)} · ${production.quantity.toStringAsFixed(2)} ${_unitLabel(production.unit)}',
      notes: production.notes,
    );
  }

  List<DropdownMenuItem<String>> _categoryItems(
      List<CatalogOption> categories) {
    return categories
        .map(
          (category) => DropdownMenuItem<String>(
            value: category.code,
            child: Text('${category.label} (${category.code})'),
          ),
        )
        .toList();
  }

  List<DropdownMenuItem<String>> _productionItems(
    List<_ProductionOption> items,
  ) {
    return items
        .map(
          (option) => DropdownMenuItem<String>(
            value: option.code,
            child: Text(option.label),
          ),
        )
        .toList();
  }

  String _categoryLabel(String code) {
    final match = _controller.catalogs.incidentCategories
        .where((item) => item.code == code);

    if (match.isEmpty) {
      return code;
    }

    return '${match.first.label} (${match.first.code})';
  }

  String _productionLabel(String code) {
    return _metricOptions
        .firstWhere(
          (option) => option.code == code,
          orElse: () => _ProductionOption(code, code),
        )
        .label;
  }

  String _unitLabel(String code) {
    return _unitOptions
        .firstWhere(
          (option) => option.code == code,
          orElse: () => _ProductionOption(code, code),
        )
        .label;
  }

  String _validationReadinessLabel(ShiftSummary shift) {
    if (shift.productions.isEmpty) {
      return context.strings.t('shift.no_production');
    }

    if (shift.evidences.length < shift.incidents.length) {
      return 'Falta evidencia';
    }

    if (shift.status == 'closed') {
      return 'Listo para conciliar';
    }

    return 'En proceso';
  }

  Color _validationReadinessTone(BuildContext context, ShiftSummary shift) {
    final ops = context.operationalTheme;

    if (shift.productions.isEmpty ||
        shift.evidences.length < shift.incidents.length) {
      return ops.warning;
    }

    return ops.accent;
  }

  _WorkflowStep _recommendedWorkflowStep(
    ShiftSummary shift, {
    required bool hasConflicts,
  }) {
    final openSegment =
        shift.segments.any((segment) => segment.endedAt == null);

    if (!openSegment) {
      if (shift.status != 'closed') {
        return _WorkflowStep.close;
      }

      if (hasConflicts || widget.canReviewValidation) {
        return _WorkflowStep.validate;
      }

      return _WorkflowStep.done;
    }

    if (shift.blastingReport == null) {
      return _WorkflowStep.blasting;
    }

    if (shift.haulageRecords.isEmpty) {
      return _WorkflowStep.haulage;
    }

    if (shift.incidents.isEmpty) {
      return _WorkflowStep.incident;
    }

    if (shift.evidences.length < shift.incidents.length ||
        shift.evidences.isEmpty) {
      return _WorkflowStep.evidence;
    }

    return _WorkflowStep.close;
  }

  Future<void> _handleWorkflowStep(
    _WorkflowStep step, {
    ShiftSegmentSummary? segment,
  }) async {
    switch (step) {
      case _WorkflowStep.blasting:
        if (segment != null) {
          await _captureBlasting(segment);
        }
        return;
      case _WorkflowStep.haulage:
        if (segment != null) {
          await _captureScooptram(segment);
        }
        return;
      case _WorkflowStep.incident:
        if (segment != null) {
          await _captureIncident(segment);
        }
        return;
      case _WorkflowStep.evidence:
        if (segment != null) {
          await _captureEvidence(segment);
        }
        return;
      case _WorkflowStep.close:
        await _closeShift();
        return;
      case _WorkflowStep.validate:
        await _showValidationDialog();
        return;
      case _WorkflowStep.done:
        return;
    }
  }

  Future<void> _showValidationDialog() async {
    await _showValidationDialogPrefilled();
  }

  Future<void> _showValidationDialogPrefilled({
    String? initialDecision,
    String? initialNotes,
  }) async {
    final notesController = TextEditingController(
        text: initialNotes ?? _controller.shift?.validation?.notes ?? '');
    var selectedDecision =
        initialDecision ?? _controller.shift?.validation?.decision ?? 'pending';

    final saved = await showDialog<bool>(
      context: context,
      builder: (context) => StatefulBuilder(
        builder: (context, setDialogState) => AlertDialog(
          backgroundColor: context.operationalTheme.surface,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(8),
            side: BorderSide(color: context.operationalTheme.border),
          ),
          title: Text(context.strings.t('shift.review_validation')),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                DropdownButtonFormField<String>(
                  initialValue: selectedDecision,
                  decoration: InputDecoration(
                      labelText: context.strings.t('common.decision')),
                  items: [
                    DropdownMenuItem(
                        value: 'pending',
                        child: Text(context.strings.t('shift.pending'))),
                    DropdownMenuItem(
                        value: 'approved',
                        child: Text(context.strings.t('shift.approved'))),
                    DropdownMenuItem(
                        value: 'rework',
                        child: Text(context.strings.t('shift.rework'))),
                  ],
                  onChanged: (value) {
                    if (value == null) {
                      return;
                    }

                    setDialogState(() => selectedDecision = value);
                  },
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: notesController,
                  maxLines: 4,
                  decoration: InputDecoration(
                      labelText: context.strings.t('common.notes')),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(context).pop(false),
              child: Text(context.strings.t('common.cancel')),
            ),
            FilledButton(
              onPressed: () async {
                final navigator = Navigator.of(context);
                final ok = await _controller.reviewValidation(
                  decision: selectedDecision,
                  notes: notesController.text.trim().isEmpty
                      ? null
                      : notesController.text.trim(),
                );

                if (!mounted) {
                  return;
                }

                navigator.pop(ok);
              },
              child: Text(context.strings.t('common.save')),
            ),
          ],
        ),
      ),
    );

    notesController.dispose();

    if (saved == true && mounted) {
      _showMessage(context.strings.t('shift.validation_updated'));
    }
  }

  Future<void> _showProductionDialog() async {
    await _showProductionDialogPrefilled();
  }

  Future<void> _showProductionDialogPrefilled({
    String? initialMetric,
    double? initialQuantity,
    String? initialUnit,
    String? initialNotes,
  }) async {
    final quantityController = TextEditingController();
    if (initialQuantity != null) {
      quantityController.text = initialQuantity.toString();
    }
    final notesController = TextEditingController(text: initialNotes ?? '');
    var selectedMetric = initialMetric ?? _metricOptions.first.code;
    var selectedUnit = initialUnit ?? _unitOptions.first.code;

    final created = await showDialog<bool>(
      context: context,
      builder: (context) => StatefulBuilder(
        builder: (context, setDialogState) => AlertDialog(
          backgroundColor: context.operationalTheme.surface,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(8),
            side: BorderSide(color: context.operationalTheme.border),
          ),
          title: Text(context.strings.t('shift.register_production')),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                DropdownButtonFormField<String>(
                  initialValue: selectedMetric,
                  decoration: InputDecoration(
                      labelText: context.strings.t('shift.production_type')),
                  items: _productionItems(_metricOptions),
                  onChanged: (value) {
                    if (value == null) {
                      return;
                    }

                    setDialogState(() => selectedMetric = value);
                  },
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: quantityController,
                  keyboardType: const TextInputType.numberWithOptions(
                    decimal: true,
                  ),
                  decoration: InputDecoration(
                      labelText: context.strings.t('common.quantity')),
                ),
                const SizedBox(height: 12),
                DropdownButtonFormField<String>(
                  initialValue: selectedUnit,
                  decoration: InputDecoration(
                      labelText: context.strings.t('common.unit')),
                  items: _productionItems(_unitOptions),
                  onChanged: (value) {
                    if (value == null) {
                      return;
                    }

                    setDialogState(() => selectedUnit = value);
                  },
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: notesController,
                  maxLines: 3,
                  decoration: InputDecoration(
                      labelText: context.strings.t('common.notes')),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(context).pop(false),
              child: Text(context.strings.t('common.cancel')),
            ),
            FilledButton(
              onPressed: () async {
                final navigator = Navigator.of(context);
                final quantity =
                    double.tryParse(quantityController.text.trim());

                if (quantity == null || quantity <= 0) {
                  return;
                }

                final ok = await _controller.addProduction(
                  metricType: selectedMetric,
                  quantity: quantity,
                  unit: selectedUnit,
                  notes: notesController.text.trim().isEmpty
                      ? null
                      : notesController.text.trim(),
                );

                if (!mounted) {
                  return;
                }

                navigator.pop(ok);
              },
              child: Text(context.strings.t('common.save')),
            ),
          ],
        ),
      ),
    );

    quantityController.dispose();
    notesController.dispose();

    if (created == true && mounted) {
      _showMessage(context.strings.t('shift.production_saved'));
    }
  }

  Future<void> _showIncidentDialog() async {
    await _showIncidentDialogPrefilled();
  }

  Future<void> _showIncidentDialogPrefilled({
    String? initialCategory,
    String? initialDescription,
    bool? initialIsSensitive,
  }) async {
    final descriptionController = TextEditingController();
    if (initialDescription != null) {
      descriptionController.text = initialDescription;
    }
    final categories = _controller.catalogs.incidentCategories;
    CatalogOption? selectedCategory = initialCategory == null
        ? (categories.isEmpty ? null : categories.first)
        : categories.where((item) => item.code == initialCategory).firstOrNull;
    selectedCategory ??= categories.isEmpty ? null : categories.first;
    var isSensitive =
        initialIsSensitive ?? selectedCategory?.isSensitiveDefault ?? false;

    final created = await showDialog<bool>(
      context: context,
      builder: (context) {
        return StatefulBuilder(
          builder: (context, setDialogState) {
            return AlertDialog(
              backgroundColor: context.operationalTheme.surface,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(8),
                side: BorderSide(color: context.operationalTheme.border),
              ),
              title: Text(context.strings.t('shift.new_incident')),
              content: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  DropdownButtonFormField<String>(
                    initialValue: selectedCategory?.code,
                    decoration: InputDecoration(
                        labelText: context.strings.t('common.category')),
                    items: _categoryItems(categories),
                    onChanged: (value) {
                      final next =
                          categories.firstWhere((item) => item.code == value);
                      setDialogState(() {
                        selectedCategory = next;
                        isSensitive = next.isSensitiveDefault;
                      });
                    },
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    controller: descriptionController,
                    maxLines: 4,
                    decoration: InputDecoration(
                        labelText: context.strings.t('common.description')),
                  ),
                  const SizedBox(height: 12),
                  SwitchListTile(
                    value: isSensitive,
                    onChanged: (value) =>
                        setDialogState(() => isSensitive = value),
                    title: Text(context.strings.t('common.sensitive')),
                  ),
                ],
              ),
              actions: [
                TextButton(
                  onPressed: () => Navigator.of(context).pop(false),
                  child: Text(context.strings.t('common.cancel')),
                ),
                FilledButton(
                  onPressed: () async {
                    final navigator = Navigator.of(context);

                    if (selectedCategory == null ||
                        descriptionController.text.trim().isEmpty) {
                      return;
                    }

                    final ok = await _controller.addIncident(
                      category: selectedCategory!.code,
                      description: descriptionController.text.trim(),
                      isSensitive: isSensitive,
                    );

                    if (!mounted) {
                      return;
                    }

                    navigator.pop(ok);
                  },
                  child: Text(context.strings.t('common.save')),
                ),
              ],
            );
          },
        );
      },
    );

    descriptionController.dispose();

    if (created == true && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(context.strings.t('shift.incident_saved'))),
      );
    }
  }

  Future<void> _pickEvidenceFile({
    int? preferredIncidentId,
  }) async {
    final result = await FilePicker.platform.pickFiles(
      withData: true,
      allowMultiple: false,
    );

    if (result == null || result.files.isEmpty) {
      return;
    }

    final file = result.files.single;
    final bytes = file.bytes;

    if (bytes == null) {
      _showMessage('No fue posible leer el archivo seleccionado.');

      return;
    }

    final incidentId = await _showEvidenceIncidentDialog(
      initialIncidentId: preferredIncidentId,
    );

    if (incidentId == _cancelledIncidentSelection) {
      return;
    }

    final uploaded = await _controller.uploadEvidence(
      bytes: bytes,
      fileName: file.name,
      shiftIncidentId: incidentId,
    );

    if (!mounted) {
      return;
    }

    if (uploaded) {
      _showMessage(context.strings.t('shift.evidence_uploaded'));
    }
  }

  Future<int?> _showEvidenceIncidentDialog({
    int? initialIncidentId,
    String title = 'Relacionar evidencia',
    String confirmLabel = 'Continuar',
  }) async {
    final shift = _controller.shift;

    if (shift == null || shift.incidents.isEmpty) {
      return null;
    }

    String selected = initialIncidentId == null ? 'none' : '$initialIncidentId';

    final value = await showDialog<String>(
      context: context,
      builder: (context) => StatefulBuilder(
        builder: (context, setDialogState) => AlertDialog(
          backgroundColor: context.operationalTheme.surface,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(8),
            side: BorderSide(color: context.operationalTheme.border),
          ),
          title: Text(title),
          content: DropdownButtonFormField<String>(
            initialValue: selected,
            decoration:
                InputDecoration(labelText: context.strings.t('shift.incident')),
            items: [
              DropdownMenuItem<String>(
                value: 'none',
                child: Text(context.strings.t('shift.no_incident')),
              ),
              ...shift.incidents.map(
                (incident) => DropdownMenuItem<String>(
                  value: '${incident.id}',
                  child: Text(
                      '#${incident.id} · ${_categoryLabel(incident.category)}'),
                ),
              ),
            ],
            onChanged: (next) {
              if (next == null) {
                return;
              }

              setDialogState(() {
                selected = next;
              });
            },
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(context).pop('__cancelled__'),
              child: Text(context.strings.t('common.cancel')),
            ),
            FilledButton(
              onPressed: () => Navigator.of(context).pop(selected),
              child: Text(confirmLabel),
            ),
          ],
        ),
      ),
    );

    if (value == null || value == '__cancelled__') {
      return _cancelledIncidentSelection;
    }

    if (value == 'none') {
      return null;
    }

    return int.tryParse(value);
  }

  Future<void> _closeShift() async {
    final closed = await _controller.closeShift();

    if (!mounted) {
      return;
    }

    if (closed) {
      _showMessage('Turno cerrado.');
    }
  }

  Future<void> _captureBlasting(ShiftSegmentSummary segment) {
    return _showBlastingDialog(segment);
  }

  Future<void> _captureScooptram(ShiftSegmentSummary segment) {
    return _showHaulageDialog(
      segment,
      equipmentType: 'scooptram',
    );
  }

  Future<void> _captureLowProfile(ShiftSegmentSummary segment) {
    return _showHaulageDialog(
      segment,
      equipmentType: 'low_profile',
    );
  }

  Future<void> _captureIncident(ShiftSegmentSummary segment) {
    return _showIncidentDialogPrefilled(
      initialDescription: '${_segmentLabel(segment)} | ',
    );
  }

  Future<void> _captureEvidence(ShiftSegmentSummary segment) async {
    await _pickEvidenceFile();

    if (!mounted) {
      return;
    }

    _showMessage(
      'Evidencia adjuntada para ${_segmentLabel(segment)}. Si necesitas, luego puedes relinkearla a una incidencia.',
    );
  }

  Future<void> _closeSegment(ShiftSegmentSummary segment) async {
    final closed = await _controller.closeSegment(
      segmentId: segment.id!,
    );

    if (!mounted) {
      return;
    }

    if (closed) {
      _showMessage('${_segmentLabel(segment)} cerrado.');
    }
  }

  Future<void> _showSegmentSummary(
    ShiftSegmentSummary segment,
    ShiftSummary shift,
  ) async {
    await showDialog<void>(
      context: context,
      builder: (context) => AlertDialog(
        backgroundColor: context.operationalTheme.surface,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(8),
          side: BorderSide(color: context.operationalTheme.border),
        ),
        title: Text(_segmentLabel(segment)),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              context.strings
                  .t('shift.sequence')
                  .replaceAll('{number}', segment.sequence.toString()),
              style: Theme.of(context).textTheme.titleSmall,
            ),
            const SizedBox(height: 8),
            Text(
              segment.notes?.isNotEmpty == true
                  ? segment.notes!
                  : context.strings.t('shift.no_front_notes'),
            ),
            const SizedBox(height: 16),
            Text(
              context.strings.t('shift.accumulated_capture'),
              style: Theme.of(context).textTheme.titleSmall,
            ),
            const SizedBox(height: 8),
            Text(
                '${context.strings.t('shift.production')}: ${shift.productions.length}'),
            Text(
                '${context.strings.t('dashboard.incidents')}: ${shift.incidents.length}'),
            Text(
                '${context.strings.t('dashboard.evidence')}: ${shift.evidences.length}'),
            Text(
                '${context.strings.t('shift.previous_measurements')}: ${shift.capturedMeasurements.length}'),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(context).pop(),
            child: Text(context.strings.t('common.close')),
          ),
        ],
      ),
    );
  }

  String _segmentLabel(ShiftSegmentSummary segment) {
    return context.strings
        .t('shift.segment_label')
        .replaceAll('{front}', segment.frontId)
        .replaceAll('{crew}', segment.crewCode);
  }

  String _segmentNotePrefix(String activity, ShiftSegmentSummary segment) {
    return '$activity | ${_segmentLabel(segment)}';
  }

  Future<void> _showBlastingDialog(ShiftSegmentSummary segment) async {
    final holeCountController = TextEditingController();
    final loadedCountController = TextEditingController();
    final notesController = TextEditingController(
      text: _segmentNotePrefix(context.strings.t('shift.blasting'), segment),
    );
    var blastHoleType = 'avance';
    var fired = false;
    Uint8List? photoBytes;
    String? photoFileName;

    final saved = await showDialog<bool>(
      context: context,
      builder: (context) => StatefulBuilder(
        builder: (context, setDialogState) => AlertDialog(
          backgroundColor: context.operationalTheme.surface,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(8),
            side: BorderSide(color: context.operationalTheme.border),
          ),
          title: Text(context.strings
              .t('shift.blasting_title')
              .replaceAll('{segment}', _segmentLabel(segment))),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                TextField(
                  controller: holeCountController,
                  keyboardType: TextInputType.number,
                  decoration: InputDecoration(
                      labelText: context.strings.t('shift.drill_count')),
                ),
                const SizedBox(height: 12),
                DropdownButtonFormField<String>(
                  initialValue: blastHoleType,
                  decoration: InputDecoration(
                      labelText: context.strings.t('shift.drill_type')),
                  items: [
                    DropdownMenuItem(
                        value: 'avance',
                        child: Text(context.strings.t('shift.drill_advance'))),
                    DropdownMenuItem(
                        value: 'tumbe',
                        child: Text(context.strings.t('shift.drill_blasting'))),
                  ],
                  onChanged: (value) {
                    if (value == null) {
                      return;
                    }
                    setDialogState(() => blastHoleType = value);
                  },
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: loadedCountController,
                  keyboardType: TextInputType.number,
                  decoration: InputDecoration(
                    labelText: context.strings.t('shift.loaded_drills'),
                  ),
                ),
                const SizedBox(height: 12),
                SwitchListTile(
                  value: fired,
                  onChanged: (value) => setDialogState(() => fired = value),
                  title: Text(context.strings.t('shift.fired')),
                ),
                const SizedBox(height: 12),
                OutlinedButton.icon(
                  onPressed: () async {
                    final result = await FilePicker.platform.pickFiles(
                      withData: true,
                      allowMultiple: false,
                    );
                    final file = result != null && result.files.isNotEmpty
                        ? result.files.first
                        : null;
                    if (file?.bytes == null) {
                      return;
                    }
                    setDialogState(() {
                      photoBytes = file!.bytes;
                      photoFileName = file.name;
                    });
                  },
                  icon: const Icon(Icons.photo_camera_back_outlined),
                  label: Text(
                    photoFileName == null
                        ? 'Adjuntar foto opcional'
                        : 'Foto: $photoFileName',
                  ),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: notesController,
                  maxLines: 3,
                  decoration: InputDecoration(
                      labelText: context.strings.t('common.notes')),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(context).pop(false),
              child: Text(context.strings.t('common.cancel')),
            ),
            FilledButton(
              onPressed: () async {
                final holeCount = int.tryParse(holeCountController.text.trim());
                final loadedCount =
                    int.tryParse(loadedCountController.text.trim());
                if (holeCount == null || loadedCount == null) {
                  return;
                }
                final ok = await _controller.addBlastingReport(
                  blastHoleCount: holeCount,
                  blastHoleType: blastHoleType,
                  loadedHoleCount: loadedCount,
                  fired: fired,
                  notes: notesController.text.trim().isEmpty
                      ? null
                      : notesController.text.trim(),
                  photoBytes: photoBytes,
                  photoFileName: photoFileName,
                );
                if (!mounted) {
                  return;
                }
                Navigator.of(context).pop(ok);
              },
              child: Text(context.strings.t('common.save')),
            ),
          ],
        ),
      ),
    );

    holeCountController.dispose();
    loadedCountController.dispose();
    notesController.dispose();

    if (saved == true && mounted) {
      _showMessage(context.strings.t('shift.blasting_saved'));
    }
  }

  Future<void> _showHaulageDialog(
    ShiftSegmentSummary segment, {
    required String equipmentType,
  }) async {
    final operatorController = TextEditingController();
    final notesController = TextEditingController(
      text: _segmentNotePrefix(
        equipmentType == 'scooptram'
            ? 'Scooptram'
            : context.strings.t('shift.low_profile'),
        segment,
      ),
    );
    final lineDrafts = [
      _HaulageLineDraft(
        originType: 'front',
        originController: TextEditingController(text: segment.frontId),
        destinationType: 'yard',
        destinationController: TextEditingController(),
        countController: TextEditingController(),
      ),
    ];

    final saved = await showDialog<bool>(
      context: context,
      builder: (context) => StatefulBuilder(
        builder: (context, setDialogState) => AlertDialog(
          backgroundColor: context.operationalTheme.surface,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(8),
            side: BorderSide(color: context.operationalTheme.border),
          ),
          title: Text(
            '${equipmentType == 'scooptram' ? 'Scooptram' : context.strings.t('shift.low_profile')} - ${_segmentLabel(segment)}',
          ),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                TextField(
                  controller: operatorController,
                  decoration: InputDecoration(
                      labelText: context.strings.t('shift.operator')),
                ),
                const SizedBox(height: 12),
                ...lineDrafts.asMap().entries.map(
                  (entry) {
                    final index = entry.key;
                    final draft = entry.value;
                    return Padding(
                      padding: const EdgeInsets.only(bottom: 12),
                      child: Column(
                        children: [
                          Row(
                            children: [
                              Expanded(
                                child: Text(
                                  'Movimiento ${index + 1}',
                                  style: Theme.of(context).textTheme.titleSmall,
                                ),
                              ),
                              if (lineDrafts.length > 1)
                                IconButton(
                                  onPressed: () {
                                    setDialogState(() {
                                      final removed =
                                          lineDrafts.removeAt(index);
                                      removed.dispose();
                                    });
                                  },
                                  icon: const Icon(Icons.delete_outline),
                                ),
                            ],
                          ),
                          TextField(
                            controller: draft.countController,
                            keyboardType: TextInputType.number,
                            decoration: InputDecoration(
                              labelText: equipmentType == 'scooptram'
                                  ? 'Numero de cucharones'
                                  : 'Numero de viajes',
                            ),
                          ),
                          const SizedBox(height: 8),
                          TextField(
                            controller: draft.originController,
                            decoration: InputDecoration(
                              labelText: context.strings
                                  .t('shift.origin')
                                  .replaceAll('{type}',
                                      _locationTypeLabel(draft.originType)),
                            ),
                          ),
                          const SizedBox(height: 8),
                          DropdownButtonFormField<String>(
                            initialValue: draft.originType,
                            decoration: InputDecoration(
                                labelText:
                                    context.strings.t('shift.origin_type')),
                            items: [
                              DropdownMenuItem(
                                  value: 'front',
                                  child: Text(
                                      context.strings.t('shift.front_option'))),
                              DropdownMenuItem(
                                  value: 'yard',
                                  child: Text(
                                      context.strings.t('shift.yard_option'))),
                              DropdownMenuItem(
                                  value: 'truck',
                                  child: Text(
                                      context.strings.t('shift.truck_option'))),
                            ],
                            onChanged: (value) {
                              if (value == null) {
                                return;
                              }
                              setDialogState(() => draft.originType = value);
                            },
                          ),
                          const SizedBox(height: 8),
                          TextField(
                            controller: draft.destinationController,
                            decoration: InputDecoration(
                              labelText: context.strings
                                  .t('shift.destination')
                                  .replaceAll(
                                      '{type}',
                                      _locationTypeLabel(
                                          draft.destinationType)),
                            ),
                          ),
                          const SizedBox(height: 8),
                          DropdownButtonFormField<String>(
                            initialValue: draft.destinationType,
                            decoration: InputDecoration(
                              labelText:
                                  context.strings.t('shift.destination_type'),
                            ),
                            items: [
                              DropdownMenuItem(
                                  value: 'front',
                                  child: Text(
                                      context.strings.t('shift.front_option'))),
                              DropdownMenuItem(
                                  value: 'yard',
                                  child: Text(
                                      context.strings.t('shift.yard_option'))),
                              DropdownMenuItem(
                                  value: 'truck',
                                  child: Text(
                                      context.strings.t('shift.truck_option'))),
                            ],
                            onChanged: (value) {
                              if (value == null) {
                                return;
                              }
                              setDialogState(
                                  () => draft.destinationType = value);
                            },
                          ),
                        ],
                      ),
                    );
                  },
                ),
                Align(
                  alignment: Alignment.centerLeft,
                  child: TextButton.icon(
                    onPressed: () {
                      setDialogState(() {
                        lineDrafts.add(
                          _HaulageLineDraft(
                            originType: 'front',
                            originController: TextEditingController(
                              text: segment.frontId,
                            ),
                            destinationType: 'yard',
                            destinationController: TextEditingController(),
                            countController: TextEditingController(),
                          ),
                        );
                      });
                    },
                    icon: const Icon(Icons.add),
                    label: Text(context.strings.t('shift.add_movement')),
                  ),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: notesController,
                  maxLines: 3,
                  decoration: InputDecoration(
                      labelText: context.strings.t('common.notes')),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(context).pop(false),
              child: Text(context.strings.t('common.cancel')),
            ),
            FilledButton(
              onPressed: () async {
                if (operatorController.text.trim().isEmpty) {
                  return;
                }

                final isScooptram = equipmentType == 'scooptram';
                final lines = <Map<String, dynamic>>[];
                int aggregateCount = 0;

                for (final draft in lineDrafts) {
                  final count = int.tryParse(draft.countController.text.trim());
                  if (count == null ||
                      draft.originController.text.trim().isEmpty ||
                      draft.destinationController.text.trim().isEmpty) {
                    return;
                  }
                  aggregateCount += count;
                  lines.add({
                    'origin_type': draft.originType,
                    'origin_reference': draft.originController.text.trim(),
                    'destination_type': draft.destinationType,
                    'destination_reference':
                        draft.destinationController.text.trim(),
                    'trip_count': isScooptram ? null : count,
                    'bucket_count': isScooptram ? count : null,
                  });
                }

                final ok = await _controller.addHaulageRecord(
                  equipmentType: equipmentType,
                  operatorName: operatorController.text.trim(),
                  frontId: segment.frontId,
                  bucketCount: isScooptram ? aggregateCount : null,
                  tripCount: isScooptram ? null : aggregateCount,
                  notes: notesController.text.trim().isEmpty
                      ? null
                      : notesController.text.trim(),
                  lines: lines,
                );

                if (!mounted) {
                  return;
                }

                Navigator.of(context).pop(ok);
              },
              child: Text(context.strings.t('common.save')),
            ),
          ],
        ),
      ),
    );

    operatorController.dispose();
    notesController.dispose();
    for (final draft in lineDrafts) {
      draft.dispose();
    }

    if (saved == true && mounted) {
      _showMessage(context.strings.t('shift.haulage_saved'));
    }
  }

  String _locationTypeLabel(String value) {
    switch (value) {
      case 'yard':
        return context.strings.t('shift.yard_option');
      case 'truck':
        return context.strings.t('shift.truck_option');
      default:
        return context.strings.t('shift.front_option');
    }
  }

  void _showMessage(String message) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(message)),
    );
  }

  Future<void> _showEvidenceRelinkDialog(ShiftEvidence evidence) async {
    final incidentId = await _showEvidenceIncidentDialog(
      initialIncidentId: evidence.shiftIncidentId,
      title: context.strings.t('shift.relink_evidence'),
      confirmLabel: context.strings.t('common.save'),
    );

    if (incidentId == _cancelledIncidentSelection) {
      return;
    }

    final updated = await _controller.relinkEvidence(
      evidenceId: evidence.id,
      shiftIncidentId: incidentId,
    );

    if (!mounted) {
      return;
    }

    if (updated) {
      _showMessage(
        evidence.isPendingSync
            ? 'Re-vinculacion guardada en cola offline.'
            : context.strings.t('shift.evidence_relinked'),
      );
    }
  }

  Future<void> _handleEvidencePreview(ShiftEvidence evidence) async {
    final downloaded =
        await _controller.downloadEvidence(evidenceId: evidence.id);
    if (!mounted || downloaded == null) {
      return;
    }

    await _previewEvidenceBytes(
      downloaded: downloaded,
      fallbackMimeType: evidence.mimeType,
    );
  }

  Future<void> _handleOfflineEvidencePreview(OfflineEvidenceIssue issue) async {
    final downloaded = await _controller.loadOfflineEvidence(issue: issue);
    if (!mounted || downloaded == null) {
      return;
    }

    await _previewEvidenceBytes(
      downloaded: downloaded,
      fallbackMimeType: issue.mimeType,
    );
  }

  Future<void> _handleOfflineEvidenceDiscard(OfflineEvidenceIssue issue) async {
    final confirmed = await showDialog<bool>(
          context: context,
          builder: (context) => AlertDialog(
            title: Text(context.strings.t('shift.clear_offline_attachment')),
            content: Text(
              issue.isPendingSync
                  ? 'Este adjunto se eliminara de la cola offline y ya no se intentara sincronizar. ¿Deseas continuar?'
                  : 'Este adjunto descartado se eliminara del almacenamiento local y del historial offline visible. ¿Deseas continuar?',
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.of(context).pop(false),
                child: Text(context.strings.t('common.cancel')),
              ),
              FilledButton(
                onPressed: () => Navigator.of(context).pop(true),
                child: Text(context.strings.t('common.confirm')),
              ),
            ],
          ),
        ) ??
        false;

    if (!confirmed) {
      return;
    }

    final success = await _controller.discardOfflineEvidenceIssue(issue);
    if (!mounted || !success) {
      return;
    }

    _showMessage('Adjunto offline limpiado del dispositivo.');
  }

  Future<void> _previewEvidenceBytes({
    required DownloadedShiftEvidence downloaded,
    String? fallbackMimeType,
  }) async {
    final mimeType = downloaded.mimeType ?? fallbackMimeType ?? '';

    if (mimeType.startsWith('image/')) {
      await showDialog<void>(
        context: context,
        builder: (context) => Dialog(
          backgroundColor: context.operationalTheme.surface,
          child: InteractiveViewer(
            minScale: 0.8,
            maxScale: 4,
            child: Image.memory(Uint8List.fromList(downloaded.bytes)),
          ),
        ),
      );
      return;
    }

    if (mimeType.startsWith('text/') ||
        downloaded.fileName.endsWith('.txt') ||
        downloaded.fileName.endsWith('.json') ||
        downloaded.fileName.endsWith('.log') ||
        downloaded.fileName.endsWith('.csv')) {
      final text = utf8.decode(downloaded.bytes, allowMalformed: true);

      await showDialog<void>(
        context: context,
        builder: (context) => AlertDialog(
          title: Text(downloaded.fileName),
          content: SizedBox(
            width: 520,
            child: SingleChildScrollView(
              child: SelectableText(text),
            ),
          ),
          actions: [
            TextButton(
              onPressed: () async {
                await Clipboard.setData(ClipboardData(text: text));
                if (context.mounted) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(
                      content: Text(context.strings.t('shift.content_copied')),
                    ),
                  );
                }
              },
              child: Text(context.strings.t('shift.copy_content')),
            ),
            FilledButton(
              onPressed: () => Navigator.of(context).pop(),
              child: Text(context.strings.t('common.close')),
            ),
          ],
        ),
      );
      return;
    }

    final directory = await getTemporaryDirectory();
    final file = File('${directory.path}/${downloaded.fileName}');
    await file.writeAsBytes(downloaded.bytes, flush: true);

    if (!mounted) {
      return;
    }

    await showDialog<void>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(context.strings.t('shift.file_ready')),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'El archivo no se puede previsualizar inline por su tipo, pero ya quedo disponible en temporal.',
              style: Theme.of(context).textTheme.bodyMedium,
            ),
            const SizedBox(height: 12),
            SelectableText(file.path),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () async {
              await Clipboard.setData(ClipboardData(text: file.path));
              if (context.mounted) {
                ScaffoldMessenger.of(context).showSnackBar(
                  SnackBar(
                    content: Text(context.strings.t('shift.path_copied')),
                  ),
                );
              }
            },
            child: Text(context.strings.t('shift.copy_path')),
          ),
          FilledButton(
            onPressed: () => Navigator.of(context).pop(),
            child: Text(context.strings.t('common.close')),
          ),
        ],
      ),
    );
  }

  Future<void> _openConflictAction(ShiftSyncConflictEntry conflict) async {
    switch (conflict.operationType) {
      case 'production':
        await _showProductionDialogPrefilled(
          initialMetric: conflict.payload['metricType'] as String?,
          initialQuantity: (conflict.payload['quantity'] as num?)?.toDouble(),
          initialUnit: conflict.payload['unit'] as String?,
          initialNotes: conflict.payload['notes'] as String?,
        );
        return;
      case 'validation':
        await _showValidationDialogPrefilled(
          initialDecision: conflict.payload['decision'] as String?,
          initialNotes: conflict.payload['notes'] as String?,
        );
        return;
      case 'incident':
        await _showIncidentDialogPrefilled(
          initialCategory: conflict.payload['category'] as String?,
          initialDescription: conflict.payload['description'] as String?,
          initialIsSensitive: conflict.payload['isSensitive'] as bool?,
        );
        return;
      case 'evidence':
        await _pickEvidenceFile(
          preferredIncidentId: conflict.payload['shiftIncidentId'] as int?,
        );
        return;
      default:
        _showMessage(
          context.strings.t('shift.retry_operation'),
        );
        return;
    }
  }
}

class _ValidationStrip extends StatelessWidget {
  const _ValidationStrip({
    required this.validation,
    required this.readinessLabel,
    required this.readinessTone,
  });

  final ShiftValidation? validation;
  final String readinessLabel;
  final Color readinessTone;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;
    final decision = validation?.decision ?? 'pending';

    return OperationalSurface(
      padding: const EdgeInsets.all(16),
      backgroundColor: ops.surfaceAlt,
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(
              color: readinessTone.withValues(alpha: 0.14),
              borderRadius: BorderRadius.circular(8),
            ),
            child: Icon(Icons.verified, color: readinessTone),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Decision: $decision',
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                const SizedBox(height: 6),
                Text(
                  readinessLabel,
                  style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                        color: readinessTone,
                        fontWeight: FontWeight.w700,
                      ),
                ),
                if (validation?.reviewedByName case final reviewer?) ...[
                  const SizedBox(height: 6),
                  Text(
                    'Revisado por $reviewer${validation?.reviewedAt == null ? '' : ' · ${validation!.reviewedAt}'}',
                    style: Theme.of(context).textTheme.bodyMedium,
                  ),
                ],
                if (validation?.notes case final notes?
                    when notes.isNotEmpty) ...[
                  const SizedBox(height: 6),
                  Text(notes, style: Theme.of(context).textTheme.bodyMedium),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _SyncStatusStrip extends StatelessWidget {
  const _SyncStatusStrip({
    required this.pendingOperations,
    required this.lastSyncAt,
    required this.isSyncing,
    required this.onSync,
  });

  final int pendingOperations;
  final String? lastSyncAt;
  final bool isSyncing;
  final VoidCallback? onSync;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;

    return OperationalSurface(
      padding: const EdgeInsets.all(16),
      backgroundColor: ops.surfaceAlt,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            pendingOperations == 0
                ? context.strings.t('shift.no_pending_operations')
                : '$pendingOperations operaciones pendientes',
            style: Theme.of(context).textTheme.titleMedium,
          ),
          const SizedBox(height: 6),
          Text(
            lastSyncAt == null
                ? context.strings.t('shift.no_sync_yet')
                : 'Ultimo sync exitoso: $lastSyncAt',
            style: Theme.of(context).textTheme.bodyMedium,
          ),
          const SizedBox(height: 12),
          FilledButton.icon(
            onPressed: onSync,
            icon: Icon(isSyncing ? Icons.sync : Icons.cloud_sync),
            label: Text(context.strings.t('shift.sync_now')),
          ),
        ],
      ),
    );
  }
}

class _SyncConflictPanel extends StatelessWidget {
  const _SyncConflictPanel({
    required this.conflicts,
    this.onSelectConflict,
  });

  final List<ShiftSyncConflictEntry> conflicts;
  final ValueChanged<ShiftSyncConflictEntry>? onSelectConflict;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;

    return OperationalSurface(
      padding: const EdgeInsets.all(16),
      backgroundColor: ops.warning.withValues(alpha: 0.08),
      borderColor: ops.warning.withValues(alpha: 0.45),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Conflictos de sincronizacion',
            style: Theme.of(context).textTheme.titleMedium?.copyWith(
                  color: ops.warning,
                ),
          ),
          const SizedBox(height: 6),
          Text(
            context.strings.t('shift.conflict_copy'),
            style: Theme.of(context).textTheme.bodyMedium,
          ),
          const SizedBox(height: 12),
          ...conflicts.take(2).map(
                (conflict) => Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: Row(
                    children: [
                      Expanded(
                        child: Text(
                          '${conflictLabel(conflict.operationType, uppercaseFirst: true)} descartada · ${conflict.discardedAt}',
                          style:
                              Theme.of(context).textTheme.bodyMedium?.copyWith(
                                    color: ops.warning,
                                    fontWeight: FontWeight.w700,
                                  ),
                        ),
                      ),
                      if (onSelectConflict != null &&
                          conflictSupportsGuidedAction(conflict.operationType))
                        TextButton(
                          onPressed: () => onSelectConflict!(conflict),
                          child:
                              Text(conflictActionLabel(conflict.operationType)),
                        ),
                    ],
                  ),
                ),
              ),
        ],
      ),
    );
  }
}

final class _ProductionOption {
  const _ProductionOption(this.code, this.label);

  final String code;
  final String label;
}

enum _WorkflowStep {
  blasting,
  haulage,
  incident,
  evidence,
  close,
  validate,
  done,
}

class _ShiftHero extends StatelessWidget {
  const _ShiftHero({
    required this.shift,
    required this.isClosed,
    required this.compact,
  });

  final ShiftSummary shift;
  final bool isClosed;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;

    return Container(
      padding: EdgeInsets.all(compact ? 14 : 18),
      decoration: BoxDecoration(
        color: isClosed ? ops.heroAlt : ops.hero,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: ops.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          StatusBadge(
            label: isClosed ? 'Turno cerrado' : 'Turno abierto',
            active: !isClosed,
            color: isClosed ? Colors.white : ops.accentStrong,
          ),
          SizedBox(height: compact ? 12 : 18),
          Text(
            'Frente ${shift.frontId}',
            style: (compact
                    ? Theme.of(context).textTheme.headlineMedium
                    : Theme.of(context).textTheme.displaySmall)
                ?.copyWith(
              color: Colors.white,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            '${shift.crewName} - ${shift.supervisorName}',
            style: Theme.of(context).textTheme.bodyLarge?.copyWith(
                  color: Colors.white.withValues(alpha: 0.82),
                ),
          ),
          if (shift.closedAt case final closedAt?) ...[
            const SizedBox(height: 8),
            Text(
              'Cerrado en $closedAt',
              style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                    color: Colors.white.withValues(alpha: 0.7),
                  ),
            ),
          ],
        ],
      ),
    );
  }
}

class _ShiftWorkflowPanel extends StatelessWidget {
  const _ShiftWorkflowPanel({
    required this.compact,
    required this.step,
    required this.onPrimaryAction,
  });

  final bool compact;
  final _WorkflowStep step;
  final VoidCallback? onPrimaryAction;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;
    final items = [
      _WorkflowChipData(
        label: context.strings.t('shift.workflow_blasting'),
        active: step == _WorkflowStep.blasting,
      ),
      _WorkflowChipData(
        label: context.strings.t('shift.workflow_haulage'),
        active: step == _WorkflowStep.haulage,
      ),
      _WorkflowChipData(
        label: context.strings.t('shift.workflow_incident'),
        active: step == _WorkflowStep.incident,
      ),
      _WorkflowChipData(
        label: context.strings.t('shift.workflow_evidence'),
        active: step == _WorkflowStep.evidence,
      ),
      _WorkflowChipData(
        label: context.strings.t('shift.workflow_close'),
        active: step == _WorkflowStep.close,
      ),
      _WorkflowChipData(
        label: context.strings.t('shift.workflow_validate'),
        active: step == _WorkflowStep.validate,
      ),
    ];

    return OperationalSurface(
      backgroundColor: ops.surfaceAlt,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SectionEyebrow(context.strings.t('shift.workflow_title')),
          const SizedBox(height: 8),
          Text(
            _workflowLabel(context, step),
            style: Theme.of(context).textTheme.titleLarge,
          ),
          if (!compact) ...[
            const SizedBox(height: 8),
            Text(
              context.strings.t('shift.workflow_hint'),
              style: Theme.of(context).textTheme.bodyMedium,
            ),
            const SizedBox(height: 12),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: items
                  .map(
                    (item) => StatusBadge(
                      label: item.label,
                      active: item.active,
                      color: item.active ? ops.accentStrong : ops.textMuted,
                    ),
                  )
                  .toList(),
            ),
          ],
          const SizedBox(height: 14),
          SizedBox(
            width: double.infinity,
            child: FilledButton.icon(
              onPressed: step == _WorkflowStep.done ? null : onPrimaryAction,
              icon: Icon(_workflowIcon(step)),
              label: Text(_workflowLabel(context, step)),
            ),
          ),
        ],
      ),
    );
  }

  IconData _workflowIcon(_WorkflowStep step) {
    return switch (step) {
      _WorkflowStep.blasting => Icons.construction,
      _WorkflowStep.haulage => Icons.local_shipping_outlined,
      _WorkflowStep.incident => Icons.report_outlined,
      _WorkflowStep.evidence => Icons.attach_file,
      _WorkflowStep.close => Icons.flag_circle_outlined,
      _WorkflowStep.validate => Icons.rule,
      _WorkflowStep.done => Icons.check_circle_outline,
    };
  }

  String _workflowLabel(BuildContext context, _WorkflowStep step) {
    return switch (step) {
      _WorkflowStep.blasting => context.strings.t('shift.workflow_blasting'),
      _WorkflowStep.haulage => context.strings.t('shift.workflow_haulage'),
      _WorkflowStep.incident => context.strings.t('shift.workflow_incident'),
      _WorkflowStep.evidence => context.strings.t('shift.workflow_evidence'),
      _WorkflowStep.close => context.strings.t('shift.workflow_close'),
      _WorkflowStep.validate => context.strings.t('shift.workflow_validate'),
      _WorkflowStep.done => context.strings.t('shift.workflow_done'),
    };
  }
}

class _WorkflowChipData {
  const _WorkflowChipData({
    required this.label,
    required this.active,
  });

  final String label;
  final bool active;
}

class _ShiftMetricBand extends StatelessWidget {
  const _ShiftMetricBand({
    required this.shift,
    required this.compact,
  });

  final ShiftSummary shift;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;

    final tiles = [
      _ShiftMetricTile(
        value: '${shift.productions.length}',
        label: context.strings.t('shift.production'),
        surface: ops.surfaceAlt,
        tone: Theme.of(context).colorScheme.onSurface,
      ),
      _ShiftMetricTile(
        value: '${shift.incidents.length}',
        label: context.strings.t('dashboard.incidents'),
        surface: ops.surfaceAlt,
        tone: shift.incidents.isEmpty ? ops.accent : ops.warning,
      ),
      _ShiftMetricTile(
        value: '${shift.evidences.length}',
        label: context.strings.t('dashboard.evidence'),
        surface: ops.surfaceAlt,
        tone: ops.accent,
      ),
    ];

    if (compact) {
      return Wrap(
        spacing: 12,
        runSpacing: 12,
        children:
            tiles.map((tile) => SizedBox(width: 160, child: tile)).toList(),
      );
    }

    return Row(
      children: [
        Expanded(child: tiles[0]),
        const SizedBox(width: 12),
        Expanded(child: tiles[1]),
        const SizedBox(width: 12),
        Expanded(child: tiles[2]),
      ],
    );
  }
}

class _ShiftMetricTile extends StatelessWidget {
  const _ShiftMetricTile({
    required this.value,
    required this.label,
    required this.surface,
    required this.tone,
  });

  final String value;
  final String label;
  final Color surface;
  final Color tone;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: surface,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: context.operationalTheme.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            value,
            style: TextStyle(
              fontSize: 28,
              fontWeight: FontWeight.w900,
              letterSpacing: -1,
              color: tone,
            ),
          ),
          const SizedBox(height: 6),
          Text(
            label,
            style: TextStyle(
              color: tone,
              fontWeight: FontWeight.w700,
            ),
          ),
        ],
      ),
    );
  }
}

class _SectionPanel extends StatelessWidget {
  const _SectionPanel({
    required this.title,
    required this.subtitle,
    required this.child,
    required this.compact,
  });

  final String title;
  final String subtitle;
  final Widget child;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    return OperationalSurface(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(title, style: Theme.of(context).textTheme.titleLarge),
          if (!compact) ...[
            const SizedBox(height: 8),
            SectionEyebrow(title),
            const SizedBox(height: 6),
            Text(subtitle, style: Theme.of(context).textTheme.bodyMedium),
          ],
          const SizedBox(height: 14),
          child,
        ],
      ),
    );
  }
}

class _SectionEmpty extends StatelessWidget {
  _SectionEmpty({
    required this.message,
  });

  final String message;

  @override
  Widget build(BuildContext context) {
    return Text(
      message,
      style: Theme.of(context).textTheme.bodyMedium,
    );
  }
}

class _ProductionStrip extends StatelessWidget {
  const _ProductionStrip({
    required this.title,
    this.notes,
  });

  final String title;
  final String? notes;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;

    return OperationalSurface(
      padding: const EdgeInsets.all(16),
      backgroundColor: ops.surfaceAlt,
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(
              color: ops.accent.withValues(alpha: 0.14),
              borderRadius: BorderRadius.circular(8),
            ),
            child: Icon(Icons.insights, color: ops.accent),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title, style: Theme.of(context).textTheme.titleMedium),
                if (notes case final value? when value.isNotEmpty) ...[
                  const SizedBox(height: 6),
                  Text(value, style: Theme.of(context).textTheme.bodyMedium),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _IncidentStrip extends StatelessWidget {
  const _IncidentStrip({
    required this.title,
    required this.description,
    required this.isSensitive,
  });

  final String title;
  final String description;
  final bool isSensitive;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;

    return OperationalSurface(
      padding: const EdgeInsets.all(16),
      backgroundColor:
          isSensitive ? ops.danger.withValues(alpha: 0.1) : ops.surfaceAlt,
      borderColor:
          isSensitive ? ops.danger.withValues(alpha: 0.45) : ops.border,
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title, style: Theme.of(context).textTheme.titleMedium),
                const SizedBox(height: 6),
                Text(
                  description,
                  style: Theme.of(context).textTheme.bodyMedium,
                ),
              ],
            ),
          ),
          if (isSensitive) ...[
            const SizedBox(width: 12),
            StatusBadge(
              label: 'Sensitiva',
              active: true,
              color: ops.danger,
            ),
          ],
        ],
      ),
    );
  }
}

class _SegmentStrip extends StatelessWidget {
  const _SegmentStrip({
    required this.segment,
  });

  final ShiftSegmentSummary segment;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;

    return OperationalSurface(
      padding: const EdgeInsets.all(16),
      backgroundColor: ops.surfaceAlt,
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(
              color: ops.accent.withValues(alpha: 0.14),
              borderRadius: BorderRadius.circular(8),
            ),
            child: Icon(Icons.alt_route, color: ops.accent),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Frente ${segment.frontId} - Cuadrilla ${segment.crewCode}',
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                const SizedBox(height: 6),
                Text(
                  context.strings
                          .t('shift.sequence')
                          .replaceAll('{number}', segment.sequence.toString()) +
                      '${segment.startedAt == null ? '' : ' - inicio ${segment.startedAt}'}'
                          '${segment.endedAt == null ? '' : ' - cierre ${segment.endedAt}'}',
                  style: Theme.of(context).textTheme.bodySmall,
                ),
                if (segment.notes case final notes? when notes.isNotEmpty) ...[
                  const SizedBox(height: 6),
                  Text(
                    notes,
                    style: Theme.of(context).textTheme.bodyMedium,
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _AdvanceMeasurementStrip extends StatelessWidget {
  const _AdvanceMeasurementStrip({
    required this.measurement,
  });

  final AdvanceMeasurementSummary measurement;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;

    return OperationalSurface(
      padding: const EdgeInsets.all(16),
      backgroundColor: ops.surfaceAlt,
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(
              color: ops.warning.withValues(alpha: 0.14),
              borderRadius: BorderRadius.circular(8),
            ),
            child: Icon(Icons.straighten, color: ops.warning),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Frente ${measurement.frontId}'
                  '${measurement.crewCode == null ? '' : ' - Cuadrilla ${measurement.crewCode}'}',
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                const SizedBox(height: 6),
                Text(
                  '${measurement.advanceMeters.toStringAsFixed(2)} m de avance'
                  ' - ${measurement.measuredVolume.toStringAsFixed(2)} m3',
                  style: Theme.of(context).textTheme.bodyMedium,
                ),
                if (measurement.measuredAt case final measuredAt?
                    when measuredAt.isNotEmpty) ...[
                  const SizedBox(height: 4),
                  Text(
                    measuredAt,
                    style: Theme.of(context).textTheme.bodySmall,
                  ),
                ],
                if (measurement.comments case final comments?
                    when comments.isNotEmpty) ...[
                  const SizedBox(height: 6),
                  Text(
                    comments,
                    style: Theme.of(context).textTheme.bodyMedium,
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _SegmentActionCard extends StatelessWidget {
  const _SegmentActionCard({
    required this.segment,
    required this.isBusy,
    required this.onBlasting,
    required this.onScooptram,
    required this.onLowProfile,
    required this.onIncident,
    required this.onEvidence,
    required this.onSummary,
    required this.onCloseSegment,
  });

  final ShiftSegmentSummary segment;
  final bool isBusy;
  final VoidCallback onBlasting;
  final VoidCallback onScooptram;
  final VoidCallback onLowProfile;
  final VoidCallback onIncident;
  final VoidCallback onEvidence;
  final VoidCallback onSummary;
  final VoidCallback? onCloseSegment;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;

    return OperationalSurface(
      padding: const EdgeInsets.all(16),
      backgroundColor: ops.surfaceAlt,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  'Frente ${segment.frontId} - Cuadrilla ${segment.crewCode}',
                  style: Theme.of(context).textTheme.titleMedium,
                ),
              ),
              StatusBadge(
                label: segment.endedAt == null
                    ? 'Activo'
                    : context.strings.t('shift.closed'),
                active: segment.endedAt == null,
                icon: segment.endedAt == null
                    ? Icons.play_circle_outline
                    : Icons.check_circle_outline,
              ),
            ],
          ),
          const SizedBox(height: 6),
          Text(
            context.strings
                    .t('shift.sequence')
                    .replaceAll('{number}', segment.sequence.toString()) +
                '${segment.notes?.isNotEmpty == true ? ' - ${segment.notes}' : ''}',
            style: Theme.of(context).textTheme.bodySmall,
          ),
          const SizedBox(height: 14),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              _SegmentQuickAction(
                label: context.strings.t('shift.blasting'),
                icon: Icons.construction,
                onTap: isBusy ? null : onBlasting,
              ),
              _SegmentQuickAction(
                label: 'Scooptram',
                icon: Icons.precision_manufacturing,
                onTap: isBusy ? null : onScooptram,
              ),
              _SegmentQuickAction(
                label: context.strings.t('shift.low_profile'),
                icon: Icons.local_shipping_outlined,
                onTap: isBusy ? null : onLowProfile,
              ),
              _SegmentQuickAction(
                label: 'Incidencia',
                icon: Icons.report_outlined,
                onTap: isBusy ? null : onIncident,
              ),
              _SegmentQuickAction(
                label: 'Evidencia',
                icon: Icons.attach_file,
                onTap: isBusy ? null : onEvidence,
              ),
              _SegmentQuickAction(
                label: 'Resumen',
                icon: Icons.summarize_outlined,
                onTap: onSummary,
              ),
              _SegmentQuickAction(
                label: context.strings.t('shift.close_front'),
                icon: Icons.flag_circle_outlined,
                onTap: onCloseSegment,
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _SegmentQuickAction extends StatelessWidget {
  const _SegmentQuickAction({
    required this.label,
    required this.icon,
    required this.onTap,
  });

  final String label;
  final IconData icon;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return FilledButton.tonalIcon(
      onPressed: onTap,
      icon: Icon(icon, size: 18),
      label: Text(label),
    );
  }
}

class _HaulageLineDraft {
  _HaulageLineDraft({
    required this.originType,
    required this.originController,
    required this.destinationType,
    required this.destinationController,
    required this.countController,
  });

  String originType;
  final TextEditingController originController;
  String destinationType;
  final TextEditingController destinationController;
  final TextEditingController countController;

  void dispose() {
    originController.dispose();
    destinationController.dispose();
    countController.dispose();
  }
}

class _BlastingSummaryCard extends StatelessWidget {
  const _BlastingSummaryCard({
    required this.report,
  });

  final ShiftBlastingReportSummary report;

  @override
  Widget build(BuildContext context) {
    return OperationalSurface(
      padding: const EdgeInsets.all(16),
      backgroundColor: context.operationalTheme.surfaceAlt,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            '${report.blastHoleCount} barrenos - ${report.blastHoleType}',
            style: Theme.of(context).textTheme.titleMedium,
          ),
          const SizedBox(height: 6),
          Text(
            '${report.loadedHoleCount} cargados - ${report.fired ? 'Disparados' : context.strings.t('shift.pending_fire')}',
            style: Theme.of(context).textTheme.bodyMedium,
          ),
          if (report.photoName case final photoName?
              when photoName.isNotEmpty) ...[
            const SizedBox(height: 6),
            Text(
              'Foto adjunta: $photoName',
              style: Theme.of(context).textTheme.bodySmall,
            ),
          ],
          if (report.notes case final notes? when notes.isNotEmpty) ...[
            const SizedBox(height: 6),
            Text(notes, style: Theme.of(context).textTheme.bodyMedium),
          ],
        ],
      ),
    );
  }
}

class _HaulageSummaryCard extends StatelessWidget {
  const _HaulageSummaryCard({
    required this.record,
  });

  final HaulageRecordSummary record;

  @override
  Widget build(BuildContext context) {
    final label = record.equipmentType == 'scooptram'
        ? 'Scooptram'
        : context.strings.t('shift.low_profile');

    return OperationalSurface(
      padding: const EdgeInsets.all(16),
      backgroundColor: context.operationalTheme.surfaceAlt,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            '$label - ${record.operatorName}',
            style: Theme.of(context).textTheme.titleMedium,
          ),
          const SizedBox(height: 6),
          Text(
            record.equipmentType == 'scooptram'
                ? '${record.bucketCount ?? 0} cucharones'
                : '${record.tripCount ?? 0} viajes',
            style: Theme.of(context).textTheme.bodyMedium,
          ),
          if (record.lines.isNotEmpty) ...[
            const SizedBox(height: 8),
            ...record.lines.map(
              (line) => Padding(
                padding: const EdgeInsets.only(bottom: 4),
                child: Text(
                  '${line.originReference ?? line.originType} -> ${line.destinationReference ?? line.destinationType}',
                  style: Theme.of(context).textTheme.bodySmall,
                ),
              ),
            ),
          ],
          if (record.notes case final notes? when notes.isNotEmpty) ...[
            const SizedBox(height: 6),
            Text(notes, style: Theme.of(context).textTheme.bodyMedium),
          ],
        ],
      ),
    );
  }
}

class _EvidenceStrip extends StatelessWidget {
  const _EvidenceStrip({
    required this.evidence,
    required this.fileName,
    required this.subtitle,
    required this.onPreview,
    required this.onRelink,
    this.isPending = false,
  });

  final ShiftEvidence evidence;
  final String fileName;
  final String subtitle;
  final bool isPending;
  final ValueChanged<ShiftEvidence> onPreview;
  final ValueChanged<ShiftEvidence> onRelink;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;

    return OperationalSurface(
      padding: const EdgeInsets.all(16),
      backgroundColor:
          isPending ? ops.warning.withValues(alpha: 0.08) : ops.surfaceAlt,
      borderColor: isPending ? ops.warning.withValues(alpha: 0.34) : null,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 44,
                height: 44,
                decoration: BoxDecoration(
                  color: (isPending ? ops.warning : ops.accent)
                      .withValues(alpha: 0.14),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Icon(
                  isPending ? Icons.cloud_upload_outlined : Icons.description,
                  color: isPending ? ops.warning : ops.accent,
                ),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(fileName,
                        style: Theme.of(context).textTheme.titleMedium),
                    const SizedBox(height: 6),
                    Text(subtitle,
                        style: Theme.of(context).textTheme.bodyMedium),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              OutlinedButton.icon(
                onPressed: isPending ? null : () => onPreview(evidence),
                icon: const Icon(Icons.download),
                label: Text(isPending
                    ? context.strings.t('shift.pending')
                    : context.strings.t('shift.preview_download')),
              ),
              TextButton.icon(
                onPressed: () => onRelink(evidence),
                icon: const Icon(Icons.link),
                label: Text(context.strings.t('shift.relink')),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _EvidenceCoveragePanel extends StatelessWidget {
  const _EvidenceCoveragePanel({
    required this.incidents,
    required this.evidences,
    required this.offlineIssues,
    required this.offlineRetentionDays,
    required this.categoryLabel,
    required this.onAttach,
    required this.onPreview,
    required this.onPreviewOffline,
    required this.onDiscardOffline,
    required this.onRelink,
  });

  final List<ShiftIncident> incidents;
  final List<ShiftEvidence> evidences;
  final List<OfflineEvidenceIssue> offlineIssues;
  final int offlineRetentionDays;
  final String Function(String category) categoryLabel;
  final ValueChanged<int?> onAttach;
  final ValueChanged<ShiftEvidence> onPreview;
  final ValueChanged<OfflineEvidenceIssue> onPreviewOffline;
  final ValueChanged<OfflineEvidenceIssue> onDiscardOffline;
  final ValueChanged<ShiftEvidence> onRelink;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;
    final generalEvidence =
        evidences.where((item) => item.shiftIncidentId == null).toList();
    final pendingCount = evidences.where((item) => item.isPendingSync).length;
    final discardedCount =
        offlineIssues.where((item) => item.isDiscarded).length;
    final coveredIncidentIds =
        evidences.map((item) => item.shiftIncidentId).whereType<int>().toSet();
    final coverage = incidents.isEmpty
        ? 1.0
        : coveredIncidentIds.length.clamp(0, incidents.length) /
            incidents.length;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        OperationalSurface(
          padding: const EdgeInsets.all(16),
          backgroundColor: ops.surfaceAlt,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          incidents.isEmpty
                              ? context.strings.t('shift.no_incidents_to_cover')
                              : '${coveredIncidentIds.length}/${incidents.length} incidencias cubiertas',
                          style: Theme.of(context).textTheme.titleMedium,
                        ),
                        const SizedBox(height: 6),
                        Text(
                          pendingCount == 0
                              ? context.strings
                                  .t('shift.no_pending_attachments')
                              : '$pendingCount adjuntos siguen pendientes de sincronizar.',
                          style: Theme.of(context).textTheme.bodyMedium,
                        ),
                        const SizedBox(height: 6),
                        Text(
                          discardedCount == 0
                              ? context.strings
                                  .t('shift.no_discarded_attachments')
                              : '$discardedCount adjuntos fueron descartados y siguen disponibles para revision local.',
                          style: Theme.of(context).textTheme.bodyMedium,
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(width: 12),
                  StatusBadge(
                    label: '${(coverage * 100).round()}%',
                    active: coverage >= 1,
                    color: coverage >= 1 ? ops.accent : ops.warning,
                    icon: coverage >= 1 ? Icons.verified : Icons.priority_high,
                  ),
                ],
              ),
              const SizedBox(height: 14),
              OperationalProgressBar(value: coverage),
              const SizedBox(height: 14),
              FilledButton.icon(
                onPressed: () => onAttach(null),
                icon: const Icon(Icons.attach_file),
                label: Text(context.strings.t('shift.attach_general_evidence')),
              ),
            ],
          ),
        ),
        if (offlineIssues.isNotEmpty) ...[
          const SizedBox(height: 14),
          SectionEyebrow('Adjuntos offline'),
          const SizedBox(height: 10),
          OperationalHintCard(
            icon: Icons.inventory_2_outlined,
            message:
                'Los archivos offline se conservan hasta $offlineRetentionDays dias si siguen referenciados por pendientes o conflictos. Puedes revisarlos y descartarlos manualmente desde aqui.',
          ),
          const SizedBox(height: 12),
          ...offlineIssues.map(
            (issue) => Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: _OfflineEvidenceIssueCard(
                issue: issue,
                onPreview: onPreviewOffline,
                onDiscard: onDiscardOffline,
              ),
            ),
          ),
        ],
        const SizedBox(height: 14),
        SectionEyebrow('Cobertura por incidencia'),
        const SizedBox(height: 10),
        if (incidents.isEmpty)
          _SectionEmpty(
            message: context.strings.t('shift.general_evidence_hint'),
          )
        else
          ...incidents.map(
            (incident) {
              final incidentEvidence = evidences
                  .where((item) => item.shiftIncidentId == incident.id)
                  .toList();

              return Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: _IncidentEvidenceCoverageCard(
                  incident: incident,
                  evidences: incidentEvidence,
                  categoryLabel: categoryLabel,
                  onAttach: () => onAttach(incident.id),
                  onPreview: onPreview,
                  onRelink: onRelink,
                ),
              );
            },
          ),
        const SizedBox(height: 8),
        SectionEyebrow('Adjuntos generales'),
        const SizedBox(height: 10),
        if (generalEvidence.isEmpty)
          _SectionEmpty(
            message: context.strings.t('shift.no_general_evidence'),
          )
        else
          ...generalEvidence.map(
            (evidence) => Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: _EvidenceStrip(
                evidence: evidence,
                fileName: evidence.fileName,
                isPending: evidence.isPendingSync,
                subtitle: [
                  if (evidence.isPendingSync)
                    context.strings.t('shift.pending_sync'),
                  '${(evidence.sizeBytes / 1024).toStringAsFixed(1)} KB',
                  if (evidence.uploadedAt != null) evidence.uploadedAt!,
                ].join(' · '),
                onPreview: onPreview,
                onRelink: onRelink,
              ),
            ),
          ),
      ],
    );
  }
}

class _IncidentEvidenceCoverageCard extends StatelessWidget {
  const _IncidentEvidenceCoverageCard({
    required this.incident,
    required this.evidences,
    required this.categoryLabel,
    required this.onAttach,
    required this.onPreview,
    required this.onRelink,
  });

  final ShiftIncident incident;
  final List<ShiftEvidence> evidences;
  final String Function(String category) categoryLabel;
  final VoidCallback onAttach;
  final ValueChanged<ShiftEvidence> onPreview;
  final ValueChanged<ShiftEvidence> onRelink;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;
    final isCovered = evidences.isNotEmpty;

    return OperationalSurface(
      padding: const EdgeInsets.all(16),
      backgroundColor:
          isCovered ? ops.surfaceAlt : ops.warning.withValues(alpha: 0.08),
      borderColor: isCovered ? null : ops.warning.withValues(alpha: 0.34),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      '#${incident.id} · ${categoryLabel(incident.category)}',
                      style: Theme.of(context).textTheme.titleMedium,
                    ),
                    const SizedBox(height: 6),
                    Text(
                      incident.description,
                      style: Theme.of(context).textTheme.bodyMedium,
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 12),
              StatusBadge(
                label: isCovered
                    ? context.strings.t('shift.covered')
                    : context.strings.t('shift.unsupported'),
                active: isCovered,
                color: isCovered ? ops.accent : ops.warning,
                icon: isCovered ? Icons.verified : Icons.priority_high,
              ),
            ],
          ),
          if (evidences.isNotEmpty) ...[
            const SizedBox(height: 12),
            ...evidences.map(
              (evidence) => Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: _EvidenceStrip(
                  evidence: evidence,
                  fileName: evidence.fileName,
                  isPending: evidence.isPendingSync,
                  subtitle: [
                    if (evidence.isPendingSync)
                      context.strings.t('shift.pending_sync'),
                    '${(evidence.sizeBytes / 1024).toStringAsFixed(1)} KB',
                    if (evidence.uploadedAt != null) evidence.uploadedAt!,
                  ].join(' · '),
                  onPreview: onPreview,
                  onRelink: onRelink,
                ),
              ),
            ),
          ],
          const SizedBox(height: 12),
          Align(
            alignment: Alignment.centerLeft,
            child: TextButton.icon(
              onPressed: onAttach,
              icon: const Icon(Icons.add_link),
              label: Text(isCovered ? 'Adjuntar otra' : 'Cubrir incidencia'),
            ),
          ),
        ],
      ),
    );
  }
}

class _OfflineEvidenceIssueCard extends StatelessWidget {
  const _OfflineEvidenceIssueCard({
    required this.issue,
    required this.onPreview,
    required this.onDiscard,
  });

  final OfflineEvidenceIssue issue;
  final ValueChanged<OfflineEvidenceIssue> onPreview;
  final ValueChanged<OfflineEvidenceIssue> onDiscard;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;
    final isPending = issue.isPendingSync;

    return OperationalSurface(
      padding: const EdgeInsets.all(16),
      backgroundColor:
          isPending ? ops.surfaceAlt : ops.warning.withValues(alpha: 0.08),
      borderColor: isPending ? null : ops.warning.withValues(alpha: 0.34),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      issue.fileName,
                      style: Theme.of(context).textTheme.titleMedium,
                    ),
                    const SizedBox(height: 6),
                    Text(
                      [
                        isPending
                            ? context.strings.t('shift.pending_sync')
                            : 'Descartado por conflicto',
                        if (issue.sizeBytes != null)
                          '${(issue.sizeBytes! / 1024).toStringAsFixed(1)} KB',
                        issue.recordedAt,
                      ].join(' · '),
                      style: Theme.of(context).textTheme.bodyMedium,
                    ),
                    if (issue.message case final message?) ...[
                      const SizedBox(height: 6),
                      Text(
                        message,
                        style: Theme.of(context).textTheme.bodyMedium,
                      ),
                    ],
                  ],
                ),
              ),
              const SizedBox(width: 12),
              StatusBadge(
                label: isPending
                    ? context.strings.t('shift.pending')
                    : context.strings.t('shift.discarded'),
                active: isPending,
                color: isPending ? ops.accent : ops.warning,
                icon: isPending ? Icons.schedule : Icons.warning_amber_rounded,
              ),
            ],
          ),
          const SizedBox(height: 12),
          Align(
            alignment: Alignment.centerLeft,
            child: Wrap(
              spacing: 10,
              runSpacing: 10,
              children: [
                OutlinedButton.icon(
                  onPressed: () => onPreview(issue),
                  icon: const Icon(Icons.visibility_outlined),
                  label: Text(context.strings.t('shift.local_preview')),
                ),
                OutlinedButton.icon(
                  onPressed: () => onDiscard(issue),
                  icon: const Icon(Icons.delete_outline),
                  label: Text(
                    isPending ? 'Descartar pendiente' : 'Limpiar descartado',
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _ShiftError extends StatelessWidget {
  const _ShiftError({
    required this.message,
  });

  final String message;

  @override
  Widget build(BuildContext context) {
    return OperationalHintCard(
      icon: Icons.error_outline,
      color: Theme.of(context).colorScheme.error,
      message: message,
    );
  }
}
