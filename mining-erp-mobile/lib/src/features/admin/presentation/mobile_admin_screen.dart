import 'package:flutter/material.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/domain/auth_session.dart';
import 'package:mining_erp_mobile_blueprint/src/core/localization/app_strings.dart';
import 'package:mining_erp_mobile_blueprint/src/core/theme/app_theme.dart';
import 'package:mining_erp_mobile_blueprint/src/features/admin/data/admin_catalog_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/admin/data/api_admin_catalog_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/shift_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/catalog_option.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_catalogs.dart';
import 'package:mining_erp_mobile_blueprint/src/shared/widgets/language_toggle_button.dart';
import 'package:mining_erp_mobile_blueprint/src/shared/widgets/operational_panels.dart';

class MobileAdminScreen extends StatefulWidget {
  const MobileAdminScreen({
    required this.repository,
    required this.session,
    this.adminRepository,
    super.key,
  });

  final ShiftRepository repository;
  final AuthSession session;
  final AdminCatalogRepository? adminRepository;

  @override
  State<MobileAdminScreen> createState() => _MobileAdminScreenState();
}

class _MobileAdminScreenState extends State<MobileAdminScreen> {
  bool _isLoading = true;
  bool _isSaving = false;
  String? _errorMessage;
  ShiftCatalogs _catalogs = const ShiftCatalogs();

  bool get _canManageCatalogs =>
      widget.session.permissions.contains('operations.catalogs.manage');

