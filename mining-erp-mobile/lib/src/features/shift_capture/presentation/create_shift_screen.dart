import 'package:flutter/material.dart';
import 'package:mining_erp_mobile_blueprint/src/core/localization/app_strings.dart';
import 'package:mining_erp_mobile_blueprint/src/core/theme/app_theme.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/api_shift_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/shift_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/catalog_option.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_catalogs.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_segment_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/shared/widgets/language_toggle_button.dart';
import 'package:mining_erp_mobile_blueprint/src/shared/widgets/operational_panels.dart';

class CreateShiftScreen extends StatefulWidget {
  const CreateShiftScreen({
    required this.repository,
    this.initialSupervisorName,
    super.key,
  });

  final ShiftRepository repository;
  final String? initialSupervisorName;

  @override
  State<CreateShiftScreen> createState() => _CreateShiftScreenState();
}

class _CreateShiftScreenState extends State<CreateShiftScreen> {
  final _formKey = GlobalKey<FormState>();
  final _supervisorNameController = TextEditingController();
  final _notesController = TextEditingController();
  final _previousAdvanceMetersController = TextEditingController();
  final _previousMeasuredVolumeController = TextEditingController();
  final _previousMeasurementCommentsController = TextEditingController();

  bool _isLoadingCatalogs = true;
  bool _isSaving = false;
  String? _errorMessage;
  ShiftCatalogs _catalogs = const ShiftCatalogs();
  List<ShiftSummary> _recentShifts = const [];
  int? _selectedPreviousShiftId;
  String? _selectedPreviousFrontId;
  String? _selectedPreviousCrewCode;
  late final List<_SegmentDraft> _segmentDrafts = [];

  @override
  void initState() {
    super.initState();
    _supervisorNameController.text = widget.initialSupervisorName?.trim() ?? '';
    _loadInitialData();
  }

