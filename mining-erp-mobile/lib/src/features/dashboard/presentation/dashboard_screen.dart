import 'package:flutter/material.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/application/session_controller.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/domain/auth_session.dart';
import 'package:mining_erp_mobile_blueprint/src/core/localization/app_strings.dart';
import 'package:mining_erp_mobile_blueprint/src/core/theme/app_theme.dart';
import 'package:mining_erp_mobile_blueprint/src/features/admin/data/admin_catalog_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/admin/data/api_admin_catalog_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/admin/presentation/mobile_admin_screen.dart';
import 'package:mining_erp_mobile_blueprint/src/features/reporting/data/api_operations_reporting_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/reporting/data/operations_reporting_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/application/shift_list_controller.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/shift_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/shift_repository_factory.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_sync_conflict.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/presentation/shift_conflict_center_screen.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/presentation/create_shift_screen.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/presentation/shift_detail_screen.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/presentation/shift_sync_conflict_copy.dart';
import 'package:mining_erp_mobile_blueprint/src/features/reporting/presentation/mobile_reporting_screen.dart';
import 'package:mining_erp_mobile_blueprint/src/shared/widgets/language_toggle_button.dart';
import 'package:mining_erp_mobile_blueprint/src/shared/widgets/operational_panels.dart';

class DashboardScreen extends StatefulWidget {
  const DashboardScreen({
    required this.sessionController,
    this.preferredTheme = 'system',
    this.onThemeChanged,
    this.repository,
    this.reportingRepository,
    this.adminRepository,
    super.key,
  });

  final SessionController sessionController;
  final String preferredTheme;
  final ValueChanged<String>? onThemeChanged;
  final ShiftRepository? repository;
  final OperationsReportingRepository? reportingRepository;
  final AdminCatalogRepository? adminRepository;