  AdminCatalogRepository get _adminRepository =>
      widget.adminRepository ??
      ApiAdminCatalogRepository(token: widget.session.token);

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final catalogs = await widget.repository.getCatalogs();
      if (!mounted) {
        return;
      }
      setState(() {
        _catalogs = catalogs;
      });
    } catch (error) {
      if (!mounted) {
        return;
      }
      setState(() {
        _errorMessage = error.toString();
      });
    } finally {
      if (mounted) {
        setState(() {
          _isLoading = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final compact = MediaQuery.sizeOf(context).width < 600;
    final sensitiveCategories = _catalogs.incidentCategories
        .where((item) => item.isSensitiveDefault)
        .length;

    return Scaffold(
      appBar: AppBar(
        title: Text(context.strings.t('admin.title')),
        actions: [
          const LanguageToggleButton(),
          IconButton(
            tooltip: context.strings.t('admin.refresh'),
            onPressed: _isLoading ? null : _load,
            icon: const Icon(Icons.refresh),
          ),
        ],
      ),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 32),
        children: [
          _AdminHero(
            session: widget.session,
            catalogCount: _catalogs.fronts.length +
                _catalogs.crews.length +
                _catalogs.incidentCategories.length,
            isLoading: _isLoading,
            canManageCatalogs: _canManageCatalogs,
            compact: compact,
          ),
          const SizedBox(height: 16),
          if (_errorMessage case final message?) ...[
            Semantics(
              liveRegion: true,
              label: context.strings
                  .t('admin.error')
                  .replaceAll('{message}', message),
              child: OperationalHintCard(
                icon: Icons.warning_amber_rounded,
                color: context.operationalTheme.danger,
                message: message,
              ),
            ),
            const SizedBox(height: 16),
          ],
          if (!compact)
            GridView.count(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              crossAxisCount: 2,
              mainAxisSpacing: 12,
              crossAxisSpacing: 12,
              childAspectRatio: 1.22,
              children: [
                TelemetryTile(
                  label: context.strings.t('admin.fronts'),
                  value: '${_catalogs.fronts.length}',
                  statusLabel: context.strings.t('admin.catalog'),
                ),
                TelemetryTile(
                  label: context.strings.t('admin.crews'),
                  value: '${_catalogs.crews.length}',
                  statusLabel: context.strings.t('admin.catalog'),
                ),
                TelemetryTile(
                  label: context.strings.t('admin.incidents'),
                  value: '${_catalogs.incidentCategories.length}',
                  statusLabel: '$sensitiveCategories sensibles',
                ),
                TelemetryTile(
                  label: context.strings.t('admin.permissions'),
                  value: '${widget.session.permissions.length}',
                  statusLabel: context.strings.t('admin.current_session'),
                ),
              ],
            ),
          if (!compact) const SizedBox(height: 20),
          if (!compact) ...[
            _SessionAccessPanel(session: widget.session),
            const SizedBox(height: 16),
          ],
          _CatalogPanel(
            title: context.strings.t('admin.operational_fronts'),
            emptyMessage: context.strings.t('admin.no_fronts'),
            options: _catalogs.fronts,
            canManage: _canManageCatalogs && !_isSaving,
            onCreate: () => _openCatalogEditor(
              kind: AdminCatalogKind.front,
              title: context.strings.t('admin.new_front'),
            ),
            onEdit: (option) => _openCatalogEditor(
              kind: AdminCatalogKind.front,
              title: context.strings.t('admin.edit_front'),
              option: option,
            ),
            onDelete: (option) => _deleteCatalogOption(
              kind: AdminCatalogKind.front,
              option: option,
            ),
          ),
          const SizedBox(height: 16),
          _CatalogPanel(
            title: context.strings.t('admin.crews'),
            emptyMessage: context.strings.t('admin.no_crews'),
            options: _catalogs.crews,
            canManage: _canManageCatalogs && !_isSaving,
            onCreate: () => _openCatalogEditor(
              kind: AdminCatalogKind.crew,
              title: context.strings.t('admin.new_crew'),
            ),
            onEdit: (option) => _openCatalogEditor(
              kind: AdminCatalogKind.crew,
              title: context.strings.t('admin.edit_crew'),
              option: option,
            ),
            onDelete: (option) => _deleteCatalogOption(
              kind: AdminCatalogKind.crew,
              option: option,
            ),
          ),
          const SizedBox(height: 16),
          _CatalogPanel(
            title: context.strings.t('admin.incident_categories'),
            emptyMessage: context.strings.t('admin.no_categories'),
            options: _catalogs.incidentCategories,
            canManage: _canManageCatalogs && !_isSaving,
            showSensitivity: true,
            onCreate: () => _openCatalogEditor(
              kind: AdminCatalogKind.incidentCategory,
              title: context.strings.t('admin.new_category'),
            ),
            onEdit: (option) => _openCatalogEditor(
              kind: AdminCatalogKind.incidentCategory,
              title: context.strings.t('admin.edit_category'),
              option: option,
            ),
            onDelete: (option) => _deleteCatalogOption(
              kind: AdminCatalogKind.incidentCategory,
              option: option,
            ),
          ),
          if (_isLoading || _isSaving) ...[
            const SizedBox(height: 24),
            const Center(child: CircularProgressIndicator()),
          ],
        ],
      ),
    );
  }

  Future<void> _openCatalogEditor({
    required AdminCatalogKind kind,
    required String title,
    CatalogOption? option,
  }) async {
    final result = await showDialog<CatalogOption>(
      context: context,
      builder: (context) => _CatalogEditorDialog(
        title: title,
        kind: kind,
        option: option,
      ),
    );

    if (result == null) {
      return;
    }

    await _saveCatalogOption(
      kind: kind,
      currentCode: option?.code,
      option: result,
    );
  }

  Future<void> _saveCatalogOption({
    required AdminCatalogKind kind,
    required String? currentCode,
    required CatalogOption option,
  }) async {
    setState(() {
      _isSaving = true;
      _errorMessage = null;
    });

    try {
      if (currentCode == null) {
        await _adminRepository.createCatalogOption(kind: kind, option: option);
      } else {
        await _adminRepository.updateCatalogOption(
          kind: kind,
          currentCode: currentCode,
          option: option,
        );
      }
      await _load();
    } catch (error) {
      if (!mounted) {
        return;
      }
      setState(() {
        _errorMessage = error.toString();
      });
    } finally {
      if (mounted) {
        setState(() {
          _isSaving = false;
        });
      }
    }
  }

  Future<void> _deleteCatalogOption({
    required AdminCatalogKind kind,
    required CatalogOption option,
  }) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(context.strings
            .t('admin.delete_title')
            .replaceAll('{code}', option.code)),
        content: Text(
          context.strings.t('admin.delete_warning'),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(context).pop(false),
            child: Text(context.strings.t('common.cancel')),
          ),
          FilledButton(
            onPressed: () => Navigator.of(context).pop(true),
            child: Text(context.strings.t('common.delete')),
          ),
        ],
      ),
    );

    if (confirmed != true) {
      return;
    }

    setState(() {
      _isSaving = true;
      _errorMessage = null;
    });

    try {
      await _adminRepository.deleteCatalogOption(
        kind: kind,
        code: option.code,
      );
      await _load();
    } catch (error) {
      if (!mounted) {
        return;
      }
      setState(() {
        _errorMessage = error.toString();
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

class _AdminHero extends StatelessWidget {
  const _AdminHero({
    required this.session,
    required this.catalogCount,
    required this.isLoading,
    required this.canManageCatalogs,
    required this.compact,
  });

  final AuthSession session;
  final int catalogCount;
  final bool isLoading;
  final bool canManageCatalogs;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;

    return Container(
      padding: EdgeInsets.all(compact ? 14 : 18),
      decoration: BoxDecoration(
        color: ops.heroAlt,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: ops.border),
      ),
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
                    SectionEyebrow(
                      context.strings.t('admin.hero_eyebrow'),
                      color: Colors.white.withValues(alpha: 0.74),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      session.userName,
                      style: (compact
                              ? Theme.of(context).textTheme.titleLarge
                              : Theme.of(context).textTheme.headlineMedium)
                          ?.copyWith(
                        color: Colors.white,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      '${session.email} - ${session.roles.join(', ')}',
                      style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                            color: Colors.white.withValues(alpha: 0.78),
                          ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 12),
              StatusBadge(
                label: isLoading
                    ? context.strings.t('admin.loading')
                    : canManageCatalogs
                        ? context.strings.t('admin.editable')
                        : context.strings.t('admin.read_only'),
                active: true,
                color: isLoading
                    ? ops.warning
                    : canManageCatalogs
                        ? ops.accentStrong
                        : ops.textMuted,
                icon: isLoading
                    ? Icons.sync
                    : canManageCatalogs
                        ? Icons.edit
                        : Icons.lock,
              ),
            ],
          ),
          SizedBox(height: compact ? 12 : 18),
          if (compact)
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                StatusBadge(
                  label: '$catalogCount ${context.strings.t('admin.catalogs')}',
                  active: true,
                  color: ops.accentStrong,
                ),
              ],
            )
          else
            Row(
              children: [
                Expanded(
                  child: HeroSignal(
                    value: '$catalogCount',
                    label: context.strings.t('admin.catalogs'),
                    emphasisColor: ops.accentStrong,
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: HeroSignal(
                    value: '${session.permissions.length}',
                    label: context.strings.t('admin.grants'),
                    emphasisColor: Colors.white,
                  ),
                ),
              ],
            ),
        ],
      ),
    );
  }
}

