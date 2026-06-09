import 'package:flutter/material.dart';
import 'package:mining_erp_mobile_blueprint/src/core/localization/app_strings.dart';
import 'package:mining_erp_mobile_blueprint/src/core/theme/app_theme.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/api_shift_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/shift_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/catalog_option.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_catalogs.dart';
import 'package:mining_erp_mobile_blueprint/src/shared/widgets/language_toggle_button.dart';
import 'package:mining_erp_mobile_blueprint/src/shared/widgets/operational_panels.dart';

class CreateShiftScreen extends StatefulWidget {
  const CreateShiftScreen({
    required this.repository,
    super.key,
  });

  final ShiftRepository repository;

  @override
  State<CreateShiftScreen> createState() => _CreateShiftScreenState();
}

class _CreateShiftScreenState extends State<CreateShiftScreen> {
  final _formKey = GlobalKey<FormState>();
  final _shiftCodeController = TextEditingController();
  final _supervisorNameController = TextEditingController();
  final _notesController = TextEditingController();
  bool _isLoadingCatalogs = true;
  bool _isSaving = false;
  String? _errorMessage;
  ShiftCatalogs _catalogs = const ShiftCatalogs();
  String? _selectedFrontId;
  String? _selectedCrewCode;

  @override
  void initState() {
    super.initState();
    _loadCatalogs();
  }

  @override
  void dispose() {
    _shiftCodeController.dispose();
    _supervisorNameController.dispose();
    _notesController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final width = MediaQuery.sizeOf(context).width;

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
          const _CreateShiftHero(),
          const SizedBox(height: 16),
          if (_isLoadingCatalogs)
            const OperationalSurface(
              child: Padding(
                padding: EdgeInsets.symmetric(vertical: 36),
                child: Center(child: CircularProgressIndicator()),
              ),
            )
          else
            width > 860
                ? Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Expanded(child: _buildForm()),
                      const SizedBox(width: 16),
                      const SizedBox(
                        width: 280,
                        child: _CreateShiftSupport(),
                      ),
                    ],
                  )
                : Column(
                    children: [
                      _buildForm(),
                      const SizedBox(height: 16),
                      const _CreateShiftSupport(),
                    ],
                  ),
        ],
      ),
    );
  }

  Widget _buildForm() {
    final colors = Theme.of(context).colorScheme;

    return OperationalSurface(
      child: Form(
        key: _formKey,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            SectionEyebrow(context.strings.t('shift.setup')),
            const SizedBox(height: 8),
            Text(
              context.strings.t('shift.base_data'),
              style: Theme.of(context).textTheme.headlineMedium,
            ),
            const SizedBox(height: 8),
            Text(
              context.strings.t('shift.base_data_hint'),
              style: Theme.of(context).textTheme.bodyMedium,
            ),
            const SizedBox(height: 18),
            _buildField(
              _shiftCodeController,
              context.strings.t('shift.code'),
              icon: Icons.confirmation_number_outlined,
            ),
            const SizedBox(height: 12),
            _buildCatalogField(
              label: context.strings.t('shift.front'),
              value: _selectedFrontId,
              options: _catalogs.fronts,
              icon: Icons.landscape_outlined,
              onChanged: (value) => setState(() => _selectedFrontId = value),
            ),
            const SizedBox(height: 12),
            _buildCatalogField(
              label: context.strings.t('shift.crew'),
              value: _selectedCrewCode,
              options: _catalogs.crews,
              icon: Icons.groups_outlined,
              onChanged: (value) => setState(() => _selectedCrewCode = value),
            ),
            const SizedBox(height: 12),
            _buildField(
              _supervisorNameController,
              context.strings.t('shift.supervisor'),
              icon: Icons.badge_outlined,
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _notesController,
              maxLines: 4,
              decoration: InputDecoration(
                labelText: context.strings.t('shift.notes'),
                prefixIcon: const Icon(Icons.sticky_note_2_outlined),
              ),
            ),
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
                    : Text(context.strings.t('shift.save')),
              ),
            ),
          ],
        ),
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
    required String label,
    required String? value,
    required List<CatalogOption> options,
    required IconData icon,
    required ValueChanged<String?> onChanged,
  }) {
    return DropdownButtonFormField<String>(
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

  Future<void> _loadCatalogs() async {
    try {
      final catalogs = await widget.repository.getCatalogs();

      if (!mounted) {
        return;
      }

      setState(() {
        _catalogs = catalogs;
        _selectedFrontId =
            catalogs.fronts.isEmpty ? null : catalogs.fronts.first.code;
        _selectedCrewCode =
            catalogs.crews.isEmpty ? null : catalogs.crews.first.code;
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

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) {
      return;
    }

    setState(() {
      _isSaving = true;
      _errorMessage = null;
    });

    try {
      await widget.repository.create(
        shiftCode: _shiftCodeController.text.trim(),
        frontId: _selectedFrontId!,
        crewName: _selectedCrewCode!,
        supervisorName: _supervisorNameController.text.trim(),
        notes: _notesController.text.trim().isEmpty
            ? null
            : _notesController.text.trim(),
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
  const _CreateShiftHero();

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final ops = context.operationalTheme;

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: ops.hero,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: ops.border),
      ),
      child: Column(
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
            style: theme.textTheme.displaySmall?.copyWith(color: Colors.white),
          ),
          const SizedBox(height: 8),
          Text(
            context.strings.t('shift.entry_hint'),
            style: theme.textTheme.bodyMedium?.copyWith(
              color: Colors.white.withValues(alpha: 0.76),
            ),
          ),
          const SizedBox(height: 16),
          const Row(
            children: [
              Expanded(child: HeroSignal(value: 'FRT', label: 'Frente')),
              SizedBox(width: 10),
              Expanded(child: HeroSignal(value: 'CRW', label: 'Cuadrilla')),
              SizedBox(width: 10),
              Expanded(child: HeroSignal(value: 'SUP', label: 'Supervisor')),
            ],
          ),
        ],
      ),
    );
  }
}

class _CreateShiftSupport extends StatelessWidget {
  const _CreateShiftSupport();

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        OperationalHintCard(
          icon: Icons.offline_bolt_outlined,
          message: AppStrings.of(context).t('shift.offline_hint'),
        ),
        const SizedBox(height: 12),
        OperationalHintCard(
          icon: Icons.rule_folder_outlined,
          message: AppStrings.of(context).t('shift.flutter_hint'),
        ),
      ],
    );
  }
}