  @override
  State<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends State<DashboardScreen> {
  late final ShiftListController _shiftListController;
  final _scrollController = ScrollController();
  final _shiftQueueKey = GlobalKey();
  String? _statusFilter;

  @override
  void initState() {
    super.initState();
    _shiftListController = ShiftListController(
      repository: _repository,
    )..load();
  }

  ShiftRepository get _repository =>
      widget.repository ??
      buildShiftRepository(
        token: widget.sessionController.session!.token,
      );

  @override
  void dispose() {
    _scrollController.dispose();
    _shiftListController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final width = MediaQuery.sizeOf(context).width;
    final compact = width < 600;

    return AnimatedBuilder(
      animation: _shiftListController,
      builder: (context, child) {
        final shifts = _shiftListController.shifts;
        final activeShift =
            shifts.where((shift) => shift.status == 'open').firstOrNull;
        final openCount =
            shifts.where((shift) => shift.status == 'open').length;
        final closedCount =
            shifts.where((shift) => shift.status == 'closed').length;
        final incidentCount = shifts.fold<int>(
            0, (total, shift) => total + shift.incidents.length);
        final evidenceCount = shifts.fold<int>(
            0, (total, shift) => total + shift.evidences.length);
        final productionCount = shifts.fold<int>(
            0, (total, shift) => total + shift.productions.length);
        final completion = shifts.isEmpty ? 0.0 : closedCount / shifts.length;
        final filteredShifts = _visibleShifts(shifts);
        final syncStatus = _shiftListController.syncStatus;

        return Scaffold(
          appBar: AppBar(
            title: Text(context.strings.t('dashboard.title')),
            actions: [
              const LanguageToggleButton(),
              PopupMenuButton<String>(
                tooltip: context.strings.t('preferences.theme'),
                initialValue: widget.preferredTheme,
                onSelected: widget.onThemeChanged,
                icon: const Icon(Icons.brightness_6_outlined),
                itemBuilder: (context) => [
                  PopupMenuItem(
                    value: 'system',
                    child: Text(context.strings.t('preferences.theme_system')),
                  ),
                  PopupMenuItem(
                    value: 'light',
                    child: Text(context.strings.t('preferences.theme_light')),
                  ),
                  PopupMenuItem(
                    value: 'dark',
                    child: Text(context.strings.t('preferences.theme_dark')),
                  ),
                ],
              ),
              IconButton(
                onPressed: _shiftListController.isLoading
                    ? null
                    : () => _shiftListController.load(status: _statusFilter),
                tooltip: context.strings.t('dashboard.sync'),
                icon: const Icon(Icons.sync),
              ),
              IconButton(
                onPressed: widget.sessionController.isBusy
                    ? null
                    : widget.sessionController.logout,
                tooltip: context.strings.t('dashboard.logout'),
                icon: const Icon(Icons.logout),
              ),
            ],
          ),
          floatingActionButton: activeShift == null
              ? null
              : FloatingActionButton.extended(
                  onPressed: _createShift,
                  icon: const Icon(Icons.add),
                  label: Text(context.strings.t('dashboard.new_shift')),
                ),
          bottomNavigationBar: _DashboardNav(
            onOpenShifts: _scrollToShiftQueue,
            onOpenReports: _openReporting,
            onOpenAdmin: _openAdmin,
          ),
          body: ListView(
            controller: _scrollController,
            padding: EdgeInsets.fromLTRB(
              compact ? 14 : 16,
              compact ? 10 : 12,
              compact ? 14 : 16,
              100,
            ),
            children: [
              _SyncHeader(
                email: widget.sessionController.session?.email ??
                    context.strings.t('dashboard.session_fallback'),
                isBusy: _shiftListController.isLoading,
                pendingOperations: syncStatus.pendingOperations,
                lastSyncAt: syncStatus.lastSuccessfulSyncAt,
                conflictCount: syncStatus.conflictCount,
                compact: compact,
                onSync: _shiftListController.isLoading
                    ? null
                    : () => _shiftListController.syncPending(
                          status: _statusFilter,
                        ),
              ),
              if (syncStatus.recentConflicts.isNotEmpty) ...[
                const SizedBox(height: 16),
                _SyncConflictTray(
                  conflicts: syncStatus.recentConflicts,
                  onOpenConflict: _openConflict,
                  onOpenCenter: _openConflictCenter,
                ),
              ],
              const SizedBox(height: 16),
              if (activeShift != null) ...[
                _SupervisorPulseCard(
                  session: widget.sessionController.session!,
                  activeShift: activeShift,
                  pendingOperations: syncStatus.pendingOperations,
                  conflictCount: syncStatus.conflictCount,
                  compact: compact,
                ),
                const SizedBox(height: 16),
              ],
              _CurrentShiftPanel(
                shift: activeShift,
                completion: completion,
                openCount: openCount,
                closedCount: closedCount,
                productionCount: productionCount,
                compact: compact,
                onCreateShift: _createShift,
                onContinueShift: activeShift == null
                    ? null
                    : () => _openShiftDetail(activeShift.id),
              ),
              if (activeShift != null) ...[
                const SizedBox(height: 16),
                _GuidedLaneBar(
                  compact: compact,
                  onToday: () => _applyFilter(null),
                  onMyShift: () => _openShiftDetail(activeShift.id),
                  onPending: syncStatus.recentConflicts.isNotEmpty
                      ? _openConflictCenter
                      : () => _applyFilter('open'),
                ),
              ],
              if (!compact) ...[
                const SizedBox(height: 16),
                GridView.count(
                  shrinkWrap: true,
                  physics: const NeverScrollableScrollPhysics(),
                  crossAxisCount: 2,
                  mainAxisSpacing: 12,
                  crossAxisSpacing: 12,
                  childAspectRatio: 1.25,
                  children: [
                    TelemetryTile(
                      label: context.strings.t('dashboard.open_shifts'),
                      value: '$openCount',
                      statusLabel: openCount > 0
                          ? context.strings.t('dashboard.capturing_now')
                          : context.strings.t('dashboard.no_activity'),
                    ),
                    TelemetryTile(
                      label: context.strings.t('dashboard.production'),
                      value: '$productionCount',
                      unit: context.strings.t('dashboard.records'),
                      statusLabel: context.strings.t('dashboard.daily_capture'),
                    ),
                    TelemetryTile(
                      label: context.strings.t('dashboard.incidents'),
                      value: '$incidentCount',
                      statusLabel: incidentCount == 0
                          ? context.strings.t('dashboard.clean')
                          : context.strings.t('dashboard.review'),
                      statusColor: incidentCount == 0
                          ? context.operationalTheme.accent
                          : context.operationalTheme.warning,
                    ),
                    TelemetryTile(
                      label: context.strings.t('dashboard.evidence'),
                      value: '$evidenceCount',
                      unit: context.strings.t('dashboard.attachments'),
                      statusLabel: context.strings.t('dashboard.offline_first'),
                    ),
                  ],
                ),
                const SizedBox(height: 16),
                SectionEyebrow(
                    context.strings.t('dashboard.operational_controls'),
                    color: Theme.of(context).colorScheme.onSurface),
                const SizedBox(height: 12),
                Wrap(
                  runSpacing: 12,
                  spacing: 12,
                  children: [
                    SizedBox(
                      width: _actionWidth(context),
                      child: ActionTile(
                        label: context.strings.t('dashboard.log_production'),
                        caption: context.strings
                            .t('dashboard.log_production_caption'),
                        icon: Icons.edit_note,
                        highlight: true,
                        compact: compact,
                        onTap: _createShift,
                      ),
                    ),
                    SizedBox(
                      width: _actionWidth(context),
                      child: ActionTile(
                        label:
                            context.strings.t('dashboard.open_shifts_action'),
                        caption:
                            context.strings.t('dashboard.open_shifts_caption'),
                        icon: Icons.precision_manufacturing,
                        compact: compact,
                        onTap: () => _applyFilter('open'),
                      ),
                    ),
                    SizedBox(
                      width: _actionWidth(context),
                      child: ActionTile(
                        label:
                            context.strings.t('dashboard.closed_shifts_action'),
                        caption: context.strings
                            .t('dashboard.closed_shifts_caption'),
                        icon: Icons.assignment_turned_in,
                        compact: compact,
                        onTap: () => _applyFilter('closed'),
                      ),
                    ),
                    SizedBox(
                      width: _actionWidth(context),
                      child: ActionTile(
                        label: context.strings.t('dashboard.reset_filter'),
                        caption:
                            context.strings.t('dashboard.reset_filter_caption'),
                        icon: Icons.filter_alt_off,
                        compact: compact,
                        onTap: () => _applyFilter(null),
                      ),
                    ),
                  ],
                ),
              ],
              const SizedBox(height: 20),
              KeyedSubtree(
                key: _shiftQueueKey,
                child: Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          SectionEyebrow(
                              context.strings.t('dashboard.shift_queue')),
                          const SizedBox(height: 6),
                          Text(
                            context.strings.t('dashboard.operational_front'),
                            style: Theme.of(context).textTheme.titleLarge,
                          ),
                        ],
                      ),
                    ),
                    StatusBadge(
                      label: _statusFilter == null
                          ? context.strings.t('dashboard.all')
                          : _statusFilter == 'open'
                              ? context.strings.t('dashboard.open')
                              : context.strings.t('dashboard.closed'),
                      active: true,
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 12),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  ChoiceChip(
                    label: Text(context.strings.t('dashboard.all')),
                    selected: _statusFilter == null,
                    onSelected: (_) => _applyFilter(null),
                  ),
                  ChoiceChip(
                    label: Text(context.strings.t('dashboard.open')),
                    selected: _statusFilter == 'open',
                    onSelected: (_) => _applyFilter('open'),
                  ),
                  ChoiceChip(
                    label: Text(context.strings.t('dashboard.closed')),
                    selected: _statusFilter == 'closed',
                    onSelected: (_) => _applyFilter('closed'),
                  ),
                ],
              ),
              const SizedBox(height: 16),
              if (_shiftListController.isLoading)
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 48),
                  child: Center(child: CircularProgressIndicator()),
                )
              else if (_shiftListController.errorMessage case final message?)
                OperationalHintCard(
                  icon: Icons.warning_amber_rounded,
                  color: context.operationalTheme.danger,
                  message: message,
                )
              else if (filteredShifts.isEmpty)
                const _EmptyState()
              else
                ...filteredShifts.map(
                  (shift) => Padding(
                    padding: const EdgeInsets.only(bottom: 12),
                    child: _ShiftRow(
                      shift: shift,
                      onTap: () => _openShiftDetail(shift.id),
                    ),
                  ),
                ),
            ],
          ),
        );
      },
    );
  }

  List<ShiftSummary> _visibleShifts(List<ShiftSummary> shifts) {
    if (_statusFilter == null) {
      return shifts;
    }

    return shifts.where((shift) => shift.status == _statusFilter).toList();
  }

  double _actionWidth(BuildContext context) {
    final width = MediaQuery.sizeOf(context).width - 32;

    if (width < 680) {
      return width;
    }

    return (width - 12) / 2;
  }

  Future<void> _applyFilter(String? status) async {
    setState(() {
      _statusFilter = status;
    });

    await _shiftListController.load(status: status);
  }

  Future<void> _scrollToShiftQueue() async {
    final context = _shiftQueueKey.currentContext;
    if (context == null) {
      if (!_scrollController.hasClients) {
        return;
      }

      await _scrollController.animateTo(
        _scrollController.position.maxScrollExtent,
        duration: const Duration(milliseconds: 320),
        curve: Curves.easeOutCubic,
      );
      return;
    }

    await Scrollable.ensureVisible(
      context,
      duration: const Duration(milliseconds: 320),
      curve: Curves.easeOutCubic,
      alignment: 0.08,
    );
  }

  Future<void> _createShift() async {
    final created = await Navigator.of(context).push<bool>(
      MaterialPageRoute(
        builder: (_) => CreateShiftScreen(
          repository: _repository,
          initialSupervisorName: widget.sessionController.session?.userName,
        ),
      ),
    );

    if (created == true) {
      await _shiftListController.load(status: _statusFilter);
    }
  }

  Future<void> _openShiftDetail(int shiftId) async {
    await _openConflict(null, shiftId: shiftId);
  }

  Future<void> _openConflict(
    ShiftSyncConflictEntry? conflict, {
    int? shiftId,
  }) async {
    await Navigator.of(context).push<void>(
      MaterialPageRoute(
        builder: (_) => ShiftDetailScreen(
          repository: _repository,
          shiftId: shiftId ?? conflict!.shiftId,
          canReviewValidation: widget.sessionController.session!.permissions
              .contains('shift.validation.review'),
          initialConflict: conflict,
        ),
      ),
    );

    await _shiftListController.load(status: _statusFilter);
  }

  Future<void> _openConflictCenter() async {
    await Navigator.of(context).push<void>(
      MaterialPageRoute(
        builder: (_) => ShiftConflictCenterScreen(
          repository: _repository,
          canReviewValidation: widget.sessionController.session!.permissions
              .contains('shift.validation.review'),
        ),
      ),
    );

    await _shiftListController.load(status: _statusFilter);
  }

  Future<void> _openReporting() async {
    await Navigator.of(context).push<void>(
      MaterialPageRoute(
        builder: (_) => MobileReportingScreen(
          repository: widget.reportingRepository ??
              ApiOperationsReportingRepository(
                token: widget.sessionController.session!.token,
              ),
        ),
      ),
    );

    await _shiftListController.load(status: _statusFilter);
  }

  Future<void> _openAdmin() async {
    await Navigator.of(context).push<void>(
      MaterialPageRoute(
        builder: (_) => MobileAdminScreen(
          repository: _repository,
          session: widget.sessionController.session!,
          adminRepository: widget.adminRepository ??
              ApiAdminCatalogRepository(
                token: widget.sessionController.session!.token,
              ),
        ),
      ),
    );

    await _shiftListController.load(status: _statusFilter);
  }
}

