import 'dart:async';
import 'dart:io';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/common/widgets/app_bars/modern_app_bar.dart';
import 'package:vaultflow_app/common/widgets/containers/section.dart';
import 'package:vaultflow_app/common/widgets/containers/offcanvas.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_notifications/cubit/notification_debug_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_notifications/cubit/notification_debug_state.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/common/widgets/layouts/row_layout.dart';
import 'package:vaultflow_app/common/widgets/controls/inputs/standard_selector.dart';
import 'package:intl/intl.dart';
import 'package:vaultflow_app/common/widgets/controls/actions/detail_button_control.dart';
import 'package:vaultflow_app/common/widgets/controls/actions/button_control.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_notifications/widgets/pending_notification_card.dart';
import 'package:vaultflow_app/common/widgets/controls/pickers/picker_adapters.dart';
import 'package:vaultflow_app/common/widgets/containers/bordered_box.dart';
import 'package:vaultflow_app/core/notifications/domain/models/pending_notification.dart';

class NotificationDebugPage extends StatelessWidget {
  const NotificationDebugPage({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      create: (_) =>
          GetIt.I<NotificationDebugCubit>()..checkPendingNotifications(),
      child: const _NotificationDebugView(),
    );
  }
}

class _NotificationDebugView extends StatefulWidget {
  const _NotificationDebugView();

  @override
  State<_NotificationDebugView> createState() => _NotificationDebugViewState();
}

class _NotificationDebugViewState extends State<_NotificationDebugView> {
  DateTime? _scheduledFor1Min;
  DateTime? _scheduledFor5Min;
  Timer? _countdownTimer;

  // Custom schedule state
  DateTime? _customDate;
  TimeOfDay? _customTime;
  bool _withActions = false;

  @override
  void initState() {
    super.initState();
    _startCountdownTimer();
  }

  @override
  void dispose() {
    _countdownTimer?.cancel();
    super.dispose();
  }

  void _startCountdownTimer() {
    _countdownTimer = Timer.periodic(const Duration(seconds: 1), (timer) {
      _updateCountdowns();
    });
  }

  void _updateCountdowns() {
    setState(() {
      if (_scheduledFor1Min != null &&
          DateTime.now().isAfter(_scheduledFor1Min!)) {
        _scheduledFor1Min = null;
      }
      if (_scheduledFor5Min != null &&
          DateTime.now().isAfter(_scheduledFor5Min!)) {
        _scheduledFor5Min = null;
      }
    });
  }

  String _formatDuration(DateTime target) {
    final diff = target.difference(DateTime.now());
    if (diff.isNegative) return '';
    return '${diff.inMinutes}:${(diff.inSeconds % 60).toString().padLeft(2, '0')}';
  }

  void _scheduleNotification(BuildContext context, {required int seconds}) {
    context.read<NotificationDebugCubit>().scheduleNotification(
          title: context.l10n.debug_notification_title,
          body: context.l10n.debug_notification_body,
          seconds: seconds,
          withActions: _withActions,
        );

    setState(() {
      if (seconds == 5) {
        _scheduledFor1Min = DateTime.now().add(const Duration(seconds: 5));
      } else if (seconds == 60) {
        _scheduledFor5Min = DateTime.now().add(const Duration(seconds: 60));
      }
    });
  }

