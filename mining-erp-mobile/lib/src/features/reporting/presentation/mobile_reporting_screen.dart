import 'package:flutter/material.dart';
import 'package:mining_erp_mobile_blueprint/src/core/localization/app_strings.dart';
import 'package:mining_erp_mobile_blueprint/src/core/theme/app_theme.dart';
import 'package:mining_erp_mobile_blueprint/src/features/reporting/data/operations_reporting_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/features/reporting/domain/operations_report.dart';
import 'package:mining_erp_mobile_blueprint/src/features/shift_capture/data/api_shift_repository.dart';
import 'package:mining_erp_mobile_blueprint/src/shared/widgets/language_toggle_button.dart';
import 'package:mining_erp_mobile_blueprint/src/shared/widgets/operational_panels.dart';

class MobileReportingScreen extends StatefulWidget {
  const MobileReportingScreen({
    required this.repository,
    super.key,
  });

  final OperationsReportingRepository repository;

  @override
  State<MobileReportingScreen> createState() => _MobileReportingScreenState();
}

class _MobileReportingScreenState extends State<MobileReportingScreen> {
  String? _statusFilter;
  String? _frontFilter;
  String? _dateFrom;
  String? _dateTo;
  bool _onlyEvidenceGaps = false;
  bool _isLoading = true;
  String? _errorMessage;
  OperationsReport _report = const OperationsReport(
    metrics: OperationsReportMetrics(
      shifts: 0,
      open: 0,
      closed: 0,
      closureRate: 0,
      productions: 0,
      incidents: 0,
      evidences: 0,
      evidenceGap: 0,
      approved: 0,
    ),
    fronts: [],
    trend: [],
  );

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  Widget build(BuildContext context) {
    final compact = MediaQuery.sizeOf(context).width < 600;
    final metrics = _report.metrics;
    final availableFronts =
        _report.fronts.map((row) => row.frontId).toSet().toList()..sort();
    final topFront = _report.fronts.isEmpty ? null : _report.fronts.first;
    final trendPeak = _report.trend.fold<int>(
      1,
      (peak, row) => row.productions > peak ? row.productions : peak,
    );

    return Scaffold(
      appBar: AppBar(
        title: Text(context.strings.t('reporting.title')),
        actions: [
          const LanguageToggleButton(),
          IconButton(
            tooltip: context.strings.t('reporting.refresh'),
            onPressed: _isLoading ? null : _load,
            icon: const Icon(Icons.refresh),
          ),
        ],
      ),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 32),
        children: [
          _ReportingHero(
            metrics: metrics,
            topFront: topFront,
            trend: _report.trend,
            isLoading: _isLoading,
            compact: compact,
          ),
          const SizedBox(height: 16),
          if (_errorMessage case final message?) ...[
            OperationalHintCard(
              icon: Icons.warning_amber_rounded,
              color: context.operationalTheme.danger,
              message: message,
            ),
            const SizedBox(height: 16),
          ],
          _ReportingFilters(
            compact: compact,
            selectedStatus: _statusFilter,
            selectedFront: _frontFilter,
            dateFrom: _dateFrom,
            dateTo: _dateTo,
            availableFronts: availableFronts,
            onlyEvidenceGaps: _onlyEvidenceGaps,
            onStatusChanged: (status) {
              setState(() {
                _statusFilter = status;
              });
              _load();
            },
            onFrontChanged: (front) {
              setState(() {
                _frontFilter = front;
              });
              _load();
            },
            onEvidenceGapChanged: (value) {
              setState(() {
                _onlyEvidenceGaps = value;
              });
              _load();
            },
            onPickDateFrom: () => _pickDate(isStart: true),
            onPickDateTo: () => _pickDate(isStart: false),
            onReset: () {
              setState(() {
                _statusFilter = null;
                _frontFilter = null;
                _dateFrom = null;
                _dateTo = null;
                _onlyEvidenceGaps = false;
              });
              _load();
            },
          ),
          if (!compact) ...[
            const SizedBox(height: 16),
            _MetricsRail(metrics: metrics),
            const SizedBox(height: 20),
            _ExecutiveCallouts(
              metrics: metrics,
              topFront: topFront,
            ),
          ],
          const SizedBox(height: 20),
          SectionEyebrow(context.strings.t('reporting.trend_eyebrow')),
          const SizedBox(height: 8),
          Text(
            context.strings.t('reporting.trend_title'),
            style: Theme.of(context).textTheme.titleLarge,
          ),
          if (!compact) ...[
            const SizedBox(height: 8),
            Text(
              context.strings.t('reporting.trend_description'),
              style: Theme.of(context).textTheme.bodyMedium,
            ),
          ],
          const SizedBox(height: 14),
          if (_isLoading && metrics.shifts == 0)
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 48),
              child: Center(child: CircularProgressIndicator()),
            )
          else if (_report.trend.isEmpty)
            _ReportingEmptyState(
              title: context.strings.t('reporting.trend_empty_title'),
              message: context.strings.t('reporting.trend_empty_message'),
            )
          else
            ..._report.trend.map(
              (row) => Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: _TrendRow(
                  row: row,
                  maxProductions: trendPeak,
                ),
              ),
            ),
          const SizedBox(height: 20),
          SectionEyebrow(context.strings.t('reporting.front_command_eyebrow')),
          const SizedBox(height: 8),
          Text(
            context.strings.t('reporting.front_command_title'),
            style: Theme.of(context).textTheme.titleLarge,
          ),
          if (!compact) ...[
            const SizedBox(height: 8),
            Text(
              context.strings.t('reporting.front_command_description'),
              style: Theme.of(context).textTheme.bodyMedium,
            ),
          ],
          const SizedBox(height: 14),
          if (_report.fronts.isEmpty)
            _ReportingEmptyState(
              title: context.strings.t('reporting.front_command_empty_title'),
              message:
                  context.strings.t('reporting.front_command_empty_message'),
            )
          else
            ..._report.fronts.map(
              (row) => Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: _FrontCommandCard(row: row),
              ),
            ),
        ],
      ),
    );
  }

  Future<void> _load() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final report = await widget.repository.getOperationsReport(
        status: _statusFilter,
        frontId: _frontFilter,
        dateFrom: _dateFrom,
        dateTo: _dateTo,
        onlyEvidenceGaps: _onlyEvidenceGaps,
      );

      if (!mounted) {
        return;
      }

      setState(() {
        _report = report;
      });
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
          _isLoading = false;
        });
      }
    }
  }

  Future<void> _pickDate({required bool isStart}) async {
    final currentValue = isStart ? _dateFrom : _dateTo;
    final initialDate = currentValue == null
        ? DateTime.now()
        : DateTime.tryParse(currentValue) ?? DateTime.now();
    final picked = await showDatePicker(
      context: context,
      initialDate: initialDate,
      firstDate: DateTime(2020),
      lastDate: DateTime.now().add(const Duration(days: 365)),
    );

    if (picked == null || !mounted) {
      return;
    }

    final value = _dateOnly(picked);
    setState(() {
      if (isStart) {
        _dateFrom = value;
        if (_dateTo != null && _dateTo!.compareTo(value) < 0) {
          _dateTo = value;
        }
      } else {
        _dateTo = value;
        if (_dateFrom != null && _dateFrom!.compareTo(value) > 0) {
          _dateFrom = value;
        }
      }
    });
    await _load();
  }

  String _dateOnly(DateTime value) {
    final month = value.month.toString().padLeft(2, '0');
    final day = value.day.toString().padLeft(2, '0');
    return '${value.year}-$month-$day';
  }
}

