import 'package:flutter/material.dart';
import 'package:mining_erp_mobile_blueprint/src/core/auth/application/session_controller.dart';
import 'package:mining_erp_mobile_blueprint/src/core/localization/app_strings.dart';
import 'package:mining_erp_mobile_blueprint/src/core/theme/app_theme.dart';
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
    this.repository,
    this.reportingRepository,
    super.key,
  });

  final SessionController sessionController;
  final ShiftRepository? repository;
  final OperationsReportingRepository? reportingRepository;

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
          floatingActionButton: FloatingActionButton.extended(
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
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 100),
            children: [
              _SyncHeader(
                email: widget.sessionController.session?.email ??
                    context.strings.t('dashboard.session_fallback'),
                isBusy: _shiftListController.isLoading,
                pendingOperations: syncStatus.pendingOperations,
                lastSyncAt: syncStatus.lastSuccessfulSyncAt,
                conflictCount: syncStatus.conflictCount,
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
              _CurrentShiftPanel(
                shift: activeShift,
                completion: completion,
                openCount: openCount,
                closedCount: closedCount,
                productionCount: productionCount,
              ),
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
                      caption:
                          context.strings.t('dashboard.log_production_caption'),
                      icon: Icons.edit_note,
                      highlight: true,
                      onTap: _createShift,
                    ),
                  ),
                  SizedBox(
                    width: _actionWidth(context),
                    child: ActionTile(
                      label: context.strings.t('dashboard.open_shifts_action'),
                      caption:
                          context.strings.t('dashboard.open_shifts_caption'),
                      icon: Icons.precision_manufacturing,
                      onTap: () => _applyFilter('open'),
                    ),
                  ),
                  SizedBox(
                    width: _actionWidth(context),
                    child: ActionTile(
                      label:
                          context.strings.t('dashboard.closed_shifts_action'),
                      caption:
                          context.strings.t('dashboard.closed_shifts_caption'),
                      icon: Icons.assignment_turned_in,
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
                      onTap: () => _applyFilter(null),
                    ),
                  ),
                ],
              ),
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
          adminRepository: ApiAdminCatalogRepository(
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
    required this.onSync,
  });

  final String email;
  final bool isBusy;
  final int pendingOperations;
  final String? lastSyncAt;
  final int conflictCount;
  final VoidCallback? onSync;

  @override
  Widget build(BuildContext context) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                email,
                style: Theme.of(context).textTheme.bodyMedium,
              ),
              const SizedBox(height: 4),
              Text(
                pendingOperations == 0
                    ? '${context.strings.t('dashboard.sync_idle')}${lastSyncAt == null ? '' : ' · ${context.strings.t('dashboard.last_sync')} $lastSyncAt'}'
                    : '$pendingOperations ${context.strings.t('dashboard.pending_ops')}${lastSyncAt == null ? '' : ' · ${context.strings.t('dashboard.last_sync')} $lastSyncAt'}',
                style: Theme.of(context).textTheme.bodySmall,
              ),
              if (conflictCount > 0) ...[
                const SizedBox(height: 4),
                Text(
                  '$conflictCount ${context.strings.t('dashboard.recent_conflicts')} · ${context.strings.t('dashboard.attention_required')}',
                  style: Theme.of(context).textTheme.bodySmall?.copyWith(
                        color: context.operationalTheme.warning,
                        fontWeight: FontWeight.w700,
                      ),
                ),
              ],
            ],
          ),
        ),
        const SizedBox(width: 8),
        IconButton(
          onPressed: onSync,
          tooltip: context.strings.t('dashboard.retry_sync'),
          icon: const Icon(Icons.cloud_sync),
        ),
        StatusBadge(
          label: isBusy
              ? context.strings.t('dashboard.syncing')
              : context.strings.t('dashboard.synced'),
          active: true,
          icon: isBusy ? Icons.sync : Icons.check_circle_outline,
        ),
      ],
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
                                'Turno ${conflict.shiftCode} · ${conflictLabel(conflict.operationType)} descartada',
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
  });

  final ShiftSummary? shift;
  final double completion;
  final int openCount;
  final int closedCount;
  final int productionCount;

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
                      style: theme.textTheme.headlineMedium?.copyWith(
                        color: Colors.white,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      shift == null
                          ? context.strings.t('dashboard.open_shift_prompt')
                          : '${shift!.frontId} · ${shift!.crewName} · ${shift!.supervisorName}',
                      style: theme.textTheme.bodyMedium?.copyWith(
                        color: Colors.white.withValues(alpha: 0.76),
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
          Row(
            children: [
              Expanded(
                child: Text(
                  '${(completion * 100).round()}% ${context.strings.t('dashboard.validated_progress')}',
                  style: theme.textTheme.titleMedium?.copyWith(
                    color: Colors.white,
                  ),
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
      ),
    );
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
                    label: isClosed ? 'Closed' : 'Open',
                    active: !isClosed,
                    color: isClosed ? ops.textMuted : ops.accent,
                  ),
                ],
              ),
              const SizedBox(height: 6),
              Text(
                '${shift.frontId} · ${shift.crewName}',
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
                  label.toUpperCase(),
                  style: theme.textTheme.labelMedium?.copyWith(color: color),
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
