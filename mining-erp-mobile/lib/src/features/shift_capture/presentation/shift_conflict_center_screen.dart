import 'package:flutter/material.dart';
import 'package:mining_erp_mobile_blueprint/src/core/localization/app_strings.dart';
import 'package:mining_erp_mobile_blueprint/src/core/theme/app_theme.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/application/shift_conflict_center_controller.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/shift_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_summary.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/domain/shift_sync_conflict.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/presentation/shift_detail_screen.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/presentation/shift_conflict_filters.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/presentation/shift_sync_conflict_copy.dart';
import 'package:mining_erp_mobile_blueprint/src/shared/widgets/language_toggle_button.dart';
import 'package:mining_erp_mobile_blueprint/src/shared/widgets/operational_panels.dart';

class ShiftConflictCenterScreen extends StatefulWidget {
  const ShiftConflictCenterScreen({
    required this.repository,
    required this.canReviewValidation,
    super.key,
  });

  final ShiftRepository repository;
  final bool canReviewValidation;

  @override
  State<ShiftConflictCenterScreen> createState() =>
      _ShiftConflictCenterScreenState();
}

class _ShiftConflictCenterScreenState extends State<ShiftConflictCenterScreen> {
  late final ShiftConflictCenterController _controller;
  final TextEditingController _searchController = TextEditingController();
  String? _operationTypeFilter;
  String? _dateFilter;

  @override
  void initState() {
    super.initState();
    _controller = ShiftConflictCenterController(
      repository: widget.repository,
    )..load();
    _searchController.addListener(() {
      setState(() {});
    });
  }

