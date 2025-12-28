import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:intl/intl.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow/core/localization/l10n_extensions.dart';
import 'package:vaultflow/features/activities/domain/entities/activity.dart';
import 'package:vaultflow/features/activities/domain/entities/activity_assignee.dart';
import 'package:vaultflow/features/activities/domain/entities/employee.dart';
import 'package:vaultflow/features/auth/data/models/employee_model.dart';

import 'package:vaultflow/features/auth/presentation/cubit/auth_cubit.dart';
import 'package:vaultflow/features/auth/presentation/cubit/auth_state.dart';
import 'package:vaultflow/common/widgets/common_widgets.dart';
import 'package:vaultflow/features/activities/presentation/widgets/team_details_sheet.dart';
import 'package:vaultflow/features/activities/presentation/widgets/fleet_details_sheet.dart';
import 'package:vaultflow/features/activities/presentation/widgets/vehicle_details_sheet.dart';
import 'package:vaultflow/features/activities/presentation/widgets/employee_detail_sheet.dart';
import 'package:vaultflow/features/activities/presentation/widgets/employee_hours_sheet.dart';

/// DailyActivityDetailsSheet - Summary view with drill-down navigation
///
/// Displays general activity info at a glance.
/// Each row is tappable and opens a detail sheet for more information.
///
/// Pattern: Main sheet → Detail sheets (Team, Vehicles, Responsible, etc.)
/// Following the pattern from activities_filter_sheet.dart for proper context handling.
class DailyActivityDetailsSheet extends StatelessWidget {
  final Activity activity;
  final BuildContext parentContext;

  const DailyActivityDetailsSheet({
    super.key,
    required this.activity,
    required this.parentContext,
  });

  /// Show the sheet - captures parent context for back navigation
  static Future<void> show(BuildContext context, Activity activity) async {
    await SheetScaffold.showSheet(
      context: context,
      builder: (sheetContext) => DailyActivityDetailsSheet(
        activity: activity,
        parentContext: context, // Pass the page context, not sheet context
      ),
    );
  }