class _SessionAccessPanel extends StatelessWidget {
  const _SessionAccessPanel({
    required this.session,
  });

  final AuthSession session;

  @override
  Widget build(BuildContext context) {
    final compact = MediaQuery.sizeOf(context).width < 600;
    return OperationalSurface(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SectionEyebrow(context.strings.t('admin.session_security')),
          const SizedBox(height: 8),
          Text(context.strings.t('admin.active_roles'),
              style: Theme.of(context).textTheme.titleLarge),
          const SizedBox(height: 12),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              ...session.roles.map(
                (role) => StatusBadge(
                  label: role,
                  active: true,
                  icon: Icons.verified_user,
                ),
              ),
              if (!compact)
                ...session.permissions.map(
                  (permission) => StatusBadge(
                    label: permission,
                    icon: Icons.key,
                  ),
                ),
            ],
          ),
          if (!compact) ...[
            const SizedBox(height: 14),
            OperationalHintCard(
              icon: Icons.admin_panel_settings_outlined,
              color: context.operationalTheme.accent,
              message: context.strings.t('admin.security_web_only'),
            ),
          ],
        ],
      ),
    );
  }
}

class _CatalogPanel extends StatelessWidget {
  const _CatalogPanel({
    required this.title,
    required this.emptyMessage,
    required this.options,
    required this.canManage,
    required this.onCreate,
    required this.onEdit,
    required this.onDelete,
    this.showSensitivity = false,
  });

  final String title;
  final String emptyMessage;
  final List<CatalogOption> options;
  final bool canManage;
  final VoidCallback onCreate;
  final ValueChanged<CatalogOption> onEdit;
  final ValueChanged<CatalogOption> onDelete;
  final bool showSensitivity;

  @override
  Widget build(BuildContext context) {
    return OperationalSurface(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SectionEyebrow(context.strings.t('admin.catalog')),
          const SizedBox(height: 8),
          Row(
            children: [
              Expanded(
                child:
                    Text(title, style: Theme.of(context).textTheme.titleLarge),
              ),
              if (canManage)
                Tooltip(
                  message: 'Agregar registro en $title',
                  child: TextButton.icon(
                    onPressed: onCreate,
                    icon: const Icon(Icons.add),
                    label: Text(context.strings.t('admin.add')),
                  ),
                ),
            ],
          ),
          const SizedBox(height: 12),
          if (options.isEmpty)
            Text(emptyMessage, style: Theme.of(context).textTheme.bodyMedium)
          else
            ...options.map(
              (option) => Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: _CatalogRow(
                  option: option,
                  showSensitivity: showSensitivity,
                  canManage: canManage,
                  onEdit: () => onEdit(option),
                  onDelete: () => onDelete(option),
                ),
              ),
            ),
        ],
      ),
    );
  }
}