  @override
  void dispose() {
    _searchController.dispose();
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _controller,
      builder: (context, child) {
        final compact = MediaQuery.sizeOf(context).width < 600;
        final syncStatus = _controller.syncStatus;
        final conflicts = syncStatus.recentConflicts;
        final filteredConflicts = filterShiftConflicts(
          conflicts,
          operationType: _operationTypeFilter,
          date: _dateFilter,
          searchQuery: _searchController.text,
        );
        final availableDates = availableConflictFilterDates(conflicts);

        return Scaffold(
          appBar: AppBar(
            title: Text(context.strings.t('conflicts.title')),
            actions: [
              const LanguageToggleButton(),
              IconButton(
                onPressed:
                    _controller.isLoading ? null : _controller.syncPending,
                tooltip: context.strings.t('conflicts.retry_sync'),
                icon: const Icon(Icons.cloud_sync),
              ),
            ],
          ),
          body: ListView(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 32),
            children: [
              _ConflictCenterHero(
                pendingOperations: syncStatus.pendingOperations,
                conflictCount: syncStatus.conflictCount,
                lastSyncAt: syncStatus.lastSuccessfulSyncAt,
                isBusy: _controller.isLoading,
                onSync: _controller.isLoading ? null : _controller.syncPending,
                compact: compact,
              ),
              const SizedBox(height: 16),
              if (_controller.errorMessage case final message?) ...[
                OperationalHintCard(
                  icon: Icons.warning_amber_rounded,
                  color: context.operationalTheme.danger,
                  message: message,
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
                  childAspectRatio: 1.28,
                  children: [
                    TelemetryTile(
                      label: context.strings.t('conflicts.metric_conflicts'),
                      value: '${conflicts.length}',
                      statusLabel: conflicts.isEmpty
                          ? context.strings.t('conflicts.no_debt')
                          : context.strings.t('conflicts.resolve'),
                      statusColor: conflicts.isEmpty
                          ? context.operationalTheme.accent
                          : context.operationalTheme.warning,
                    ),
                    TelemetryTile(
                      label: context.strings.t('conflicts.metric_pending'),
                      value: '${syncStatus.pendingOperations}',
                      statusLabel: context.strings.t('conflicts.offline_queue'),
                    ),
                  ],
                ),
              const SizedBox(height: 20),
              _ConflictFilters(
                compact: compact,
                searchController: _searchController,
                selectedOperationType: _operationTypeFilter,
                onOperationTypeChanged: (value) {
                  setState(() {
                    _operationTypeFilter = value;
                  });
                },
                selectedDate: _dateFilter,
                availableDates: availableDates,
                onDateChanged: (value) {
                  setState(() {
                    _dateFilter = value;
                  });
                },
                onReset: () {
                  setState(() {
                    _operationTypeFilter = null;
                    _dateFilter = null;
                    _searchController.clear();
                  });
                },
              ),
              const SizedBox(height: 20),
              Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        SectionEyebrow(
                          context.strings.t('conflicts.queue_eyebrow'),
                        ),
                        const SizedBox(height: 6),
                        Text(
                          context.strings.t('conflicts.queue_title'),
                          style: Theme.of(context).textTheme.titleLarge,
                        ),
                      ],
                    ),
                  ),
                  StatusBadge(
                    label: filteredConflicts.isEmpty
                        ? context.strings.t('conflicts.none')
                        : '${filteredConflicts.length} ${context.strings.t('conflicts.open_count')}',
                    active: filteredConflicts.isNotEmpty,
                    color: filteredConflicts.isEmpty
                        ? context.operationalTheme.accent
                        : context.operationalTheme.warning,
                    icon: filteredConflicts.isEmpty
                        ? Icons.verified
                        : Icons.priority_high,
                  ),
                ],
              ),
              if (!compact) ...[
                const SizedBox(height: 8),
                Text(
                  context.strings.t('conflicts.queue_summary'),
                  style: Theme.of(context).textTheme.bodyMedium,
                ),
              ],
              const SizedBox(height: 16),
              if (_controller.isLoading && filteredConflicts.isEmpty)
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 48),
                  child: Center(child: CircularProgressIndicator()),
                )
              else if (filteredConflicts.isEmpty)
                _ConflictCenterEmptyState(
                  message: context.strings.t('conflicts.filtered_empty'),
                )
              else
                ...filteredConflicts.map(
                  (conflict) => Padding(
                    padding: const EdgeInsets.only(bottom: 12),
                    child: _ConflictLedgerCard(
                      conflict: conflict,
                      shift: _controller.shiftsById[conflict.shiftId],
                      onOpenConflict: () => _openConflict(conflict),
                      canReviewValidation: widget.canReviewValidation,
                    ),
                  ),
                ),
            ],
          ),
        );
      },
    );
  }

  Future<void> _openConflict(ShiftSyncConflictEntry conflict) async {
    await Navigator.of(context).push<void>(
      MaterialPageRoute(
        builder: (_) => ShiftDetailScreen(
          repository: widget.repository,
          shiftId: conflict.shiftId,
          canReviewValidation: widget.canReviewValidation,
          initialConflict: conflictSupportsGuidedAction(conflict.operationType)
              ? conflict
              : null,
        ),
      ),
    );

    await _controller.load();
  }
}

class _ConflictCenterHero extends StatelessWidget {
  const _ConflictCenterHero({
    required this.pendingOperations,
    required this.conflictCount,
    required this.lastSyncAt,
    required this.isBusy,
    required this.onSync,
    required this.compact,
  });