  void _scheduleCustom(BuildContext context) {
    if (_customDate == null || _customTime == null) return;

    final now = DateTime.now();
    final scheduledDate = DateTime(
      _customDate!.year,
      _customDate!.month,
      _customDate!.day,
      _customTime!.hour,
      _customTime!.minute,
    );

    if (scheduledDate.isAfter(now)) {
      final diff = scheduledDate.difference(now);
      _scheduleNotification(context, seconds: diff.inSeconds);
      // Reset custom fields optionally, or keep them
      // setState(() { _customDate = null; _customTime = null; });
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(context.l10n.debug_notification_past_date_error),
          backgroundColor: Theme.of(context).colorScheme.errorContainer,
        ),
      );
    }
  }

  void _showPendingOffcanvas(
      BuildContext context, List<PendingNotification> pendingNotifications) {
    final cubit = context.read<NotificationDebugCubit>();

    ControlOffcanvas.show(
      context: context,
      title: context.l10n.debug_notification_pending_title,
      isFullWidth: true,
      child: BlocProvider.value(
        value: cubit,
        child: pendingNotifications.isEmpty
            ? Center(
                child: Text(context.l10n.debug_notification_no_pending),
              )
            : ListView.separated(
                itemCount: pendingNotifications.length,
                separatorBuilder: (context, index) => const SizedBox(height: 8),
                itemBuilder: (context, index) {
                  final notif = pendingNotifications[index];

                  return PendingNotificationCard(
                    id: notif.id,
                    title: notif.title,
                    body: notif.body,
                    payload: notif.parsedPayload,
                    canForce: true,
                    onForce: (id) {
                      // Use hasActions directly from the model (auto-injected by core)
                      cubit.forceNotification(id, notif.title, notif.body,
                          withActions: notif.hasActions);
                      Navigator.pop(context);
                    },
                    onCancel: (id) {
                      cubit.cancelNotification(id);
                      Navigator.pop(context);
                    },
                  );
                },
              ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final l10n = context.l10n;

    return BlocListener<NotificationDebugCubit, NotificationDebugState>(
      listener: (context, state) {
        if (state is NotificationDebugSuccess) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(state.message),
              backgroundColor: theme.colorScheme.tertiary,
            ),
          );
        } else if (state is NotificationDebugError) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(l10n.debug_errorPrefix(state.error)),
              backgroundColor: theme.colorScheme.error,
            ),
          );
        }
      },
      child: TiledPageScaffold(
        title: l10n.debug_notification_title,
        showBackButton: true,
        actions: [
          IconButtonSpec(
            icon: PhosphorIcons.bellRinging(PhosphorIconsStyle.light),
            onPressed: () {
              final state = context.read<NotificationDebugCubit>().state;
              if (state is NotificationDebugLoaded) {
                _showPendingOffcanvas(context, state.pendingNotifications);
              } else {
                context
                    .read<NotificationDebugCubit>()
                    .checkPendingNotifications()
                    .then((_) {
                  // ignore: use_build_context_synchronously
                  final newState = context.read<NotificationDebugCubit>().state;
                  if (newState is NotificationDebugLoaded && context.mounted) {
                    _showPendingOffcanvas(
                        context, newState.pendingNotifications);
                  }
                });
              }
            },
            tooltip: l10n.debug_notification_pendingTooltip, // Fixed key
          ),
          IconButtonSpec(
            icon: PhosphorIcons.trash(PhosphorIconsStyle.light),
            onPressed: () =>
                context.read<NotificationDebugCubit>().cancelAllNotifications(),
            tooltip: l10n.debug_notification_cancelAllTooltip, // Fixed key
          ),
        ],
        header: const [],
        groups: [
          [
            ControlSection.children(
              title: l10n.debug_notification_immediateSection, // Fixed key
              children: [
                ControlButton(
                  label: l10n.debug_notification_showNow,
                  onPressed: () => context
                      .read<NotificationDebugCubit>()
                      .showImmediateNotification(
                        title: l10n.debug_notification_title,
                        body: l10n.debug_notification_body,
                      ),
                  variant: ButtonVariant.filled,
                ),
                ControlButton(
                  label: l10n.debug_notification_immediateWithActions,
                  onPressed: () => context
                      .read<NotificationDebugCubit>()
                      .showImmediateNotification(
                        title: l10n.debug_notification_title,
                        body: l10n.debug_notification_body,
                        withActions: true,
                      ),
                  variant: ButtonVariant.outlined,
                ),
              ],
            ),
          ],
          [
            ControlSection.children(
              title: l10n.debug_notification_scheduledSection, // Fixed key
              children: [
                DetailButtonControl(
                  detail: _scheduledFor1Min != null
                      ? _formatDuration(_scheduledFor1Min!)
                      : '',
                  label: l10n.debug_notification_schedule_5s,
                  onPressed: _scheduledFor1Min == null
                      ? () => _scheduleNotification(context, seconds: 5)
                      : null,
                  isEnabled: _scheduledFor1Min == null,
                  variant: ButtonVariant.filled,
                ),
                DetailButtonControl(
                  detail: _scheduledFor5Min != null
                      ? _formatDuration(_scheduledFor5Min!)
                      : '',
                  label: l10n.debug_notification_schedule_1m,
                  onPressed: _scheduledFor5Min == null
                      ? () => _scheduleNotification(context, seconds: 60)
                      : null,
                  isEnabled: _scheduledFor5Min == null,
                  variant: ButtonVariant.filled,
                ),
              ],
            ),
            ControlSection.children(
              title: l10n.debug_notification_customScheduleSection,
              children: [
                InkWell(
                  onTap: () => setState(() => _withActions = !_withActions),
                  borderRadius: BorderRadius.circular(12),
                  child: BorderedBox(
                    label: l10n.debug_notification_withActions,
                    labelIcon:
                        PhosphorIcons.lightning(PhosphorIconsStyle.light),
                    labelIconColor:
                        _withActions ? cs.primary : cs.onSurfaceVariant,
                    borderColor: _withActions
                        ? cs.primary
                        : cs.outlineVariant.withValues(alpha: 0.5),
                    backgroundColor: _withActions
                        ? cs.primary.withValues(alpha: 0.15)
                        : cs.surfaceContainerLow,
                    isHighlighted: _withActions,
                    trailing: Padding(
                      padding: const EdgeInsets.only(right: 8),
                      child: Switch(
                        value: _withActions,
                        onChanged: (value) =>
                            setState(() => _withActions = value),
                        activeThumbColor: cs.primary,
                      ),
                    ),
                    hasContent: false,
                    child: const SizedBox.shrink(),
                  ),
                ),
                ControlRow(
                  children: [
                    StandardSelector(
                      label: l10n.debug_notification_date,
                      value: _customDate != null
                          ? DateFormat('dd/MM/yyyy').format(_customDate!)
                          : null,
                      icon:
                          PhosphorIcons.calendarBlank(PhosphorIconsStyle.light),
                      color: _customDate != null
                          ? cs.primary
                          : cs.onSurfaceVariant,
                      isSelected: _customDate != null,
                      trailing: _customDate != null
                          ? IconButton(
                              icon: Icon(
                                  PhosphorIcons.trash(PhosphorIconsStyle.light),
                                  color: cs.error),
                              onPressed: () {
                                setState(() => _customDate = null);
                              },
                            )
                          : Icon(PhosphorIcons.pencilSimple(
                              PhosphorIconsStyle.light)),
                      onTap: () async {
                        final date =
                            await const DefaultDatePickerAdapter().show(
                          context,
                          initialDate: _customDate ?? DateTime.now(),
                          futureOnly: true,
                        );
                        if (date != null) {
                          setState(() => _customDate = date);
                        }
                      },
                    ),
                    StandardSelector(
                      label: l10n.debug_notification_time,
                      value: _customTime != null
                          ? _customTime!.format(context)
                          : null,
                      icon: PhosphorIcons.clock(PhosphorIconsStyle.light),
                      color: _customTime != null
                          ? cs.primary
                          : (_customDate != null
                              ? cs.onSurfaceVariant
                              : cs.onSurface.withValues(alpha: 0.38)),
                      isSelected: _customTime != null,
                      trailing: _customTime != null
                          ? IconButton(
                              icon: Icon(
                                  PhosphorIcons.trash(PhosphorIconsStyle.light),
                                  color: cs.error),
                              onPressed: () {
                                setState(() => _customTime = null);
                              },
                            )
                          : (_customDate != null
                              ? Icon(PhosphorIcons.pencilSimple(
                                  PhosphorIconsStyle.light))
                              : null),
                      onTap: () async {
                        if (_customDate == null) return;
                        final time =
                            await const DefaultTimePickerAdapter().show(
                          context,
                          initialTime: _customTime,
                        );
                        if (time != null) {
                          setState(() => _customTime = time);
                        }
                      },
                    ),
                  ],
                ),
                ControlButton(
                  label: l10n.debug_notification_custom_button,
                  onPressed: (_customDate != null && _customTime != null)
                      ? () => _scheduleCustom(context)
                      : null,
                  isEnabled: _customDate != null && _customTime != null,
                  variant: ButtonVariant.filled,
                ),
              ],
            ),
          ],
          [
            ControlSection.children(
              title: l10n.debug_notification_diagnosticsSection,
              children: [
                DetailButtonControl(
                  detail: context.read<NotificationDebugCubit>().debugTimezone,
                  label: l10n.debug_notification_timezoneDetection,
                  onPressed: null,
                  isEnabled: false, // Just for display
                  variant: ButtonVariant.outlined,
                ),
                if (Platform.isAndroid)
                  ControlButton(
                    label: l10n.debug_notification_requestExactAlarm,
                    onPressed: () => context
                        .read<NotificationDebugCubit>()
                        .checkPermissions(),
                    variant: ButtonVariant.filled,
                  ),
              ],
            ),
          ],
        ],
      ),
    );
  }
}