  /// Opens a sub-sheet with proper back navigation
  /// Pops current sheet, then shows sub-sheet using parentContext
  void _openSubSheet({
    required BuildContext sheetContext,
    required void Function(BuildContext) showSubSheet,
  }) {
    SheetScaffold.replaceSheet(
      context: sheetContext,
      showNext: showSubSheet,
    );
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    return SheetScaffold(
      title: context.l10n.activities_detailTitle,
      children: [
        // Status Header
        _buildStatusHeader(context, cs),

        // Work Details Section
        ControlSection.children(
          title: context.l10n.activities_workDetails,
          sectionPadding: const EdgeInsets.symmetric(vertical: 0),
          children: [
            // Job Info
            if (activity.job != null)
              StandardSelector(
                label: context.l10n.activities_job,
                value: activity.job?.formattedCode,
                subtitle: activity.job?.description,
                icon: PhosphorIcons.briefcase(PhosphorIconsStyle.light),
                isSelected: false,
                onTap: () {},
              ),
            // Activity type
            if (activity.type != null)
              StandardSelector(
                label: context.l10n.activities_activityType,
                value: activity.type?.description ?? '-1',
                icon: PhosphorIcons.tag(PhosphorIconsStyle.light),
                isSelected: false,
                onTap: () {},
              ),
            // Customer
            if (activity.job?.customer != null)
              StandardSelector(
                label: context.l10n.activities_client,
                value: activity.job!.customer!.name,
                icon: PhosphorIcons.buildings(PhosphorIconsStyle.light),
                isSelected: false,
                onTap: () {},
              ),
            // Responsible - opens employee detail sheet
            if (activity.responsible != null)
              StandardSelector(
                label: context.l10n.activities_responsible,
                value: activity.responsible!.fullName.toUpperCase(),
                icon: PhosphorIcons.userCircle(PhosphorIconsStyle.light),
                isSelected: false,
                trailing: Icon(
                  PhosphorIcons.caretRight(PhosphorIconsStyle.light),
                  size: 18,
                  color: cs.onSurfaceVariant,
                ),
                onTap: () {
                  final capturedActivity = activity;
                  final capturedParentContext = parentContext;
                  final roleLabel = context.l10n.activities_responsible;
                  _openSubSheet(
                    sheetContext: context,
                    showSubSheet: (safeContext) {
                      if (capturedParentContext.mounted) {
                        EmployeeDetailSheet.show(
                          safeContext,
                          employee: capturedActivity.responsible!,
                          role: roleLabel,
                          onBack: () => DailyActivityDetailsSheet.show(
                            capturedParentContext,
                            capturedActivity,
                          ),
                        );
                      }
                    },
                  );
                },
              ),
          ],
        ),

        // Personal Hours Section (only show if user is an assignee with hours)
        Builder(builder: (context) {
          // Get current user ID
          final authState = context.read<AuthCubit>().state;
          String? currentEmployeeId;
          if (authState is AuthAuthenticated &&
              authState.user.dipendente != null) {
            currentEmployeeId = authState.user.dipendente!.id.toString();
          }

          // Find current user's assignee record (pivot data)
          ActivityAssignee? myAssignee;
          if (currentEmployeeId != null) {
            try {
              myAssignee = activity.assignees.firstWhere(
                  (a) => a.employee?.id.toString() == currentEmployeeId);
            } catch (_) {}
          }

          // Filter schedules for the valid date context
          // Since this is a "Daily" activity sheet, we should prioritize relevant days.
          // Rule: If Activity has a specific date key (usually derived from planning or title, but lacking that, we assume "today" context if browsed as such)
          // The user specifically requested "Solo quelli di oggi". We use DateTime.now() as default filter context
          // or activity start if it's a single day activity.
          final now = DateTime.now();
          final today = DateTime(now.year, now.month, now.day);

          final relevantSchedules =
              (myAssignee?.orariLavorativi ?? []).where((s) {
            try {
              final date = DateTime.parse(s.start);
              return DateUtils.isSameDay(date, today);
            } catch (_) {
              return false;
            }
          }).toList();

          // Only show if user has work schedules for TODAY (filtered)
          if (relevantSchedules.isEmpty) {
            return const SizedBox.shrink();
          }

          final schedules = relevantSchedules;

          // Helper to format time
          String formatTime(String dateTimeStr) {
            try {
              return DateFormat('HH:mm').format(DateTime.parse(dateTimeStr));
            } catch (_) {
              return dateTimeStr;
            }
          }

          // If only 1 period: show ControlRow with start/end times directly
          if (schedules.length == 1) {
            final schedule = schedules.first;
            return ControlSection.children(
              title: context.l10n.activities_myHours,
              sectionPadding: const EdgeInsets.symmetric(vertical: 0),
              children: [
                ControlRow(
                  children: [
                    StandardSelector(
                      label: context.l10n
                          .activities_startTime, // "Dalle" ideally but using localization
                      value: formatTime(schedule.start),
                      icon: PhosphorIcons.clock(PhosphorIconsStyle.light),
                      isSelected: false,
                      onTap: () {},
                    ),
                    StandardSelector(
                      label: context.l10n
                          .activities_endTime, // "Alle" ideally but using localization
                      value: formatTime(schedule.end),
                      icon: PhosphorIcons.clock(PhosphorIconsStyle.light),
                      isSelected: false,
                      onTap: () {},
                    ),
                  ],
                ),
              ],
            );
          }

          // Multiple periods: show ControlButton that opens EmployeeHoursSheet
          return ControlSection.children(
            title: context.l10n.activities_myHours,
            sectionPadding: const EdgeInsets.symmetric(vertical: 0),
            children: [
              ControlButton(
                label: context.l10n.activities_viewHours, // "Visualizza orari"
                icon: PhosphorIcons.clockUser(PhosphorIconsStyle.regular),
                variant: ButtonVariant.outlined,
                onPressed: () {
                  final capturedActivity = activity;
                  final capturedParentContext = parentContext;

                  _openSubSheet(
                    sheetContext: context,
                    showSubSheet: (safeContext) {
                      if (capturedParentContext.mounted) {
                        EmployeeHoursSheet.show(
                          safeContext,
                          schedules: schedules, // Already filtered
                          onBack: () => DailyActivityDetailsSheet.show(
                            capturedParentContext,
                            capturedActivity,
                          ),
                        );
                      }
                    },
                  );
                },
              ),
            ],
          );
        }),

        // Logistics Section
        ControlSection.children(
          title: context.l10n.activities_logistics,
          sectionPadding: const EdgeInsets.symmetric(vertical: 0),
          children: [
            // Date fields (Start/End)
            ControlRow(
              children: [
                StandardSelector(
                  label: context.l10n.activities_startDate,
                  value: _formatDate(activity.planning?.start),
                  icon: PhosphorIcons.calendarBlank(PhosphorIconsStyle.light),
                  isSelected: false,
                  onTap: () {},
                ),
                StandardSelector(
                  label: context.l10n.activities_endDate,
                  value: _formatDate(activity.planning?.end),
                  icon: PhosphorIcons.calendarBlank(PhosphorIconsStyle.light),
                  isSelected: false,
                  onTap: () {},
                ),
              ],
            ),
            ControlRow(
              children: [
                StandardSelector(
                  label: context.l10n.activities_startTime,
                  value: _formatTime(activity.planning?.start),
                  icon: PhosphorIcons.clock(PhosphorIconsStyle.light),
                  isSelected: false,
                  onTap: () {},
                ),
                StandardSelector(
                  label: context.l10n.activities_endTime,
                  value: _formatTime(activity.planning?.end),
                  icon: PhosphorIcons.clock(PhosphorIconsStyle.light),
                  isSelected: false,
                  onTap: () {},
                ),
              ],
            ),
            // Team Section - opens team details sheet
            if (activity.assignees.isNotEmpty)
              StandardSelector(
                label: context.l10n.activities_team,
                value: activity.assignees.length == 1
                    ? "${activity.assignees.first.employee?.fullName.toUpperCase() ?? '-'}${activity.assignees.first.employee is EmployeeModel ? (activity.assignees.first.employee as EmployeeModel).statusSuffix : ''}"
                    : context.l10n
                        .activities_membersCount(activity.assignees.length)
                        .toUpperCase(),
                icon: PhosphorIcons.users(PhosphorIconsStyle.light),
                isSelected: false,
                trailing: Icon(
                  PhosphorIcons.caretRight(PhosphorIconsStyle.light),
                  size: 18,
                  color: cs.onSurfaceVariant,
                ),
                onTap: () {
                  final capturedActivity = activity;
                  final capturedParentContext = parentContext;
                  final teamTitle = context.l10n.activities_team;
                  final assignees = activity.assignees;

                  _openSubSheet(
                    sheetContext: context,
                    showSubSheet: (safeContext) {
                      if (capturedParentContext.mounted) {
                        if (assignees.length == 1 &&
                            assignees.first.employee != null) {
                          // Single employee: go directly to employee details
                          EmployeeDetailSheet.show(
                            safeContext,
                            employee: assignees.first.employee!,
                            role: context.l10n.activities_employee,
                            onBack: () => DailyActivityDetailsSheet.show(
                              capturedParentContext,
                              capturedActivity,
                            ),
                          );
                        } else {
                          // Multiple employees: show team list
                          final employees = capturedActivity.assignees
                              .map((a) => a.employee)
                              .whereType<Employee>()
                              .toList();
                          TeamDetailsSheet.show(
                            safeContext,
                            employees: employees,
                            title: teamTitle,
                            responsibleId: capturedActivity.responsible?.id,
                            onBack: () => DailyActivityDetailsSheet.show(
                              capturedParentContext,
                              capturedActivity,
                            ),
                          );
                        }
                      }
                    },
                  );
                },
              ),
            // Vehicles Section - opens vehicles details sheet
            if (activity.vehicles != null && activity.vehicles!.isNotEmpty)
              Builder(builder: (context) {
                final vehicles = activity.vehicles!;
                final isSingle = vehicles.length == 1;
                final singleVehicle = isSingle ? vehicles.first : null;

                // Build display value for single vehicle: #NUM - TARGA
                String displayValue;
                if (isSingle) {
                  final numero = singleVehicle?.vehicle?.vehicleNumber;
                  final targa = singleVehicle?.vehicle?.plate;
                  if (numero != null && targa != null) {
                    displayValue = '#$numero - $targa';
                  } else {
                    displayValue = targa ??
                        singleVehicle?.vehicle?.description ??
                        context.l10n.activities_vehiclesCount(1);
                  }
                } else {
                  displayValue =
                      context.l10n.activities_vehiclesCount(vehicles.length);
                }

                return StandardSelector(
                  label: isSingle
                      ? context.l10n.activities_vehicle
                      : context.l10n.activities_vehicles,
                  value: displayValue.toUpperCase(),
                  subtitle:
                      isSingle ? singleVehicle?.vehicle?.description : null,
                  icon: PhosphorIcons.car(PhosphorIconsStyle.light),
                  isSelected: false,
                  trailing: Icon(
                    PhosphorIcons.caretRight(PhosphorIconsStyle.light),
                    size: 18,
                    color: cs.onSurfaceVariant,
                  ),
                  onTap: () {
                    final capturedActivity = activity;
                    final capturedParentContext = parentContext;
                    final vehiclesTitle = context.l10n.activities_vehicles;
                    _openSubSheet(
                      sheetContext: context,
                      showSubSheet: (safeContext) {
                        if (capturedParentContext.mounted) {
                          if (isSingle) {
                            // Single vehicle: go directly to vehicle details
                            VehicleDetailsSheet.show(
                              safeContext,
                              vehicle: singleVehicle!,
                              onBack: () => DailyActivityDetailsSheet.show(
                                capturedParentContext,
                                capturedActivity,
                              ),
                            );
                          } else {
                            // Multiple vehicles: show fleet list
                            FleetDetailsSheet.show(
                              safeContext,
                              vehicles: capturedActivity.vehicles!,
                              title: vehiclesTitle,
                              onBack: () => DailyActivityDetailsSheet.show(
                                capturedParentContext,
                                capturedActivity,
                              ),
                            );
                          }
                        }
                      },
                    );
                  },
                );
              }),
            // Notes Section
            if (activity.notes != null && activity.notes!.isNotEmpty)
              Builder(builder: (context) {
                final referenceDate =
                    activity.planning?.start ?? DateTime.now();

                final relevantNotes = activity.notes!.where((n) {
                  try {
                    final date = DateTime.parse(n.date);
                    return DateUtils.isSameDay(date, referenceDate);
                  } catch (_) {
                    return false;
                  }
                }).toList();

                if (relevantNotes.isEmpty) return const SizedBox.shrink();

                return Padding(
                  padding: const EdgeInsets.only(top: 16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        context.l10n.activities_notes.toUpperCase(),
                        style: Theme.of(context).textTheme.labelSmall?.copyWith(
                              color: cs.primary,
                              fontWeight: FontWeight.bold,
                            ),
                      ),
                      const SizedBox(height: 8),
                      ...relevantNotes.map((note) => Container(
                            width: double.infinity,
                            padding: const EdgeInsets.all(12),
                            margin: const EdgeInsets.only(bottom: 8),
                            decoration: BoxDecoration(
                              color: cs.surfaceContainerHigh,
                              borderRadius: BorderRadius.circular(8),
                              border: Border.all(color: cs.outlineVariant),
                            ),
                            child: Text(
                              note.description,
                              style: Theme.of(context)
                                  .textTheme
                                  .bodyMedium
                                  ?.copyWith(
                                    color: cs.onSurface,
                                  ),
                            ),
                          )),
                    ],
                  ),
                );
              }),
          ],
        ),
      ],
    );
  }

  String _formatDate(DateTime? date) {
    if (date == null) return '-';
    return DateFormat('dd/MM/yyyy').format(date);
  }

  String _formatTime(DateTime? date) {
    if (date == null) return '--:--';
    return DateFormat('HH:mm').format(date);
  }

  Widget _buildStatusHeader(BuildContext context, ColorScheme cs) {
    return const SizedBox.shrink();
  }
}