  final int pendingOperations;
  final int conflictCount;
  final String? lastSyncAt;
  final bool isBusy;
  final VoidCallback? onSync;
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
                      context.strings.t('conflicts.hero_eyebrow'),
                      color: Colors.white.withValues(alpha: 0.74),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      conflictCount == 0
                          ? context.strings.t('conflicts.hero_empty')
                          : '$conflictCount ${context.strings.t('conflicts.hero_ready')}',
                      style:
                          Theme.of(context).textTheme.headlineMedium?.copyWith(
                                color: Colors.white,
                              ),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      lastSyncAt == null
                          ? context.strings.t('conflicts.hero_no_sync')
                          : context.strings
                              .t('conflicts.hero_last_sync')
                              .replaceAll('{date}', lastSyncAt!),
                      style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                            color: Colors.white.withValues(alpha: 0.78),
                          ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 12),
              StatusBadge(
                label: isBusy
                    ? context.strings.t('dashboard.syncing')
                    : context.strings.t('conflicts.observed'),
                active: true,
                color: isBusy ? ops.warning : ops.accentStrong,
                icon: isBusy ? Icons.sync : Icons.visibility,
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
                  label:
                      '$conflictCount ${context.strings.t('conflicts.conflicts')}',
                  active: conflictCount > 0,
                  color: ops.warning,
                ),
                StatusBadge(
                  label:
                      '$pendingOperations ${context.strings.t('conflicts.pending')}',
                  active: pendingOperations > 0,
                  color: Colors.white,
                ),
              ],
            )
          else
            Row(
              children: [
                Expanded(
                  child: HeroSignal(
                    value: '$conflictCount',
                    label: context.strings.t('conflicts.conflicts'),
                    emphasisColor: ops.warning,
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: HeroSignal(
                    value: '$pendingOperations',
                    label: context.strings.t('conflicts.pending'),
                    emphasisColor: Colors.white,
                  ),
                ),
              ],
            ),
          const SizedBox(height: 16),
          FilledButton.icon(
            onPressed: onSync,
            icon: Icon(isBusy ? Icons.sync : Icons.cloud_sync),
            label: Text(context.strings.t('conflicts.retry_sync')),
          ),
        ],
      ),
    );
  }
}

class _ConflictLedgerCard extends StatelessWidget {
  const _ConflictLedgerCard({
    required this.conflict,
    required this.onOpenConflict,
    required this.canReviewValidation,
    this.shift,
  });

  final ShiftSyncConflictEntry conflict;
  final ShiftSummary? shift;
  final VoidCallback onOpenConflict;
  final bool canReviewValidation;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;
    final canAct =
        conflict.operationType != 'validation' || canReviewValidation;

    return OperationalSurface(
      backgroundColor: ops.warning.withValues(alpha: 0.08),
      borderColor: ops.warning.withValues(alpha: 0.3),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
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
                  ],
                ),
              ),
              const SizedBox(width: 12),
              StatusBadge(
                label: conflictLabel(
                  conflict.operationType,
                  uppercaseFirst: true,
                ),
                active: true,
                color: ops.warning,
              ),
            ],
          ),
          const SizedBox(height: 14),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              StatusBadge(
                label: conflict.discardedAt,
                icon: Icons.schedule,
              ),
              if (shift != null)
                StatusBadge(
                  label: shift!.status == 'closed'
                      ? context.strings.t('conflicts.closed_shift')
                      : context.strings.t('conflicts.open_shift'),
                  active: shift!.status == 'open',
                  color: shift!.status == 'open'
                      ? context.operationalTheme.accent
                      : context.operationalTheme.textMuted,
                ),
              if (conflict.clientRevision != null)
                StatusBadge(
                  label: context.strings
                      .t('conflicts.client_revision')
                      .replaceAll('{revision}', '${conflict.clientRevision}'),
                  icon: Icons.phone_android,
                ),
              if (conflict.serverRevision != null)
                StatusBadge(
                  label: context.strings
                      .t('conflicts.server_revision')
                      .replaceAll('{revision}', '${conflict.serverRevision}'),
                  icon: Icons.cloud_done,
                ),
            ],
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              Expanded(
                child: OutlinedButton(
                  onPressed: onOpenConflict,
                  child: Text(context.strings.t('conflicts.open_shift_action')),
                ),
              ),
              if (canAct &&
                  conflictSupportsGuidedAction(conflict.operationType)) ...[
                const SizedBox(width: 12),
                Expanded(
                  child: FilledButton(
                    onPressed: onOpenConflict,
                    child: Text(conflictActionLabel(conflict.operationType)),
                  ),
                ),
              ],
            ],
          ),
        ],
      ),
    );
  }
}

