import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:intl/intl.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activity.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activity_assignee.dart';
import 'package:vaultflow_app/features/activities/domain/entities/employee.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/auth_cubit.dart';
import 'package:vaultflow_app/features/auth/presentation/cubit/auth_state.dart';
import 'package:vaultflow_app/common/widgets/common_widgets.dart';
import 'package:vaultflow_app/features/activities/presentation/widgets/team_details_sheet.dart';
import 'package:vaultflow_app/features/activities/presentation/widgets/fleet_details_sheet.dart';
import 'package:vaultflow_app/features/activities/presentation/widgets/vehicle_details_sheet.dart';
import 'package:vaultflow_app/features/activities/presentation/widgets/employee_detail_sheet.dart';
import 'package:vaultflow_app/features/activities/presentation/widgets/employee_hours_sheet.dart';

class DailyActivityDetailsSheet extends StatelessWidget {
  final Activity activity;
  final BuildContext parentContext;

  const DailyActivityDetailsSheet({
    super.key,
    required this.activity,
    required this.parentContext,
  });

  static Future<void> show(BuildContext context, Activity activity) async {
    await SheetScaffold.showSheet(
      context: context,
      builder: (sheetContext) => DailyActivityDetailsSheet(
        activity: activity,
        parentContext: context,
      ),
    );
  }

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

    final ticket = activity.ticket;
    final job = activity.job;