  @override
  void dispose() {
    _supervisorNameController.dispose();
    _notesController.dispose();
    _previousAdvanceMetersController.dispose();
    _previousMeasuredVolumeController.dispose();
    _previousMeasurementCommentsController.dispose();

    for (final segment in _segmentDrafts) {
      segment.dispose();
    }

    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final width = MediaQuery.sizeOf(context).width;
    final compact = width < 720;

    return Scaffold(
      appBar: AppBar(
        title: Text(context.strings.t('shift.new')),
        actions: const [
          LanguageToggleButton(),
        ],
      ),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 32),
        children: [
          _CreateShiftHero(
              segmentCount: _segmentDrafts.length, compact: compact),
          const SizedBox(height: 16),
          if (_isLoadingCatalogs)
            const OperationalSurface(
              child: Padding(
                padding: EdgeInsets.symmetric(vertical: 36),
                child: Center(child: CircularProgressIndicator()),
              ),
            )
          else
            width > 960
                ? Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Expanded(child: _buildForm()),
                      const SizedBox(width: 16),
                      SizedBox(
                        width: 320,
                        child: _CreateShiftSupport(
                          recentShifts: _recentShifts,
                          selectedPreviousShift: _selectedPreviousShiftSummary,
                        ),
                      ),
                    ],
                  )
                : Column(
                    children: [
                      _buildForm(),
                      if (!compact) ...[
                        const SizedBox(height: 16),
                        _CreateShiftSupport(
                          recentShifts: _recentShifts,
                          selectedPreviousShift: _selectedPreviousShiftSummary,
                          compact: compact,
                        ),
                      ],
                    ],
                  ),
        ],
      ),
    );
  }

  ShiftSummary? get _selectedPreviousShiftSummary {
    if (_selectedPreviousShiftId == null) {
      return null;
    }

    for (final shift in _recentShifts) {
      if (shift.id == _selectedPreviousShiftId) {
        return shift;
      }
    }

    return null;
  }

  Widget _buildForm() {
    final strings = context.strings;
    final colors = Theme.of(context).colorScheme;
    final compact = MediaQuery.sizeOf(context).width < 720;

    return OperationalSurface(
      child: Form(
        key: _formKey,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            SectionEyebrow(strings.t('shift.setup')),
            const SizedBox(height: 8),
            if (!compact) ...[
              OperationalHintCard(
                icon: Icons.confirmation_number_outlined,
                message: strings.t('shift.code_auto_hint'),
              ),
              const SizedBox(height: 16),
            ],
            SectionEyebrow(strings.t('shift.current_step_one')),
            const SizedBox(height: 8),
            _buildField(
              _supervisorNameController,
              strings.t('shift.supervisor'),
              icon: Icons.badge_outlined,
            ),
            const SizedBox(height: 24),
            SectionEyebrow(strings.t('shift.current_step_two')),
            const SizedBox(height: 8),
            _buildSegmentsSection(),
            const SizedBox(height: 20),
            _buildOptionalNotesSection(compact),
            const SizedBox(height: 12),
            _buildPreviousMeasurementSection(compact: compact),
            if (_errorMessage case final message?) ...[
              const SizedBox(height: 16),
              OperationalHintCard(
                icon: Icons.error_outline,
                color: colors.error,
                message: message,
              ),
            ],
            const SizedBox(height: 18),
            SizedBox(
              width: double.infinity,
              child: FilledButton(
                onPressed: _isSaving ? null : _submit,
                child: _isSaving
                    ? const SizedBox.square(
                        dimension: 18,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: Colors.white,
                        ),
                      )
                    : Text(strings.t('shift.start_shift')),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildPreviousMeasurementSection({
    required bool compact,
  }) {
    final strings = context.strings;

    if (compact) {
      return OperationalSurface(
        backgroundColor: context.operationalTheme.surfaceAlt,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            SectionEyebrow(strings.t('shift.current_step_three')),
            const SizedBox(height: 8),
            Theme(
              data: Theme.of(context).copyWith(
                dividerColor: Colors.transparent,
              ),
              child: ExpansionTile(
                tilePadding: EdgeInsets.zero,
                childrenPadding: EdgeInsets.zero,
                title: Text(
                  strings.t('shift.optional_previous'),
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                subtitle: compact
                    ? null
                    : Text(strings.t('shift.optional_previous_hint')),
                children: [
                  const SizedBox(height: 8),
                  DropdownButtonFormField<int?>(
                    key: const Key('previousShiftField'),
                    initialValue: _selectedPreviousShiftId,
                    isExpanded: true,
                    decoration: InputDecoration(
                      labelText: strings.t('shift.previous_shift'),
                      prefixIcon: const Icon(Icons.history_toggle_off_outlined),
                    ),
                    items: [
                      DropdownMenuItem<int>(
                        value: null,
                        child: Text(strings.t('shift.previous_shift_optional')),
                      ),
                      ..._recentShifts.map(
                        (shift) => DropdownMenuItem<int?>(
                          value: shift.id,
                          child: Text(
                            shift.shiftCode,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                      ),
                    ],
                    onChanged: (value) {
                      ShiftSummary? shift;

                      for (final item in _recentShifts) {
                        if (item.id == value) {
                          shift = item;
                          break;
                        }
                      }

                      setState(() {
                        _selectedPreviousShiftId = value;
                        _selectedPreviousFrontId = shift?.frontId;
                        _selectedPreviousCrewCode = shift?.crewName;
                      });
                    },
                  ),
                  if (_selectedPreviousShiftId != null) ...[
                    const SizedBox(height: 12),
                    _buildCatalogField(
                      key: const Key('previousFrontField'),
                      label: strings.t('shift.front'),
                      value: _selectedPreviousFrontId,
                      options: _catalogs.fronts,
                      icon: Icons.landscape_outlined,
                      onChanged: (value) =>
                          setState(() => _selectedPreviousFrontId = value),
                    ),
                    const SizedBox(height: 12),
                    _buildCatalogField(
                      key: const Key('previousCrewField'),
                      label: strings.t('shift.crew'),
                      value: _selectedPreviousCrewCode,
                      options: _catalogs.crews,
                      icon: Icons.groups_outlined,
                      onChanged: (value) =>
                          setState(() => _selectedPreviousCrewCode = value),
                    ),
                    const SizedBox(height: 12),
                    TextFormField(
                      key: const Key('previousAdvanceMetersField'),
                      controller: _previousAdvanceMetersController,
                      keyboardType:
                          const TextInputType.numberWithOptions(decimal: true),
                      decoration: InputDecoration(
                        labelText: strings.t('shift.advance_meters'),
                        prefixIcon: const Icon(Icons.straighten_outlined),
                      ),
                      validator: (value) {
                        if (_selectedPreviousShiftId == null) {
                          return null;
                        }

                        if (value == null || value.trim().isEmpty) {
                          return strings.t('shift.required');
                        }

                        if (double.tryParse(value.trim()) == null) {
                          return strings.t('shift.invalid_number');
                        }

                        return null;
                      },
                    ),
                    const SizedBox(height: 12),
                    TextFormField(
                      key: const Key('previousMeasuredVolumeField'),
                      controller: _previousMeasuredVolumeController,
                      keyboardType:
                          const TextInputType.numberWithOptions(decimal: true),
                      decoration: InputDecoration(
                        labelText: strings.t('shift.measured_volume'),
                        prefixIcon: const Icon(Icons.inventory_2_outlined),
                      ),
                      validator: (value) {
                        if (value == null || value.trim().isEmpty) {
                          return null;
                        }

                        if (double.tryParse(value.trim()) == null) {
                          return strings.t('shift.invalid_number');
                        }

                        return null;
                      },
                    ),
                    const SizedBox(height: 12),
                    TextFormField(
                      controller: _previousMeasurementCommentsController,
                      maxLines: 3,
                      decoration: InputDecoration(
                        labelText: strings.t('shift.measurement_comments'),
                        prefixIcon: const Icon(Icons.comment_bank_outlined),
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ],
        ),
      );
    }

    return OperationalSurface(
      backgroundColor: context.operationalTheme.surfaceAlt,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SectionEyebrow(strings.t('shift.current_step_three')),
          const SizedBox(height: 8),
          Text(
            strings.t('shift.optional_previous'),
            style: Theme.of(context).textTheme.titleLarge,
          ),
          if (!compact) ...[
            const SizedBox(height: 8),
            Text(
              strings.t('shift.optional_previous_hint'),
              style: Theme.of(context).textTheme.bodyMedium,
            ),
          ],
          const SizedBox(height: 16),
          DropdownButtonFormField<int?>(
            key: const Key('previousShiftField'),
            initialValue: _selectedPreviousShiftId,
            isExpanded: true,
            decoration: InputDecoration(
              labelText: strings.t('shift.previous_shift'),
              prefixIcon: const Icon(Icons.history_toggle_off_outlined),
            ),
            items: [
              DropdownMenuItem<int>(
                value: null,
                child: Text(strings.t('shift.previous_shift_optional')),
              ),
              ..._recentShifts.map(
                (shift) => DropdownMenuItem<int?>(
                  value: shift.id,
                  child: Text(
                    '${shift.shiftCode} - ${shift.frontId} - ${shift.crewName}',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ),
            ],
            onChanged: (value) {
              ShiftSummary? shift;

              for (final item in _recentShifts) {
                if (item.id == value) {
                  shift = item;
                  break;
                }
              }

              setState(() {
                _selectedPreviousShiftId = value;
                _selectedPreviousFrontId = shift?.frontId;
                _selectedPreviousCrewCode = shift?.crewName;
              });
            },
          ),
          if (_selectedPreviousShiftId != null) ...[
            const SizedBox(height: 12),
            _buildCatalogField(
              key: const Key('previousFrontField'),
              label: strings.t('shift.front'),
              value: _selectedPreviousFrontId,
              options: _catalogs.fronts,
              icon: Icons.landscape_outlined,
              onChanged: (value) =>
                  setState(() => _selectedPreviousFrontId = value),
            ),
            const SizedBox(height: 12),
            _buildCatalogField(
              key: const Key('previousCrewField'),
              label: strings.t('shift.crew'),
              value: _selectedPreviousCrewCode,
              options: _catalogs.crews,
              icon: Icons.groups_outlined,
              onChanged: (value) =>
                  setState(() => _selectedPreviousCrewCode = value),
            ),
            const SizedBox(height: 12),
            TextFormField(
              key: const Key('previousAdvanceMetersField'),
              controller: _previousAdvanceMetersController,
              keyboardType:
                  const TextInputType.numberWithOptions(decimal: true),
              decoration: InputDecoration(
                labelText: strings.t('shift.advance_meters'),
                prefixIcon: const Icon(Icons.straighten_outlined),
              ),
              validator: (value) {
                if (_selectedPreviousShiftId == null) {
                  return null;
                }

                if (value == null || value.trim().isEmpty) {
                  return strings.t('shift.required');
                }

                if (double.tryParse(value.trim()) == null) {
                  return strings.t('shift.invalid_number');
                }

                return null;
              },
            ),
            const SizedBox(height: 12),
            TextFormField(
              key: const Key('previousMeasuredVolumeField'),
              controller: _previousMeasuredVolumeController,
              keyboardType:
                  const TextInputType.numberWithOptions(decimal: true),
              decoration: InputDecoration(
                labelText: strings.t('shift.measured_volume'),
                prefixIcon: const Icon(Icons.inventory_2_outlined),
              ),
              validator: (value) {
                if (value == null || value.trim().isEmpty) {
                  return null;
                }

                if (double.tryParse(value.trim()) == null) {
                  return strings.t('shift.invalid_number');
                }

                return null;
              },
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _previousMeasurementCommentsController,
              maxLines: 3,
              decoration: InputDecoration(
                labelText: strings.t('shift.measurement_comments'),
                prefixIcon: const Icon(Icons.comment_bank_outlined),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildSegmentsSection() {
    final strings = context.strings;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              strings.t('shift.current_operation_title'),
              style: Theme.of(context).textTheme.titleLarge,
            ),
            const SizedBox(height: 12),
            Align(
              alignment: Alignment.centerRight,
              child: FilledButton.tonalIcon(
                onPressed: _addSegment,
                icon: const Icon(Icons.add),
                label: Text(strings.t('shift.add_segment')),
              ),
            ),
          ],
        ),
        const SizedBox(height: 16),
        for (var index = 0; index < _segmentDrafts.length; index++) ...[
          _SegmentCard(
            index: index,
            draft: _segmentDrafts[index],
            fronts: _catalogs.fronts,
            crews: _catalogs.crews,
            onRemove:
                _segmentDrafts.length == 1 ? null : () => _removeSegment(index),
          ),
          if (index < _segmentDrafts.length - 1) const SizedBox(height: 12),
        ],
      ],
    );
  }

  Widget _buildOptionalNotesSection(bool compact) {
    if (compact) {
      return OperationalSurface(
        backgroundColor: context.operationalTheme.surfaceAlt,
        child: Theme(
          data: Theme.of(context).copyWith(
            dividerColor: Colors.transparent,
          ),
          child: ExpansionTile(
            tilePadding: EdgeInsets.zero,
            childrenPadding: EdgeInsets.zero,
            title: Text(
              context.strings.t('shift.optional_notes'),
              style: Theme.of(context).textTheme.titleMedium,
            ),
            subtitle: Text(context.strings.t('shift.optional_notes_hint')),
            children: [
              const SizedBox(height: 12),
              TextFormField(
                controller: _notesController,
                maxLines: 3,
                decoration: InputDecoration(
                  labelText: context.strings.t('shift.notes'),
                  prefixIcon: const Icon(Icons.sticky_note_2_outlined),
                ),
              ),
            ],
          ),
        ),
      );
    }

    return OperationalSurface(
      backgroundColor: context.operationalTheme.surfaceAlt,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            context.strings.t('shift.optional_notes'),
            style: Theme.of(context).textTheme.titleMedium,
          ),
          if (!compact) ...[
            const SizedBox(height: 8),
            Text(
              context.strings.t('shift.optional_notes_hint'),
              style: Theme.of(context).textTheme.bodyMedium,
            ),
          ],
          const SizedBox(height: 12),
          TextFormField(
            controller: _notesController,
            maxLines: 3,
            decoration: InputDecoration(
              labelText: context.strings.t('shift.notes'),
              prefixIcon: const Icon(Icons.sticky_note_2_outlined),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildField(
    TextEditingController controller,
    String label, {
    required IconData icon,
  }) {
    return TextFormField(
      controller: controller,
      decoration: InputDecoration(
        labelText: label,
        prefixIcon: Icon(icon),
      ),
      validator: (value) {
        if (value == null || value.trim().isEmpty) {
          return context.strings.t('shift.required');
        }

        return null;
      },
    );
  }

  Widget _buildCatalogField({
    Key? key,
    required String label,
    required String? value,
    required List<CatalogOption> options,
    required IconData icon,
    required ValueChanged<String?> onChanged,
  }) {
    return DropdownButtonFormField<String>(
      key: key,
      initialValue: value,
      isExpanded: true,
      decoration: InputDecoration(
        labelText: label,
        prefixIcon: Icon(icon),
      ),
      selectedItemBuilder: (context) => options
          .map(
            (option) => Text(
              '${option.label} (${option.code})',
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          )
          .toList(),
      items: options
          .map(
            (option) => DropdownMenuItem<String>(
              value: option.code,
              child: Text(
                '${option.label} (${option.code})',
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ),
          )
          .toList(),
      onChanged: onChanged,
      validator: (selected) {
        if (selected == null || selected.isEmpty) {
          return context.strings.t('shift.select_option');
        }

        return null;
      },
    );
  }

  Future<void> _loadInitialData() async {
    try {
      final catalogs = await widget.repository.getCatalogs();
      final shifts = await widget.repository.list();

      if (!mounted) {
        return;
      }

      setState(() {
        _catalogs = catalogs;
        _recentShifts = shifts;
        if (_segmentDrafts.isEmpty) {
          _segmentDrafts.add(
            _SegmentDraft(
              frontId:
                  catalogs.fronts.isEmpty ? null : catalogs.fronts.first.code,
              crewCode:
                  catalogs.crews.isEmpty ? null : catalogs.crews.first.code,
            ),
          );
        }
      });
    } on ShiftApiException catch (error) {
      setState(() {
        _errorMessage = error.message;
      });
    } finally {
      if (mounted) {
        setState(() {
          _isLoadingCatalogs = false;
        });
      }
    }
  }

  void _addSegment() {
    final previous = _segmentDrafts.isEmpty ? null : _segmentDrafts.last;

    setState(() {
      _segmentDrafts.add(
        _SegmentDraft(
          frontId: previous?.frontId ??
              (_catalogs.fronts.isEmpty ? null : _catalogs.fronts.first.code),
          crewCode: previous?.crewCode ??
              (_catalogs.crews.isEmpty ? null : _catalogs.crews.first.code),
        ),
      );
    });
  }

  void _removeSegment(int index) {
    setState(() {
      final draft = _segmentDrafts.removeAt(index);
      draft.dispose();
    });
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) {
      return;
    }

    final segmentErrors = _segmentDrafts.any(
      (draft) => draft.frontId == null || draft.crewCode == null,
    );

    if (segmentErrors) {
      setState(() {
        _errorMessage = context.strings.t('shift.segment_required');
      });
      return;
    }

    final previousAdvanceMeters =
        double.tryParse(_previousAdvanceMetersController.text.trim());
    final previousMeasuredVolume =
        double.tryParse(_previousMeasuredVolumeController.text.trim());

    setState(() {
      _isSaving = true;
      _errorMessage = null;
    });

    try {
      await widget.repository.startOperationalShift(
        supervisorName: _supervisorNameController.text.trim(),
        notes: _notesController.text.trim().isEmpty
            ? null
            : _notesController.text.trim(),
        segments: [
          for (var index = 0; index < _segmentDrafts.length; index++)
            ShiftSegmentSummary(
              id: null,
              sequence: index + 1,
              frontId: _segmentDrafts[index].frontId!,
              crewCode: _segmentDrafts[index].crewCode!,
              notes: _segmentDrafts[index].notesController.text.trim().isEmpty
                  ? null
                  : _segmentDrafts[index].notesController.text.trim(),
            ),
        ],
        previousShiftId: _selectedPreviousShiftId,
        previousFrontId:
            _selectedPreviousShiftId == null ? null : _selectedPreviousFrontId,
        previousCrewCode:
            _selectedPreviousShiftId == null ? null : _selectedPreviousCrewCode,
        previousAdvanceMeters:
            _selectedPreviousShiftId == null ? null : previousAdvanceMeters,
        previousMeasuredVolume:
            _selectedPreviousShiftId == null ? null : previousMeasuredVolume,
        previousMeasurementComments: _selectedPreviousShiftId == null
            ? null
            : _previousMeasurementCommentsController.text.trim().isEmpty
                ? null
                : _previousMeasurementCommentsController.text.trim(),
      );

      if (!mounted) {
        return;
      }

      Navigator.of(context).pop(true);
    } on ShiftApiException catch (error) {
      if (!mounted) {
        return;
      }

      setState(() {
        _errorMessage = error.message;
      });
    } finally {
      if (mounted) {
        setState(() {
          _isSaving = false;
        });
      }
    }
  }
}

class _CreateShiftHero extends StatelessWidget {
  const _CreateShiftHero({
    required this.segmentCount,
    required this.compact,
  });

  final int segmentCount;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final ops = context.operationalTheme;

    return Container(
      padding: EdgeInsets.all(compact ? 12 : 16),
      decoration: BoxDecoration(
        color: ops.hero,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: ops.border),
      ),
      child: compact
          ? Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      StatusBadge(
                        label: context.strings.t('shift.entry_badge'),
                        active: true,
                        icon: Icons.add_task,
                      ),
                      const SizedBox(height: 10),
                      Text(
                        context.strings.t('shift.entry_title'),
                        style: theme.textTheme.headlineSmall?.copyWith(
                          color: Colors.white,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 12),
                StatusBadge(
                  label:
                      '$segmentCount ${context.strings.t('shift.active_fronts_label')}',
                  active: true,
                  color: ops.accentStrong,
                  icon: Icons.alt_route,
                ),
              ],
            )
          : Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                StatusBadge(
                  label: context.strings.t('shift.entry_badge'),
                  active: true,
                  icon: Icons.add_task,
                ),
                const SizedBox(height: 16),
                Text(
                  context.strings.t('shift.entry_title'),
                  style: theme.textTheme.displaySmall?.copyWith(
                    color: Colors.white,
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  context.strings.t('shift.entry_hint'),
                  style: theme.textTheme.bodyMedium?.copyWith(
                    color: Colors.white.withValues(alpha: 0.76),
                  ),
                ),
                const SizedBox(height: 16),
                Row(
                  children: [
                    Expanded(
                      child: HeroSignal(
                        value: '$segmentCount',
                        label: context.strings.t('shift.active_fronts_label'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: HeroSignal(
                        value: 'MED',
                        label: context.strings
                            .t('shift.previous_measurement_short'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: HeroSignal(
                        value: 'SUP',
                        label: context.strings.t('shift.supervisor'),
                      ),
                    ),
                  ],
                ),
              ],
            ),
    );
  }
}

class _CreateShiftSupport extends StatelessWidget {
  const _CreateShiftSupport({
    required this.recentShifts,
    required this.selectedPreviousShift,
    this.compact = false,
  });

  final List<ShiftSummary> recentShifts;
  final ShiftSummary? selectedPreviousShift;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        if (!compact) ...[
          OperationalHintCard(
            icon: Icons.offline_bolt_outlined,
            message: AppStrings.of(context).t('shift.offline_hint'),
          ),
          const SizedBox(height: 12),
          OperationalHintCard(
            icon: Icons.rule_folder_outlined,
            message: AppStrings.of(context).t('shift.flutter_hint'),
          ),
          const SizedBox(height: 12),
        ],
        OperationalSurface(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              SectionEyebrow(AppStrings.of(context).t('shift.context_badge')),
              const SizedBox(height: 8),
              Text(
                AppStrings.of(context).t('shift.context_title'),
                style: Theme.of(context).textTheme.titleLarge,
              ),
              const SizedBox(height: 12),
              Text(
                selectedPreviousShift == null
                    ? AppStrings.of(context).t('shift.context_no_previous')
                    : '${selectedPreviousShift!.shiftCode} - ${selectedPreviousShift!.frontId} - ${selectedPreviousShift!.crewName}',
                style: Theme.of(context).textTheme.bodyMedium,
              ),
              const SizedBox(height: 12),
              Text(
                AppStrings.of(context)
                    .t('shift.context_recent_count')
                    .replaceFirst('{count}', '${recentShifts.length}'),
                style: Theme.of(context).textTheme.bodySmall,
              ),
            ],
          ),
        ),
      ],
    );
  }
}

class _SegmentCard extends StatelessWidget {
  const _SegmentCard({
    required this.index,
    required this.draft,
    required this.fronts,
    required this.crews,
    required this.onRemove,
  });

  final int index;
  final _SegmentDraft draft;
  final List<CatalogOption> fronts;
  final List<CatalogOption> crews;
  final VoidCallback? onRemove;

  @override
  Widget build(BuildContext context) {
    return OperationalSurface(
      backgroundColor: context.operationalTheme.surfaceAlt,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  context.strings
                      .t('shift.segment_title')
                      .replaceFirst('{number}', '${index + 1}'),
                  style: Theme.of(context).textTheme.titleMedium,
                ),
              ),
              if (onRemove != null)
                IconButton(
                  onPressed: onRemove,
                  tooltip: context.strings.t('shift.remove_segment'),
                  icon: const Icon(Icons.delete_outline),
                ),
            ],
          ),
          const SizedBox(height: 12),
          DropdownButtonFormField<String>(
            key: Key('segmentFrontField_$index'),
            initialValue: draft.frontId,
            isExpanded: true,
            decoration: InputDecoration(
              labelText: context.strings.t('shift.front'),
              prefixIcon: const Icon(Icons.landscape_outlined),
            ),
            items: fronts
                .map(
                  (option) => DropdownMenuItem<String>(
                    value: option.code,
                    child: Text('${option.label} (${option.code})'),
                  ),
                )
                .toList(),
            onChanged: (value) => draft.frontId = value,
            validator: (value) {
              if (value == null || value.isEmpty) {
                return context.strings.t('shift.select_option');
              }

              return null;
            },
          ),
          const SizedBox(height: 12),
          DropdownButtonFormField<String>(
            key: Key('segmentCrewField_$index'),
            initialValue: draft.crewCode,
            isExpanded: true,
            decoration: InputDecoration(
              labelText: context.strings.t('shift.crew'),
              prefixIcon: const Icon(Icons.groups_outlined),
            ),
            items: crews
                .map(
                  (option) => DropdownMenuItem<String>(
                    value: option.code,
                    child: Text('${option.label} (${option.code})'),
                  ),
                )
                .toList(),
            onChanged: (value) => draft.crewCode = value,
            validator: (value) {
              if (value == null || value.isEmpty) {
                return context.strings.t('shift.select_option');
              }

              return null;
            },
          ),
          const SizedBox(height: 12),
          TextFormField(
            key: Key('segmentNotesField_$index'),
            controller: draft.notesController,
            maxLines: 2,
            decoration: InputDecoration(
              labelText: context.strings.t('shift.segment_notes'),
              prefixIcon: const Icon(Icons.notes_outlined),
            ),
          ),
        ],
      ),
    );
  }
}

final class _SegmentDraft {
  _SegmentDraft({
    required this.frontId,
    required this.crewCode,
    TextEditingController? notesController,
  }) : notesController = notesController ?? TextEditingController();

  String? frontId;
  String? crewCode;
  final TextEditingController notesController;

  void dispose() {
    notesController.dispose();
  }
}