class _ConflictCenterEmptyState extends StatelessWidget {
  const _ConflictCenterEmptyState({
    this.message = '',
  });

  final String message;

  @override
  Widget build(BuildContext context) {
    return OperationalSurface(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            context.strings.t('conflicts.empty'),
            style: Theme.of(context).textTheme.titleMedium,
          ),
          const SizedBox(height: 8),
          Text(
            message.isEmpty
                ? context.strings.t('conflicts.empty_message')
                : message,
            style: Theme.of(context).textTheme.bodyMedium,
          ),
        ],
      ),
    );
  }
}

class _ConflictFilters extends StatelessWidget {
  const _ConflictFilters({
    required this.compact,
    required this.searchController,
    required this.selectedOperationType,
    required this.onOperationTypeChanged,
    required this.selectedDate,
    required this.availableDates,
    required this.onDateChanged,
    required this.onReset,
  });

  final bool compact;
  final TextEditingController searchController;
  final String? selectedOperationType;
  final ValueChanged<String?> onOperationTypeChanged;
  final String? selectedDate;
  final List<String> availableDates;
  final ValueChanged<String?> onDateChanged;
  final VoidCallback onReset;

  @override
  Widget build(BuildContext context) {
    const operationTypes = [
      'production',
      'incident',
      'evidence',
      'validation',
      'close',
    ];

    final content = Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        TextField(
          controller: searchController,
          decoration: InputDecoration(
            labelText: context.strings.t('conflicts.search'),
            prefixIcon: const Icon(Icons.search),
          ),
        ),
        const SizedBox(height: 12),
        Wrap(
          spacing: 8,
          runSpacing: 8,
          children: [
            ChoiceChip(
              label: Text(context.strings.t('dashboard.all')),
              selected: selectedOperationType == null,
              onSelected: (_) => onOperationTypeChanged(null),
            ),
            ...operationTypes.map(
              (type) => ChoiceChip(
                label: Text(conflictLabel(type, uppercaseFirst: true)),
                selected: selectedOperationType == type,
                onSelected: (_) => onOperationTypeChanged(type),
              ),
            ),
          ],
        ),
        if (availableDates.isNotEmpty) ...[
          const SizedBox(height: 12),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              ChoiceChip(
                label: Text(context.strings.t('conflicts.all_dates')),
                selected: selectedDate == null,
                onSelected: (_) => onDateChanged(null),
              ),
              ...availableDates.map(
                (date) => ChoiceChip(
                  label: Text(date),
                  selected: selectedDate == date,
                  onSelected: (_) => onDateChanged(date),
                ),
              ),
            ],
          ),
        ],
      ],
    );

    return OperationalSurface(
      child: compact
          ? Theme(
              data: Theme.of(context).copyWith(
                dividerColor: Colors.transparent,
              ),
              child: ExpansionTile(
                tilePadding: EdgeInsets.zero,
                childrenPadding: EdgeInsets.zero,
                title: Text(
                  context.strings.t('conflicts.filters_title'),
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                subtitle: Text(context.strings.t('conflicts.filters')),
                trailing: TextButton.icon(
                  onPressed: onReset,
                  icon: const Icon(Icons.filter_alt_off),
                  label: Text(context.strings.t('conflicts.clear_filters')),
                ),
                children: [
                  const SizedBox(height: 8),
                  content,
                ],
              ),
            )
          : Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                SectionEyebrow(context.strings.t('conflicts.filters')),
                const SizedBox(height: 8),
                Text(
                  context.strings.t('conflicts.filters_title'),
                  style: Theme.of(context).textTheme.titleLarge,
                ),
                const SizedBox(height: 12),
                content,
                const SizedBox(height: 12),
                Align(
                  alignment: Alignment.centerRight,
                  child: TextButton.icon(
                    onPressed: onReset,
                    icon: const Icon(Icons.filter_alt_off),
                    label: Text(context.strings.t('conflicts.clear_filters')),
                  ),
                ),
              ],
            ),
    );
  }
}