    return SheetScaffold(
      title: context.l10n.activities_detailTitle,
      children: [
        _buildStatusHeader(context, cs),

        ControlSection.children(
          title: context.l10n.activities_workDetails,
          itemSpacing: 12,
          sectionPadding: const EdgeInsets.symmetric(vertical: 0),
          children: [
            // DYNAMIC SECTION: JOB OR TICKET
            if (ticket != null)
              StandardSelector(
                label: context.l10n.activities_ticket,
                value: ticket.formattedCode,
                subtitle: ticket.description,
                icon: PhosphorIcons.ticket(PhosphorIconsStyle.light),
                isSelected: false,
                onTap: () {},
              )
            else if (job != null)
              StandardSelector(
                label: context.l10n.activities_job,
                value: job.formattedCode,
                subtitle: job.description,
                icon: PhosphorIcons.briefcase(PhosphorIconsStyle.light),
                isSelected: false,
                onTap: () {},
              ),

            // Activity type
            if (activity.type != null)
              StandardSelector(
                label: context.l10n.activities_activityType,
                value: activity.type?.description ?? '-',
                icon: PhosphorIcons.tag(PhosphorIconsStyle.light),
                isSelected: false,
                onTap: () {},
              ),

            // Customer (Dynamic source)
            _buildCustomerSelector(context),

            // Responsible (Dynamic source)
            _buildResponsibleSelector(context, cs),
          ],
        ),

        // Personal Hours Section
        _buildPersonalHoursSection(context),

        // Logistics Section
        ControlSection.children(
          title: context.l10n.activities_logistics,
          itemSpacing: 12,
          sectionPadding: const EdgeInsets.symmetric(vertical: 0),
          children: [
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
            _buildTeamSelector(context, cs),
            _buildFleetSelector(context, cs),
            _buildNotesSection(context, cs),
          ],
        ),
      ],
    );
  }

  // --- Helper Selectors per Ticket/Job ---

  Widget _buildCustomerSelector(BuildContext context) {
    final ticket = activity.ticket;
    final job = activity.job;
    final customer = isTicket ? ticket?.customer : job?.customer;

    if (customer == null || customer.name.isEmpty) {
      return const SizedBox.shrink();
    }

    return StandardSelector(
      label: context.l10n.activities_client,
      value: customer.name,
      icon: PhosphorIcons.buildings(PhosphorIconsStyle.light),
      isSelected: false,
      onTap: () {},
    );
  }

  Widget _buildResponsibleSelector(BuildContext context, ColorScheme cs) {
    final ticket = activity.ticket;
    // Se è un ticket, mostriamo l'utente del ticket, altrimenti il responsabile dell'attività
    final responsibleName =
        isTicket ? ticket?.user?.name : activity.responsible?.fullName;

    if (responsibleName == null || responsibleName.isEmpty) {
      return const SizedBox.shrink();
    }

    return StandardSelector(
        label: context.l10n.activities_responsible,
        value: responsibleName.toUpperCase(),
        icon: PhosphorIcons.userCircle(PhosphorIconsStyle.light),
        isSelected: false,
        trailing: activity.responsible != null
            ? Icon(
                PhosphorIcons.caretRight(PhosphorIconsStyle.light),
                size: 18,
                color: cs.onSurfaceVariant,
              )
            : null,
        onTap: activity.responsible != null
            ? () {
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
              }
            : () => {});
  }

  bool get isTicket => activity.ticket != null;

  // --- Altri componenti estratti per pulizia ---

  Widget _buildPersonalHoursSection(BuildContext context) {
    return Builder(builder: (context) {
      final authState = context.read<AuthCubit>().state;
      String? currentEmployeeId;
      if (authState is AuthAuthenticated && authState.user.dipendente != null) {
        currentEmployeeId = authState.user.dipendente!.id.toString();
      }

      ActivityAssignee? myAssignee;
      if (currentEmployeeId != null) {
        try {
          myAssignee = activity.assignees.firstWhere(
              (a) => a.employee?.id.toString() == currentEmployeeId);
        } catch (_) {}
      }

      final now = DateTime.now();
      final today = DateTime(now.year, now.month, now.day);
      final relevantSchedules = (myAssignee?.orariLavorativi ?? []).where((s) {
        try {
          final date = DateTime.parse(s.start);
          return DateUtils.isSameDay(date, today);
        } catch (_) {
          return false;
        }
      }).toList();

      if (relevantSchedules.isEmpty) return const SizedBox.shrink();

      String formatTime(String dateTimeStr) {
        try {
          return DateFormat('HH:mm').format(DateTime.parse(dateTimeStr));
        } catch (_) {
          return dateTimeStr;
        }
      }

      if (relevantSchedules.length == 1) {
        final schedule = relevantSchedules.first;
        return ControlSection.children(
          title: context.l10n.activities_myHours,
          itemSpacing: 12,
          sectionPadding: const EdgeInsets.symmetric(vertical: 0),
          children: [
            ControlRow(
              children: [
                StandardSelector(
                  label: context.l10n.activities_startTime,
                  value: formatTime(schedule.start),
                  icon: PhosphorIcons.clock(PhosphorIconsStyle.light),
                  isSelected: false,
                  onTap: () {},
                ),
                StandardSelector(
                  label: context.l10n.activities_endTime,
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

      return ControlSection.children(
        title: context.l10n.activities_myHours,
        itemSpacing: 12,
        sectionPadding: const EdgeInsets.symmetric(vertical: 0),
        children: [
          ControlButton(
            label: context.l10n.activities_viewHours,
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
                      schedules: relevantSchedules,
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
    });
  }

  Widget _buildTeamSelector(BuildContext context, ColorScheme cs) {
    if (activity.assignees.isEmpty) return const SizedBox.shrink();

    return StandardSelector(
      label: context.l10n.activities_team,
      value: activity.assignees.length == 1
          ? activity.assignees.first.employee?.fullName.toUpperCase() ?? '-'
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
        _openSubSheet(
          sheetContext: context,
          showSubSheet: (safeContext) {
            if (capturedParentContext.mounted) {
              final assignees = capturedActivity.assignees;
              if (assignees.length == 1 && assignees.first.employee != null) {
                EmployeeDetailSheet.show(
                  safeContext,
                  employee: assignees.first.employee!,
                  role: context.l10n.activities_employee,
                  onBack: () => DailyActivityDetailsSheet.show(
                      capturedParentContext, capturedActivity),
                );
              } else {
                final employees = assignees
                    .map((a) => a.employee)
                    .whereType<Employee>()
                    .toList();
                TeamDetailsSheet.show(
                  safeContext,
                  employees: employees,
                  title: context.l10n.activities_team,
                  responsibleId: capturedActivity.responsible?.id,
                  onBack: () => DailyActivityDetailsSheet.show(
                      capturedParentContext, capturedActivity),
                );
              }
            }
          },
        );
      },
    );
  }

  Widget _buildFleetSelector(BuildContext context, ColorScheme cs) {
    if (activity.vehicles == null || activity.vehicles!.isEmpty)
      return const SizedBox.shrink();

    final vehicles = activity.vehicles!;
    final isSingle = vehicles.length == 1;
    final singleVehicle = isSingle ? vehicles.first : null;

    final displayValue = isSingle
        ? "#${singleVehicle?.vehicle?.vehicleNumber} - ${singleVehicle?.vehicle?.plate}"
        : context.l10n.activities_vehiclesCount(vehicles.length);

    return StandardSelector(
      label: isSingle
          ? context.l10n.activities_vehicle
          : context.l10n.activities_vehicles,
      value: displayValue.toUpperCase(),
      subtitle: isSingle ? singleVehicle?.vehicle?.description : null,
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
        _openSubSheet(
          sheetContext: context,
          showSubSheet: (safeContext) {
            if (capturedParentContext.mounted) {
              if (isSingle) {
                VehicleDetailsSheet.show(
                  safeContext,
                  vehicle: singleVehicle!,
                  onBack: () => DailyActivityDetailsSheet.show(
                      capturedParentContext, capturedActivity),
                );
              } else {
                FleetDetailsSheet.show(
                  safeContext,
                  vehicles: capturedActivity.vehicles!,
                  title: context.l10n.activities_vehicles,
                  onBack: () => DailyActivityDetailsSheet.show(
                      capturedParentContext, capturedActivity),
                );
              }
            }
          },
        );
      },
    );
  }

  Widget _buildNotesSection(BuildContext context, ColorScheme cs) {
    if (activity.notes == null || activity.notes!.isEmpty)
      return const SizedBox.shrink();
    final referenceDate = activity.planning?.start ?? DateTime.now();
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
          Text(context.l10n.activities_notes.toUpperCase(),
              style: Theme.of(context)
                  .textTheme
                  .labelSmall
                  ?.copyWith(color: cs.primary, fontWeight: FontWeight.bold)),
          const SizedBox(height: 8),
          ...relevantNotes.map((note) => Container(
                width: double.infinity,
                padding: const EdgeInsets.all(12),
                margin: const EdgeInsets.only(bottom: 8),
                decoration: BoxDecoration(
                    color: cs.surfaceContainerHigh,
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(color: cs.outlineVariant)),
                child: Text(note.description,
                    style: Theme.of(context)
                        .textTheme
                        .bodyMedium
                        ?.copyWith(color: cs.onSurface)),
              )),
        ],
      ),
    );
  }

  String _formatDate(DateTime? date) =>
      date == null ? '-' : DateFormat('dd/MM/yyyy').format(date);
  String _formatTime(DateTime? date) =>
      date == null ? '--:--' : DateFormat('HH:mm').format(date);
  Widget _buildStatusHeader(BuildContext context, ColorScheme cs) =>
      const SizedBox.shrink();
}