class _CatalogRow extends StatelessWidget {
  const _CatalogRow({
    required this.option,
    required this.showSensitivity,
    required this.canManage,
    required this.onEdit,
    required this.onDelete,
  });

  final CatalogOption option;
  final bool showSensitivity;
  final bool canManage;
  final VoidCallback onEdit;
  final VoidCallback onDelete;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;

    return OperationalSurface(
      padding: const EdgeInsets.all(12),
      backgroundColor: ops.surfaceAlt,
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(option.label,
                    style: Theme.of(context).textTheme.titleMedium),
                const SizedBox(height: 4),
                Text(option.code, style: Theme.of(context).textTheme.bodySmall),
              ],
            ),
          ),
          if (showSensitivity)
            StatusBadge(
              label: option.isSensitiveDefault
                  ? context.strings.t('common.sensitive')
                  : context.strings.t('admin.standard'),
              active: option.isSensitiveDefault,
              color: option.isSensitiveDefault ? ops.warning : ops.accent,
            ),
          if (canManage) ...[
            IconButton(
              tooltip: context.strings
                  .t('admin.edit_title')
                  .replaceAll('{code}', option.code),
              onPressed: onEdit,
              icon: const Icon(Icons.edit),
            ),
            IconButton(
              tooltip: context.strings
                  .t('admin.delete_title')
                  .replaceAll('{code}', option.code),
              onPressed: onDelete,
              icon: const Icon(Icons.delete_outline),
            ),
          ],
        ],
      ),
    );
  }
}

class _CatalogEditorDialog extends StatefulWidget {
  const _CatalogEditorDialog({
    required this.title,
    required this.kind,
    this.option,
  });

  final String title;
  final AdminCatalogKind kind;
  final CatalogOption? option;

  @override
  State<_CatalogEditorDialog> createState() => _CatalogEditorDialogState();
}

class _CatalogEditorDialogState extends State<_CatalogEditorDialog> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _codeController;
  late final TextEditingController _labelController;
  late bool _isSensitiveDefault;

  @override
  void initState() {
    super.initState();
    _codeController = TextEditingController(text: widget.option?.code ?? '');
    _labelController = TextEditingController(text: widget.option?.label ?? '');
    _isSensitiveDefault = widget.option?.isSensitiveDefault ?? false;
  }

  @override
  void dispose() {
    _codeController.dispose();
    _labelController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final showSensitivity = widget.kind == AdminCatalogKind.incidentCategory;

    return AlertDialog(
      title: Text(widget.title),
      content: Form(
        key: _formKey,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextFormField(
              controller: _codeController,
              decoration: InputDecoration(
                labelText: context.strings.t('admin.code'),
                helperText: context.strings.t('admin.code_hint'),
              ),
              validator: _requiredCatalogCode,
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _labelController,
              decoration: InputDecoration(
                  labelText: context.strings.t('admin.display_name')),
              validator: (value) => value == null || value.trim().isEmpty
                  ? context.strings.t('admin.required')
                  : null,
            ),
            if (showSensitivity) ...[
              const SizedBox(height: 12),
              SwitchListTile(
                contentPadding: EdgeInsets.zero,
                title: Text(context.strings.t('admin.sensitive_default')),
                value: _isSensitiveDefault,
                onChanged: (value) {
                  setState(() {
                    _isSensitiveDefault = value;
                  });
                },
              ),
            ],
          ],
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(context).pop(),
          child: Text(context.strings.t('common.cancel')),
        ),
        FilledButton(
          onPressed: _submit,
          child: Text(context.strings.t('common.save')),
        ),
      ],
    );
  }

  String? _requiredCatalogCode(String? value) {
    final code = value?.trim() ?? '';
    if (code.isEmpty) {
      return context.strings.t('admin.required');
    }
    if (!RegExp(r'^[A-Za-z0-9_-]+$').hasMatch(code)) {
      return context.strings.t('admin.code_invalid');
    }
    return null;
  }

  void _submit() {
    if (!_formKey.currentState!.validate()) {
      return;
    }

    Navigator.of(context).pop(
      CatalogOption(
        code: _codeController.text.trim(),
        label: _labelController.text.trim(),
        isSensitiveDefault: _isSensitiveDefault,
      ),
    );
  }
}
