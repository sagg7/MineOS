import 'dart:io';
import 'dart:typed_data';

import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:path_provider/path_provider.dart';
import 'package:mining_erp_mobile_blueprint/src/core/localization/app_strings.dart';
import 'package:mining_erp_mobile_blueprint/src/core/theme/app_theme.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/application/shift_detail_controller.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/shift_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/catalog_option.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/offline_evidence_issue.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_evidence.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_incident.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_production.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_sync_conflict.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_validation.dart';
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
          floatingActionButton: shift == null
              ? null
              : Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: [
                    FloatingActionButton.extended(
                      heroTag: 'shift-production',
                      onPressed:
                          _controller.isLoading ? null : _showProductionDialog,
                      icon: const Icon(Icons.bar_chart),
                      label: Text(context.strings.t('shift.production')),
                    ),
                    const SizedBox(height: 12),
                    FloatingActionButton.extended(
                      heroTag: 'shift-evidence',
                      onPressed:
                          _controller.isLoading ? null : _pickEvidenceFile,
                      icon: const Icon(Icons.attach_file),
                      label: Text(context.strings.t('shift.evidence')),
                    ),
                    const SizedBox(height: 12),
                    FloatingActionButton.extended(
                      heroTag: 'shift-incident',
                      onPressed:
                          _controller.isLoading ? null : _showIncidentDialog,
                      icon: const Icon(Icons.report),
                      label: Text(context.strings.t('shift.incident')),
                    ),
                  ],
                ),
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
                ..._buildShiftContent(context, value),
            ],
          ),
        );
      },
    );
  }

  List<Widget> _buildShiftContent(BuildContext context, ShiftSummary shift) {
    final isClosed = shift.status == 'closed';
    final conflicts = _controller.syncStatus.recentConflicts
        .where((item) => item.shiftId == shift.id)
        .toList();
    final offlineEvidenceIssues = _controller.offlineEvidenceIssues;

    return [
      _ShiftHero(
        shift: shift,
        isClosed: isClosed,
      ),
      const SizedBox(height: 18),
      _ShiftMetricBand(shift: shift),
      const SizedBox(height: 18),
      if (shift.notes case final notes?) ...[
        _SectionPanel(
          title: 'Bitacora del turno',
          subtitle: 'Observaciones dejadas por supervision o captura.',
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
                  ? 'El cierre ya quedo registrado con trazabilidad.'
                  : 'Cierra el turno cuando la captura, incidencias y evidencias queden listas.',
              style: Theme.of(context).textTheme.bodyMedium,
            ),
            const SizedBox(height: 14),
            FilledButton(
              onPressed: _controller.isLoading || isClosed ? null : _closeShift,
              child: Text(isClosed ? 'Cerrado' : 'Cerrar turno'),
            ),
          ],
        ),
      ),
      const SizedBox(height: 18),
      _SectionPanel(
        title: 'Validacion',
        subtitle: 'Decision persistida y cierre de conciliacion del turno.',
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
                  label: const Text('Revisar validacion'),
                ),
              ),
            ],
          ],
        ),
      ),
      const SizedBox(height: 18),
      _SectionPanel(
        title: 'Produccion',
        subtitle: 'Volumen, avance u horas ligadas a este turno.',
        child: shift.productions.isEmpty
            ? const _SectionEmpty(
                message: 'No hay produccion registrada.',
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
        title: 'Incidencias',
        subtitle: 'Eventos operativos y banderas sensibles del turno.',
        child: shift.incidents.isEmpty
            ? const _SectionEmpty(
                message: 'No hay incidencias registradas.',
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
        title: 'Evidencias',
        subtitle:
            'Cobertura por incidencia, adjuntos generales y pendientes offline.',
        child: _EvidenceCoveragePanel(
          incidents: shift.incidents,
          evidences: shift.evidences,
          offlineIssues: offlineEvidenceIssues,
          categoryLabel: _categoryLabel,
          onAttach: (incidentId) => _pickEvidenceFile(
            preferredIncidentId: incidentId,
          ),
          onPreview: _handleEvidencePreview,
          onPreviewOffline: _handleOfflineEvidencePreview,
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
      return 'Sin produccion';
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
          title: const Text('Revisar validacion'),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                DropdownButtonFormField<String>(
                  initialValue: selectedDecision,
                  decoration: const InputDecoration(labelText: 'Decision'),
                  items: const [
                    DropdownMenuItem(
                        value: 'pending', child: Text('Pendiente')),
                    DropdownMenuItem(
                        value: 'approved', child: Text('Aprobada')),
                    DropdownMenuItem(value: 'rework', child: Text('Retrabajo')),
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
                  decoration: const InputDecoration(labelText: 'Notas'),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(context).pop(false),
              child: const Text('Cancelar'),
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
              child: const Text('Guardar'),
            ),
          ],
        ),
      ),
    );

    notesController.dispose();

    if (saved == true && mounted) {
      _showMessage('Validacion actualizada.');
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
          title: const Text('Registrar produccion'),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                DropdownButtonFormField<String>(
                  initialValue: selectedMetric,
                  decoration:
                      const InputDecoration(labelText: 'Tipo de produccion'),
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
                  decoration: const InputDecoration(labelText: 'Cantidad'),
                ),
                const SizedBox(height: 12),
                DropdownButtonFormField<String>(
                  initialValue: selectedUnit,
                  decoration: const InputDecoration(labelText: 'Unidad'),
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
                  decoration: const InputDecoration(labelText: 'Notas'),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(context).pop(false),
              child: const Text('Cancelar'),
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
              child: const Text('Guardar'),
            ),
          ],
        ),
      ),
    );

    quantityController.dispose();
    notesController.dispose();

    if (created == true && mounted) {
      _showMessage('Produccion registrada.');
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
              title: const Text('Nueva incidencia'),
              content: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  DropdownButtonFormField<String>(
                    initialValue: selectedCategory?.code,
                    decoration: const InputDecoration(labelText: 'Categoria'),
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
                    decoration: const InputDecoration(labelText: 'Descripcion'),
                  ),
                  const SizedBox(height: 12),
                  SwitchListTile(
                    value: isSensitive,
                    onChanged: (value) =>
                        setDialogState(() => isSensitive = value),
                    title: const Text('Sensitiva'),
                  ),
                ],
              ),
              actions: [
                TextButton(
                  onPressed: () => Navigator.of(context).pop(false),
                  child: const Text('Cancelar'),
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
                  child: const Text('Guardar'),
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
        const SnackBar(content: Text('Incidencia registrada.')),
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
      _showMessage('Evidencia cargada.');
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
            decoration: const InputDecoration(labelText: 'Incidencia'),
            items: [
              const DropdownMenuItem<String>(
                value: 'none',
                child: Text('Sin incidencia'),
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
              child: const Text('Cancelar'),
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

  void _showMessage(String message) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(message)),
    );
  }

  Future<void> _showEvidenceRelinkDialog(ShiftEvidence evidence) async {
    final incidentId = await _showEvidenceIncidentDialog(
      initialIncidentId: evidence.shiftIncidentId,
      title: 'Re-vincular evidencia',
      confirmLabel: 'Guardar',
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
            : 'Evidencia re-vinculada.',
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

    final directory = await getTemporaryDirectory();
    final file = File('${directory.path}/${downloaded.fileName}');
    await file.writeAsBytes(downloaded.bytes, flush: true);

    if (!mounted) {
      return;
    }

    _showMessage('Evidencia descargada en ${file.path}');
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
          'Revisa el turno actual y recaptura manualmente la operacion descartada.',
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
                ? 'Sin operaciones pendientes'
                : '$pendingOperations operaciones pendientes',
            style: Theme.of(context).textTheme.titleMedium,
          ),
          const SizedBox(height: 6),
          Text(
            lastSyncAt == null
                ? 'Aun no hay un sync exitoso registrado.'
                : 'Ultimo sync exitoso: $lastSyncAt',
            style: Theme.of(context).textTheme.bodyMedium,
          ),
          const SizedBox(height: 12),
          FilledButton.icon(
            onPressed: onSync,
            icon: Icon(isSyncing ? Icons.sync : Icons.cloud_sync),
            label: const Text('Sincronizar'),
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
            'Estos cambios offline ya no coincidieron con el turno vigente en servidor. Revisa el contexto actual y relanza solo lo que siga aplicando.',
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

class _ShiftHero extends StatelessWidget {
  const _ShiftHero({
    required this.shift,
    required this.isClosed,
  });

  final ShiftSummary shift;
  final bool isClosed;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;

    return Container(
      padding: const EdgeInsets.all(18),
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
          const SizedBox(height: 18),
          Text(
            'Frente ${shift.frontId}',
            style: Theme.of(context).textTheme.displaySmall?.copyWith(
                  color: Colors.white,
                ),
          ),
          const SizedBox(height: 8),
          Text(
            '${shift.crewName} · ${shift.supervisorName}',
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

class _ShiftMetricBand extends StatelessWidget {
  const _ShiftMetricBand({
    required this.shift,
  });

  final ShiftSummary shift;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;

    return Row(
      children: [
        Expanded(
          child: _ShiftMetricTile(
            value: '${shift.productions.length}',
            label: 'Produccion',
            surface: ops.surfaceAlt,
            tone: Theme.of(context).colorScheme.onSurface,
          ),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: _ShiftMetricTile(
            value: '${shift.incidents.length}',
            label: 'Incidencias',
            surface: ops.surfaceAlt,
            tone: shift.incidents.isEmpty ? ops.accent : ops.warning,
          ),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: _ShiftMetricTile(
            value: '${shift.evidences.length}',
            label: 'Evidencias',
            surface: ops.surfaceAlt,
            tone: ops.accent,
          ),
        ),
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
  });

  final String title;
  final String subtitle;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    return OperationalSurface(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SectionEyebrow(title),
          const SizedBox(height: 8),
          Text(title, style: Theme.of(context).textTheme.titleLarge),
          const SizedBox(height: 6),
          Text(subtitle, style: Theme.of(context).textTheme.bodyMedium),
          const SizedBox(height: 18),
          child,
        ],
      ),
    );
  }
}

class _SectionEmpty extends StatelessWidget {
  const _SectionEmpty({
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
                label: Text(isPending ? 'Pendiente' : 'Preview / descargar'),
              ),
              TextButton.icon(
                onPressed: () => onRelink(evidence),
                icon: const Icon(Icons.link),
                label: const Text('Re-vincular'),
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
    required this.categoryLabel,
    required this.onAttach,
    required this.onPreview,
    required this.onPreviewOffline,
    required this.onRelink,
  });

  final List<ShiftIncident> incidents;
  final List<ShiftEvidence> evidences;
  final List<OfflineEvidenceIssue> offlineIssues;
  final String Function(String category) categoryLabel;
  final ValueChanged<int?> onAttach;
  final ValueChanged<ShiftEvidence> onPreview;
  final ValueChanged<OfflineEvidenceIssue> onPreviewOffline;
  final ValueChanged<ShiftEvidence> onRelink;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;
    final generalEvidence =
        evidences.where((item) => item.shiftIncidentId == null).toList();
    final pendingCount = evidences.where((item) => item.isPendingSync).length;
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
                              ? 'Sin incidencias por cubrir'
                              : '${coveredIncidentIds.length}/${incidents.length} incidencias cubiertas',
                          style: Theme.of(context).textTheme.titleMedium,
                        ),
                        const SizedBox(height: 6),
                        Text(
                          pendingCount == 0
                              ? 'No hay adjuntos pendientes en este turno.'
                              : '$pendingCount adjuntos siguen pendientes de sincronizar.',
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
                label: const Text('Adjuntar evidencia general'),
              ),
            ],
          ),
        ),
        if (offlineIssues.isNotEmpty) ...[
          const SizedBox(height: 14),
          SectionEyebrow('Adjuntos offline'),
          const SizedBox(height: 10),
          ...offlineIssues.map(
            (issue) => Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: _OfflineEvidenceIssueCard(
                issue: issue,
                onPreview: onPreviewOffline,
              ),
            ),
          ),
        ],
        const SizedBox(height: 14),
        SectionEyebrow('Cobertura por incidencia'),
        const SizedBox(height: 10),
        if (incidents.isEmpty)
          const _SectionEmpty(
            message:
                'No hay incidencias abiertas; puedes dejar evidencia general del turno.',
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
          const _SectionEmpty(
            message: 'No hay evidencia general adjunta.',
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
                  if (evidence.isPendingSync) 'Pendiente de sincronizar',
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
                label: isCovered ? 'Cubierta' : 'Sin soporte',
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
                    if (evidence.isPendingSync) 'Pendiente de sincronizar',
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
  });

  final OfflineEvidenceIssue issue;
  final ValueChanged<OfflineEvidenceIssue> onPreview;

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
                            ? 'Pendiente de sincronizar'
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
                label: isPending ? 'Pendiente' : 'Descartado',
                active: isPending,
                color: isPending ? ops.accent : ops.warning,
                icon: isPending ? Icons.schedule : Icons.warning_amber_rounded,
              ),
            ],
          ),
          const SizedBox(height: 12),
          Align(
            alignment: Alignment.centerLeft,
            child: OutlinedButton.icon(
              onPressed: () => onPreview(issue),
              icon: const Icon(Icons.visibility_outlined),
              label: const Text('Preview local'),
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