class _SyncHeader extends StatelessWidget {
  const _SyncHeader({
    required this.email,
    required this.isBusy,
    required this.pendingOperations,
    required this.lastSyncAt,
    required this.conflictCount,
    required this.compact,
    required this.onSync,
  });

  final String email;
  final bool isBusy;
  final int pendingOperations;
  final String? lastSyncAt;
  final int conflictCount;
  final bool compact;
  final VoidCallback? onSync;

  @override
  Widget build(BuildContext context) {
    final syncText = pendingOperations == 0
        ? context.strings.t('dashboard.sync_idle')
        : '$pendingOperations ${context.strings.t('dashboard.pending_ops')}';
    final subtitle = lastSyncAt == null
        ? syncText
        : '$syncText - ${context.strings.t('dashboard.last_sync')} $lastSyncAt';

    final theme = Theme.of(context);
    final minimal = compact && pendingOperations == 0 && conflictCount == 0;

    return OperationalSurface(
      padding: EdgeInsets.all(minimal
          ? 12
          : compact
              ? 14
              : 16),
      backgroundColor: context.operationalTheme.surfaceAlt,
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
                      email,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: theme.textTheme.bodyMedium,
                    ),
                    if (!minimal) ...[
                      const SizedBox(height: 4),
                      Text(
                        subtitle,
                        style: theme.textTheme.bodySmall,
                      ),
                    ],
                  ],
                ),
              ),
              const SizedBox(width: 10),
              StatusBadge(
                label: isBusy
                    ? context.strings.t('dashboard.syncing')
                    : context.strings.t('dashboard.synced'),
                active: true,
                icon: isBusy ? Icons.sync : Icons.check_circle_outline,
              ),
            ],
          ),
          if (conflictCount > 0) ...[
            const SizedBox(height: 10),
            Text(
              '$conflictCount ${context.strings.t('dashboard.recent_conflicts')} - ${context.strings.t('dashboard.attention_required')}',
              style: theme.textTheme.bodySmall?.copyWith(
                color: context.operationalTheme.warning,
                fontWeight: FontWeight.w700,
              ),
            ),
          ],
          if (!minimal) ...[
            const SizedBox(height: 10),
            Align(
              alignment: Alignment.centerLeft,
              child: TextButton.icon(
                onPressed: onSync,
                icon: const Icon(Icons.cloud_sync),
                label: Text(context.strings.t('dashboard.retry_sync')),
              ),
            ),
          ],
        ],
      ),
    );
  }
}