class _ReportingHero extends StatelessWidget {
  const _ReportingHero({
    required this.metrics,
    required this.topFront,
    required this.trend,
    required this.isLoading,
    required this.compact,
  });

  final OperationsReportMetrics metrics;
  final OperationsFrontReport? topFront;
  final List<OperationsTrendReport> trend;
  final bool isLoading;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;
    final trendStart = trend.isEmpty ? null : trend.first.date;
    final trendEnd = trend.isEmpty ? null : trend.last.date;
    final topFrontSummary = compact
        ? (topFront?.frontId ??
            context.strings.t('reporting.hero_top_front_empty'))
        : topFront == null
            ? context.strings.t('reporting.hero_top_front_empty')
            : context.strings
                .t('reporting.hero_top_front')
                .replaceAll('{front}', topFront!.frontId)
                .replaceAll('{productions}', '${topFront!.productions}')
                .replaceAll('{gap}', '${topFront!.evidenceGap}');

    return Container(
      padding: EdgeInsets.all(compact ? 14 : 20),
      decoration: BoxDecoration(
        color: ops.hero,
        borderRadius: BorderRadius.circular(6),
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
                      context.strings.t('reporting.hero_eyebrow'),
                      color: Colors.white.withValues(alpha: 0.74),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      '${metrics.shifts} ${context.strings.t('reporting.hero_summary')}',
                      style: (compact
                              ? Theme.of(context).textTheme.titleLarge
                              : Theme.of(context).textTheme.headlineMedium)
                          ?.copyWith(
                        color: Colors.white,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      topFrontSummary,
                      style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                            color: Colors.white.withValues(alpha: 0.78),
                          ),
                    ),
                  ],
                ),
              ),
              if (!compact) ...[
                const SizedBox(width: 12),
                StatusBadge(
                  label: isLoading
                      ? context.strings.t('reporting.hero_refreshing')
                      : context.strings.t('reporting.hero_observed'),
                  active: true,
                  color: isLoading ? ops.warning : ops.accentStrong,
                  icon: isLoading ? Icons.sync : Icons.visibility,
                ),
              ],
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
                      '${metrics.closureRate}% ${context.strings.t('reporting.hero_closure')}',
                  active: true,
                  color: ops.accentStrong,
                ),
                StatusBadge(
                  label:
                      '${metrics.evidenceGap} ${context.strings.t('reporting.hero_gap')}',
                  active: metrics.evidenceGap > 0,
                  color: metrics.evidenceGap == 0 ? Colors.white : ops.warning,
                ),
                StatusBadge(
                  label:
                      '${metrics.open} ${context.strings.t('reporting.hero_open_summary')}',
                  active: metrics.open == 0,
                  color: metrics.open == 0 ? ops.accent : ops.warning,
                ),
              ],
            )
          else
            Row(
              children: [
                Expanded(
                  child: HeroSignal(
                    value: '${metrics.closureRate}%',
                    label: context.strings.t('reporting.hero_closure'),
                    emphasisColor: ops.accentStrong,
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: HeroSignal(
                    value: '${metrics.evidenceGap}',
                    label: context.strings.t('reporting.hero_gap'),
                    emphasisColor:
                        metrics.evidenceGap == 0 ? Colors.white : ops.warning,
                  ),
                ),
              ],
            ),
          if (!compact) const SizedBox(height: 16),
          if (!compact)
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                StatusBadge(
                  label:
                      '${metrics.open} ${context.strings.t('reporting.hero_open_summary')}',
                  active: metrics.open == 0,
                  color: metrics.open == 0 ? ops.accent : ops.warning,
                ),
                if (trendStart != null)
                  StatusBadge(
                    label: trendStart == trendEnd
                        ? trendStart
                        : '$trendStart -> $trendEnd',
                    icon: Icons.calendar_today,
                  ),
              ],
            ),
        ],
      ),
    );
  }
}