class _SupervisorPulseCard extends StatelessWidget {
  const _SupervisorPulseCard({
    required this.session,
    required this.activeShift,
    required this.pendingOperations,
    required this.conflictCount,
    required this.compact,
  });

  final AuthSession session;
  final ShiftSummary? activeShift;
  final int pendingOperations;
  final int conflictCount;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    final now = TimeOfDay.now();
    final strings = context.strings;

    return OperationalSurface(
      padding: EdgeInsets.all(compact ? 16 : 18),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SectionEyebrow(strings.t('dashboard.today')),
          SizedBox(height: compact ? 8 : 10),
          Text(
            session.userName,
            style: (compact
                    ? Theme.of(context).textTheme.headlineMedium
                    : Theme.of(context).textTheme.headlineSmall)
                ?.copyWith(
              fontWeight: FontWeight.w800,
            ),
          ),
          const SizedBox(height: 6),
          Text(
            activeShift == null
                ? strings.t('dashboard.guided_idle')
                : strings
                    .t('dashboard.guided_active_shift')
                    .replaceFirst('{code}', activeShift!.shiftCode),
            style: (compact
                    ? Theme.of(context).textTheme.bodyMedium
                    : Theme.of(context).textTheme.bodyLarge)
                ?.copyWith(height: 1.35),
          ),
          SizedBox(height: compact ? 12 : 14),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              StatusBadge(
                label:
                    '${strings.t('dashboard.now_label')} ${now.format(context)}',
                active: true,
                icon: Icons.schedule,
              ),
              StatusBadge(
                label:
                    '${activeShift?.segments.length ?? 0} ${strings.t('dashboard.fronts_label')}',
                active: (activeShift?.segments.length ?? 0) > 0,
                icon: Icons.alt_route,
              ),
              StatusBadge(
                label:
                    '$pendingOperations ${strings.t('dashboard.pending_ops')}',
                active: pendingOperations > 0,
                icon: Icons.cloud_sync,
              ),
              StatusBadge(
                label:
                    '$conflictCount ${strings.t('dashboard.recent_conflicts')}',
                active: conflictCount > 0,
                color: conflictCount > 0
                    ? context.operationalTheme.warning
                    : context.operationalTheme.accent,
                icon: Icons.priority_high,
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _GuidedLaneBar extends StatelessWidget {
  const _GuidedLaneBar({
    required this.compact,
    required this.onToday,
    required this.onMyShift,
    required this.onPending,
  });

  final bool compact;
  final VoidCallback onToday;
  final VoidCallback onMyShift;
  final VoidCallback onPending;

  @override
  Widget build(BuildContext context) {
    final items = [
      (
        label: context.strings.t('dashboard.today'),
        caption: context.strings.t('dashboard.today_caption'),
        icon: Icons.today,
        highlight: true,
        onTap: onToday,
      ),
      (
        label: context.strings.t('dashboard.my_shift'),
        caption: context.strings.t('dashboard.my_shift_caption'),
        icon: Icons.engineering,
        highlight: false,
        onTap: onMyShift,
      ),
      (
        label: context.strings.t('dashboard.pending'),
        caption: context.strings.t('dashboard.pending_caption'),
        icon: Icons.pending_actions,
        highlight: false,
        onTap: onPending,
      ),
    ];

    if (compact) {
      return Row(
        children: [
          for (var i = 0; i < items.length; i++) ...[
            Expanded(
              child: _GuidedLaneCompactCard(
                label: items[i].label,
                caption: items[i].caption,
                icon: items[i].icon,
                highlight: items[i].highlight,
                onTap: items[i].onTap,
              ),
            ),
            if (i != items.length - 1) const SizedBox(width: 10),
          ],
        ],
      );
    }

    return Wrap(
      spacing: 12,
      runSpacing: 12,
      children: items
          .map(
            (item) => SizedBox(
              width: 112,
              child: ActionTile(
                label: item.label,
                caption: item.caption,
                icon: item.icon,
                highlight: item.highlight,
                onTap: item.onTap,
              ),
            ),
          )
          .toList(),
    );
  }
}

class _SyncConflictTray extends StatelessWidget {
  const _SyncConflictTray({
    required this.conflicts,
    required this.onOpenConflict,
    required this.onOpenCenter,
  });

  final List<ShiftSyncConflictEntry> conflicts;
  final Future<void> Function(ShiftSyncConflictEntry conflict) onOpenConflict;
  final Future<void> Function() onOpenCenter;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;

    return OperationalSurface(
      backgroundColor: ops.surfaceAlt,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SectionEyebrow(
            context.strings.t('dashboard.sync_conflicts'),
            color: ops.warning,
          ),
          const SizedBox(height: 8),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      context.strings.t('dashboard.sync_conflicts_title'),
                      style: Theme.of(context).textTheme.titleMedium,
                    ),
                    const SizedBox(height: 6),
                    Text(
                      context.strings.t('dashboard.sync_conflicts_message'),
                      style: Theme.of(context).textTheme.bodyMedium,
                    ),
                    const SizedBox(height: 10),
                    TextButton.icon(
                      onPressed: onOpenCenter,
                      icon: const Icon(Icons.view_list),
                      label: Text(
                        context.strings.t('dashboard.open_conflict_center'),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 12),
              StatusBadge(
                label:
                    '${conflicts.length} ${context.strings.t('dashboard.alerts')}',
                active: true,
                color: ops.warning,
                icon: Icons.priority_high,
              ),
            ],
          ),
          const SizedBox(height: 14),
          ...conflicts.take(3).map(
                (conflict) => Padding(
                  padding: const EdgeInsets.only(bottom: 12),
                  child: OperationalSurface(
                    backgroundColor: ops.warning.withValues(alpha: 0.08),
                    borderColor: ops.warning.withValues(alpha: 0.3),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Icon(Icons.sync_problem, color: ops.warning),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                'Turno ${conflict.shiftCode} - ${conflictLabel(conflict.operationType)} descartada',
                                style: Theme.of(context).textTheme.titleMedium,
                              ),
                              const SizedBox(height: 6),
                              Text(
                                conflictSupportText(conflict),
                                style: Theme.of(context).textTheme.bodyMedium,
                              ),
                              const SizedBox(height: 6),
                              Text(
                                conflict.discardedAt,
                                style: Theme.of(context).textTheme.bodySmall,
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(width: 12),
                        TextButton(
                          onPressed: () => onOpenConflict(conflict),
                          child:
                              Text(conflictActionLabel(conflict.operationType)),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
        ],
      ),
    );
  }
}

class _CurrentShiftPanel extends StatelessWidget {
  const _CurrentShiftPanel({
    required this.shift,
    required this.completion,
    required this.openCount,
    required this.closedCount,
    required this.productionCount,
    required this.compact,
    required this.onCreateShift,
    this.onContinueShift,
  });

  final ShiftSummary? shift;
  final double completion;
  final int openCount;
  final int closedCount;
  final int productionCount;
  final bool compact;
  final Future<void> Function() onCreateShift;
  final VoidCallback? onContinueShift;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final ops = context.operationalTheme;

    return Container(
      padding: EdgeInsets.all(compact ? 14 : 16),
      decoration: BoxDecoration(
        color: ops.hero,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: ops.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (shift == null) ...[
            SectionEyebrow(
              context.strings.t('dashboard.current_shift'),
              color: ops.accentStrong,
            ),
            const SizedBox(height: 8),
            Text(
              context.strings.t('dashboard.no_open_shift'),
              style: (compact
                      ? theme.textTheme.headlineSmall
                      : theme.textTheme.headlineMedium)
                  ?.copyWith(
                color: Colors.white,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              context.strings.t('dashboard.open_shift_prompt'),
              style: (compact
                      ? theme.textTheme.bodySmall
                      : theme.textTheme.bodyMedium)
                  ?.copyWith(
                color: Colors.white.withValues(alpha: 0.8),
                height: 1.35,
              ),
            ),
            const SizedBox(height: 16),
            SizedBox(
              width: double.infinity,
              child: FilledButton.icon(
                onPressed: onCreateShift,
                icon: const Icon(Icons.add),
                label: Text(context.strings.t('dashboard.new_shift')),
                style: FilledButton.styleFrom(
                  minimumSize: Size.fromHeight(compact ? 52 : 56),
                  backgroundColor: ops.accentStrong,
                  foregroundColor: theme.colorScheme.onPrimary,
                ),
              ),
            ),
            const SizedBox(height: 14),
            Wrap(
              spacing: 10,
              runSpacing: 8,
              children: [
                StatusBadge(
                  label:
                      '${closedCount} ${context.strings.t('dashboard.closed')}',
                  active: closedCount > 0,
                  color: Colors.white,
                ),
                StatusBadge(
                  label: '${syncSummary(openCount, productionCount, context)}',
                  active: true,
                  color: ops.textMuted,
                ),
              ],
            ),
          ] else ...[
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      SectionEyebrow(
                        context.strings.t('dashboard.current_shift'),
                        color: ops.accentStrong,
                      ),
                      const SizedBox(height: 8),
                      Text(
                        shift == null
                            ? context.strings.t('dashboard.no_open_shift')
                            : 'Turno ${shift!.shiftCode}',
                        style: (compact
                                ? theme.textTheme.headlineSmall
                                : theme.textTheme.headlineMedium)
                            ?.copyWith(
                          color: Colors.white,
                        ),
                      ),
                      const SizedBox(height: 8),
                      Text(
                        shift == null
                            ? context.strings.t('dashboard.open_shift_prompt')
                            : '${shift!.frontId} - ${shift!.crewName} - ${shift!.supervisorName}',
                        style: (compact
                                ? theme.textTheme.bodySmall
                                : theme.textTheme.bodyMedium)
                            ?.copyWith(
                          color: Colors.white.withValues(alpha: 0.76),
                          height: 1.35,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 12),
                StatusBadge(
                  label: shift == null
                      ? context.strings.t('dashboard.standby')
                      : context.strings.t('dashboard.capturing'),
                  active: shift != null,
                  color: shift == null ? ops.textMuted : ops.accentStrong,
                ),
              ],
            ),
            const SizedBox(height: 18),
            Wrap(
              spacing: 12,
              runSpacing: 6,
              crossAxisAlignment: WrapCrossAlignment.center,
              children: [
                Text(
                  '${(completion * 100).round()}% ${context.strings.t('dashboard.validated_progress')}',
                  style: theme.textTheme.titleMedium?.copyWith(
                    color: Colors.white,
                  ),
                ),
                Text(
                  '$closedCount / ${openCount + closedCount} ${context.strings.t('dashboard.closed_summary')}',
                  style: theme.textTheme.bodyMedium?.copyWith(
                    color: Colors.white.withValues(alpha: 0.76),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            const SizedBox(height: 8),
            OperationalProgressBar(value: completion),
            const SizedBox(height: 16),
            SizedBox(
              width: double.infinity,
              child: OutlinedButton.icon(
                onPressed: onContinueShift,
                icon: const Icon(Icons.play_arrow_rounded),
                label: Text(context.strings.t('dashboard.continue_shift')),
                style: OutlinedButton.styleFrom(
                  foregroundColor: Colors.white,
                  side: BorderSide(color: Colors.white.withValues(alpha: 0.18)),
                  minimumSize: Size.fromHeight(compact ? 48 : 52),
                ),
              ),
            ),
            const SizedBox(height: 16),
            Row(
              children: [
                Expanded(
                  child: HeroSignal(
                    value: '$openCount',
                    label: context.strings.t('dashboard.open'),
                    emphasisColor: ops.accentStrong,
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: HeroSignal(
                    value: '$closedCount',
                    label: context.strings.t('dashboard.closed'),
                    emphasisColor: Colors.white,
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: HeroSignal(
                    value: '$productionCount',
                    label: context.strings.t('dashboard.production'),
                    emphasisColor: ops.warning,
                  ),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }

  String syncSummary(int openCount, int productionCount, BuildContext context) {
    if (openCount > 0) {
      return '$openCount ${context.strings.t('dashboard.open')}';
    }

    if (productionCount > 0) {
      return '$productionCount ${context.strings.t('dashboard.production')}';
    }

    return context.strings.t('dashboard.synced');
  }
}

class _ShiftRow extends StatelessWidget {
  const _ShiftRow({
    required this.shift,
    required this.onTap,
  });

  final ShiftSummary shift;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final ops = context.operationalTheme;
    final isClosed = shift.status == 'closed';

    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(8),
        child: Ink(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: ops.surface,
            borderRadius: BorderRadius.circular(8),
            border: Border.all(color: ops.border),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Expanded(
                    child: Text(
                      'Turno ${shift.shiftCode}',
                      style: theme.textTheme.titleLarge,
                    ),
                  ),
                  StatusBadge(
                    label: isClosed
                        ? context.strings.t('dashboard.closed')
                        : context.strings.t('dashboard.open'),
                    active: !isClosed,
                    color: isClosed ? ops.textMuted : ops.accent,
                  ),
                ],
              ),
              const SizedBox(height: 6),
              Text(
                '${shift.frontId} - ${shift.crewName}',
                style: theme.textTheme.bodyMedium,
              ),
              const SizedBox(height: 12),
              Row(
                children: [
                  Expanded(
                    child: TelemetryTile(
                      label: 'Prod',
                      value: '${shift.productions.length}',
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: TelemetryTile(
                      label: 'Inc',
                      value: '${shift.incidents.length}',
                      statusColor:
                          shift.incidents.isEmpty ? ops.accent : ops.warning,
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: TelemetryTile(
                      label: 'Evd',
                      value: '${shift.evidences.length}',
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _GuidedLaneCompactCard extends StatelessWidget {
  const _GuidedLaneCompactCard({
    required this.label,
    required this.caption,
    required this.icon,
    required this.highlight,
    required this.onTap,
  });

  final String label;
  final String caption;
  final IconData icon;
  final bool highlight;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final ops = context.operationalTheme;
    final background = highlight ? theme.colorScheme.primary : ops.surface;
    final foreground =
        highlight ? theme.colorScheme.onPrimary : theme.colorScheme.onSurface;

    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(8),
        child: Ink(
          padding: const EdgeInsets.fromLTRB(12, 14, 12, 12),
          decoration: BoxDecoration(
            color: background,
            borderRadius: BorderRadius.circular(8),
            border: Border.all(
              color: highlight ? background : ops.border,
            ),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(icon, color: foreground, size: 18),
              const SizedBox(height: 14),
              Text(
                label,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: theme.textTheme.titleSmall?.copyWith(
                  color: foreground,
                  fontWeight: FontWeight.w800,
                  height: 1.05,
                ),
              ),
              const SizedBox(height: 10),
              Icon(Icons.arrow_forward_rounded, color: foreground, size: 18),
            ],
          ),
        ),
      ),
    );
  }
}

class _EmptyState extends StatelessWidget {
  const _EmptyState();

  @override
  Widget build(BuildContext context) {
    return OperationalSurface(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            context.strings.t('dashboard.queue_empty_title'),
            style: Theme.of(context).textTheme.titleMedium,
          ),
          const SizedBox(height: 8),
          Text(
            context.strings.t('dashboard.queue_empty_message'),
            style: Theme.of(context).textTheme.bodyMedium,
          ),
        ],
      ),
    );
  }
}

class _DashboardNav extends StatelessWidget {
  const _DashboardNav({
    required this.onOpenShifts,
    required this.onOpenReports,
    required this.onOpenAdmin,
  });

  final VoidCallback onOpenShifts;
  final VoidCallback onOpenReports;
  final VoidCallback onOpenAdmin;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final ops = context.operationalTheme;

    Widget item(
      IconData icon,
      String label, {
      bool active = false,
      VoidCallback? onTap,
    }) {
      final color = active ? theme.colorScheme.primary : ops.textMuted;

      return Expanded(
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(4),
          child: Container(
            height: 62,
            decoration: BoxDecoration(
              color: active
                  ? theme.colorScheme.primary.withValues(alpha: 0.12)
                  : Colors.transparent,
              borderRadius: BorderRadius.circular(4),
            ),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Icon(icon, size: 20, color: color),
                const SizedBox(height: 4),
                Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: theme.textTheme.labelMedium?.copyWith(
                    color: color,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ],
            ),
          ),
        ),
      );
    }

    return Container(
      padding: const EdgeInsets.fromLTRB(12, 8, 12, 12),
      decoration: BoxDecoration(
        color: ops.surface,
        border: Border(top: BorderSide(color: ops.border)),
      ),
      child: Row(
        children: [
          item(
            Icons.dashboard_outlined,
            context.strings.t('dashboard.nav_dashboard'),
            active: true,
          ),
          const SizedBox(width: 8),
          item(
            Icons.precision_manufacturing,
            context.strings.t('dashboard.nav_shifts'),
            onTap: onOpenShifts,
          ),
          const SizedBox(width: 8),
          item(
            Icons.assignment_turned_in,
            context.strings.t('dashboard.nav_reports'),
            onTap: onOpenReports,
          ),
          const SizedBox(width: 8),
          item(
            Icons.verified_user,
            context.strings.t('dashboard.nav_safety'),
            onTap: onOpenAdmin,
          ),
        ],
      ),
    );
  }
}

extension<T> on Iterable<T> {
  T? get firstOrNull => isEmpty ? null : first;
}