class _ReportingFilters extends StatelessWidget {
  const _ReportingFilters({
    required this.compact,
    required this.selectedStatus,
    required this.selectedFront,
    required this.dateFrom,
    required this.dateTo,
    required this.availableFronts,
    required this.onlyEvidenceGaps,
    required this.onStatusChanged,
    required this.onFrontChanged,
    required this.onEvidenceGapChanged,
    required this.onPickDateFrom,
    required this.onPickDateTo,
    required this.onReset,
  });

  final bool compact;
  final String? selectedStatus;
  final String? selectedFront;
  final String? dateFrom;
  final String? dateTo;
  final List<String> availableFronts;
  final bool onlyEvidenceGaps;
  final ValueChanged<String?> onStatusChanged;
  final ValueChanged<String?> onFrontChanged;
  final ValueChanged<bool> onEvidenceGapChanged;
  final VoidCallback onPickDateFrom;
  final VoidCallback onPickDateTo;
  final VoidCallback onReset;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;
    final content = Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (!compact) ...[
          Text(
            context.strings.t('reporting.filters_hint'),
            style: Theme.of(context).textTheme.bodyMedium,
          ),
          const SizedBox(height: 12),
        ],
        Wrap(
          spacing: 8,
          runSpacing: 8,
          children: [
            ChoiceChip(
              label: Text(context.strings.t('dashboard.all')),
              selected: selectedStatus == null,
              onSelected: (_) => onStatusChanged(null),
            ),
            ChoiceChip(
              label: Text(context.strings.t('dashboard.open')),
              selected: selectedStatus == 'open',
              onSelected: (_) => onStatusChanged('open'),
            ),
            ChoiceChip(
              label: Text(context.strings.t('dashboard.closed')),
              selected: selectedStatus == 'closed',
              onSelected: (_) => onStatusChanged('closed'),
            ),
            FilterChip(
              label: Text(context.strings.t('reporting.only_gaps')),
              selected: onlyEvidenceGaps,
              onSelected: onEvidenceGapChanged,
            ),
          ],
        ),
        const SizedBox(height: 12),
        Row(
          children: [
            Expanded(
              child: OutlinedButton.icon(
                onPressed: onPickDateFrom,
                icon: const Icon(Icons.calendar_today),
                label: Text(dateFrom ?? context.strings.t('reporting.from')),
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: OutlinedButton.icon(
                onPressed: onPickDateTo,
                icon: const Icon(Icons.event_available),
                label: Text(dateTo ?? context.strings.t('reporting.to')),
              ),
            ),
          ],
        ),
        const SizedBox(height: 12),
        DropdownButtonFormField<String>(
          initialValue: selectedFront,
          decoration: InputDecoration(
            labelText: context.strings.t('reporting.front'),
          ),
          items: [
            DropdownMenuItem<String>(
              value: null,
              child: Text(context.strings.t('reporting.all_fronts')),
            ),
            ...availableFronts.map(
              (front) => DropdownMenuItem<String>(
                value: front,
                child: Text(front),
              ),
            ),
          ],
          onChanged: onFrontChanged,
        ),
      ],
    );

    return OperationalSurface(
      backgroundColor: ops.surfaceAlt,
      child: compact
          ? Theme(
              data: Theme.of(context).copyWith(
                dividerColor: Colors.transparent,
              ),
              child: ExpansionTile(
                tilePadding: EdgeInsets.zero,
                childrenPadding: EdgeInsets.zero,
                title: Text(
                  context.strings.t('reporting.filters_title'),
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                subtitle: null,
                trailing: TextButton.icon(
                  onPressed: onReset,
                  icon: const Icon(Icons.filter_alt_off),
                  label: Text(context.strings.t('reporting.clear')),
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
                Row(
                  children: [
                    Expanded(
                      child: SectionEyebrow(
                        context.strings.t('reporting.filters_title'),
                      ),
                    ),
                    TextButton.icon(
                      onPressed: onReset,
                      icon: const Icon(Icons.filter_alt_off),
                      label: Text(context.strings.t('reporting.clear')),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                content,
              ],
            ),
    );
  }
}

class _MetricsRail extends StatelessWidget {
  const _MetricsRail({
    required this.metrics,
  });

  final OperationsReportMetrics metrics;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;

    return GridView.count(
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      crossAxisCount: 2,
      mainAxisSpacing: 12,
      crossAxisSpacing: 12,
      childAspectRatio: 1.12,
      children: [
        TelemetryTile(
          label: context.strings.t('dashboard.production'),
          value: '${metrics.productions}',
          unit: context.strings.t('dashboard.records'),
          statusLabel: context.strings.t('reporting.production_status'),
        ),
        TelemetryTile(
          label: context.strings.t('dashboard.incidents'),
          value: '${metrics.incidents}',
          statusLabel: metrics.incidents == 0
              ? context.strings.t('dashboard.clean')
              : context.strings.t('reporting.incidents_status'),
          statusColor: metrics.incidents == 0 ? ops.accent : ops.warning,
        ),
        TelemetryTile(
          label: context.strings.t('dashboard.evidence'),
          value: '${metrics.evidences}',
          unit: context.strings.t('dashboard.attachments'),
          statusLabel: metrics.evidenceGap == 0
              ? context.strings.t('reporting.evidence_covered')
              : context.strings.t('reporting.evidence_gap'),
          statusColor: metrics.evidenceGap == 0 ? ops.accent : ops.warning,
        ),
        TelemetryTile(
          label: context.strings.t('shift.review_validation'),
          value: '${metrics.approved}',
          unit: context.strings.t('reporting.approved'),
          statusLabel: context.strings.t('reporting.validation_status'),
        ),
      ],
    );
  }
}

class _ExecutiveCallouts extends StatelessWidget {
  const _ExecutiveCallouts({
    required this.metrics,
    required this.topFront,
  });

  final OperationsReportMetrics metrics;
  final OperationsFrontReport? topFront;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;

    return Row(
      children: [
        Expanded(
          child: OperationalSurface(
            backgroundColor: ops.surfaceAlt,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                SectionEyebrow(context.strings.t('reporting.focus')),
                const SizedBox(height: 8),
                Text(
                  metrics.evidenceGap == 0
                      ? context.strings.t('reporting.focus_ok')
                      : context.strings.t('reporting.focus_gap'),
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                const SizedBox(height: 6),
                Text(
                  metrics.evidenceGap == 0
                      ? context.strings.t('reporting.focus_ok_message')
                      : context.strings
                          .t('reporting.focus_gap_message')
                          .replaceAll('{count}', '${metrics.evidenceGap}'),
                  style: Theme.of(context).textTheme.bodyMedium,
                ),
              ],
            ),
          ),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: OperationalSurface(
            backgroundColor: ops.surfaceAlt,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                SectionEyebrow(context.strings.t('reporting.lead_front')),
                const SizedBox(height: 8),
                Text(
                  topFront?.frontId ??
                      context.strings.t('reporting.no_lead_front'),
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                const SizedBox(height: 6),
                Text(
                  topFront == null
                      ? context.strings.t('reporting.lead_front_empty')
                      : context.strings
                          .t('reporting.lead_front_summary')
                          .replaceAll('{closed}', '${topFront!.closed}')
                          .replaceAll(
                            '{productions}',
                            '${topFront!.productions}',
                          )
                          .replaceAll('{approved}', '${topFront!.approved}'),
                  style: Theme.of(context).textTheme.bodyMedium,
                ),
              ],
            ),
          ),
        ),
      ],
    );
  }
}

class _TrendRow extends StatelessWidget {
  const _TrendRow({
    required this.row,
    required this.maxProductions,
  });

  final OperationsTrendReport row;
  final int maxProductions;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;
    final widthFactor = maxProductions == 0
        ? 0.08
        : (row.productions / maxProductions).clamp(0.08, 1.0);

    return OperationalSurface(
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
                      row.date,
                      style: Theme.of(context).textTheme.titleMedium,
                    ),
                    const SizedBox(height: 6),
                    Text(
                      '${row.shifts} turnos · ${row.closed} cierres · ${row.incidents} incidencias',
                      style: Theme.of(context).textTheme.bodyMedium,
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 12),
              StatusBadge(
                label: '${row.productions} prod',
                active: row.closed >= row.shifts && row.shifts > 0,
                color: row.closed >= row.shifts && row.shifts > 0
                    ? ops.accent
                    : ops.warning,
                icon: row.closed >= row.shifts && row.shifts > 0
                    ? Icons.trending_up
                    : Icons.timeline,
              ),
            ],
          ),
          const SizedBox(height: 14),
          Container(
            height: 12,
            decoration: BoxDecoration(
              color: ops.surface,
              borderRadius: BorderRadius.circular(999),
              border: Border.all(color: ops.border),
            ),
            child: FractionallySizedBox(
              widthFactor: widthFactor,
              alignment: Alignment.centerLeft,
              child: Container(
                decoration: BoxDecoration(
                  color: ops.accentStrong,
                  borderRadius: BorderRadius.circular(999),
                ),
              ),
            ),
          ),
          const SizedBox(height: 10),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              StatusBadge(
                label: '${row.evidences} evidencias',
                icon: Icons.attach_file,
              ),
              StatusBadge(
                label: '${row.incidents} incidencias',
                icon: Icons.report,
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _FrontCommandCard extends StatelessWidget {
  const _FrontCommandCard({
    required this.row,
  });

  final OperationsFrontReport row;

  @override
  Widget build(BuildContext context) {
    final ops = context.operationalTheme;

    return OperationalSurface(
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
                      row.frontId,
                      style: Theme.of(context).textTheme.titleLarge,
                    ),
                    const SizedBox(height: 6),
                    Text(
                      '${row.shifts} turnos observados con ${row.closed} cierres y ${row.open} abiertos.',
                      style: Theme.of(context).textTheme.bodyMedium,
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 12),
              StatusBadge(
                label: row.evidenceGap == 0
                    ? 'Cubierto'
                    : '${row.evidenceGap} gap',
                active: row.evidenceGap == 0,
                color: row.evidenceGap == 0 ? ops.accent : ops.warning,
                icon:
                    row.evidenceGap == 0 ? Icons.verified : Icons.priority_high,
              ),
            ],
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                  child:
                      _MiniMetric(label: 'Prod', value: '${row.productions}')),
              Expanded(
                  child: _MiniMetric(label: 'Inc', value: '${row.incidents}')),
              Expanded(
                  child: _MiniMetric(label: 'Evd', value: '${row.evidences}')),
              Expanded(
                  child: _MiniMetric(label: 'OK', value: '${row.approved}')),
            ],
          ),
        ],
      ),
    );
  }
}

class _MiniMetric extends StatelessWidget {
  const _MiniMetric({
    required this.label,
    required this.value,
  });

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          value,
          style: Theme.of(context).textTheme.titleLarge,
        ),
        const SizedBox(height: 4),
        SectionEyebrow(label),
      ],
    );
  }
}

class _ReportingEmptyState extends StatelessWidget {
  const _ReportingEmptyState({
    required this.title,
    required this.message,
  });

  final String title;
  final String message;

  @override
  Widget build(BuildContext context) {
    return OperationalSurface(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            title,
            style: Theme.of(context).textTheme.titleMedium,
          ),
          const SizedBox(height: 8),
          Text(
            message,
            style: Theme.of(context).textTheme.bodyMedium,
          ),
        ],
      ),
    );
  }
}
