import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/features/permissions/domain/enums/permission_type_enum.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/app/presentation/routing/generated/routing_tree.g.dart';
import 'package:vaultflow_app/common/widgets/controls/actions/button_control.dart';
import 'package:vaultflow_app/common/widgets/controls/inputs/text_control.dart';
import 'package:vaultflow_app/common/widgets/controls/dialogs/control_dialog.dart';
import 'package:vaultflow_app/common/widgets/layouts/row_layout.dart';
import 'package:vaultflow_app/features/permissions/presentation/cubit/permission_request_cubit.dart';
import 'package:vaultflow_app/common/widgets/containers/section.dart';
import 'package:vaultflow_app/common/widgets/layouts/constants.dart';
import 'package:vaultflow_app/features/permissions/presentation/widgets/permission_type_sheet.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/permission_colors.dart';
import 'package:vaultflow_app/common/widgets/layouts/tiled_content.dart';
import 'package:intl/intl.dart';
import 'package:vaultflow_app/common/widgets/controls/inputs/standard_selector.dart';
import 'package:vaultflow_app/common/widgets/controls/pickers/picker_adapters.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';

class PermissionRequestPage extends StatelessWidget {
  const PermissionRequestPage({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      create: (_) => GetIt.I<PermissionRequestCubit>()..resetForm(),
      child: const _PermissionRequestPageView(),
    );
  }
}

class _PermissionRequestPageView extends StatefulWidget {
  const _PermissionRequestPageView();

  @override
  State<_PermissionRequestPageView> createState() =>
      _PermissionRequestPageViewState();
}

class _PermissionRequestPageViewState
    extends State<_PermissionRequestPageView> {
  final _notesController = TextEditingController();
  final _notesFocusNode = FocusNode();

  @override
  void dispose() {
    _notesController.dispose();
    _notesFocusNode.dispose();
    super.dispose();
  }

  List<Widget> _buildFormFields(
    BuildContext context,
    ColorScheme cs,
    PermissionRequestState state,
    PermissionRequestCubit cubit,
  ) {
    List<Widget> children;

    if (state.selectedType == PermissionType.hourlyLeave ||
        state.selectedType == PermissionType.other) {
      children = [
        StandardSelector(
          label: context.l10n.permissions_permissionDate,
          value: state.startDate != null
              ? DateFormat.yMd().format(state.startDate!)
              : null,
          icon: PhosphorIcons.calendarBlank(PhosphorIconsStyle.light),
          color: state.startDate != null ? cs.primary : cs.onSurfaceVariant,
          isSelected: state.startDate != null,
          trailing: state.startDate != null
              ? IconButton(
                  icon: Icon(PhosphorIcons.trash(PhosphorIconsStyle.light),
                      color: cs.error),
                  onPressed: () => cubit.setStartDate(null),
                )
              : Icon(PhosphorIcons.pencilSimple(PhosphorIconsStyle.light)),
          onTap: () {
            const DefaultDatePickerAdapter()
                .show(
              context,
              initialDate: state.startDate ?? DateTime.now(),
              futureOnly: true,
            )
                .then((date) {
              if (date != null) {
                cubit.setStartDate(date);
              }
            });
          },
        ),
        ControlRow(
          children: [
            StandardSelector(
              label: context.l10n.permissions_startTime,
              value: state.startTime != null
                  ? state.startTime!.format(context)
                  : null,
              icon: PhosphorIcons.clock(PhosphorIconsStyle.light),
              color: state.startTime != null ? cs.primary : cs.onSurfaceVariant,
              isSelected: state.startTime != null,
              trailing: state.startTime != null
                  ? IconButton(
                      icon: Icon(PhosphorIcons.trash(PhosphorIconsStyle.light),
                          color: cs.error),
                      onPressed: () => cubit.setStartTime(null),
                    )
                  : Icon(PhosphorIcons.pencilSimple(PhosphorIconsStyle.light)),
              onTap: () {
                const DefaultTimePickerAdapter()
                    .show(
                  context,
                  initialTime: state.startTime ?? TimeOfDay.now(),
                )
                    .then((time) {
                  if (time != null) {
                    cubit.setStartTime(time);
                    // Automatically set end time to start time + 1 hour
                    final newHour = (time.hour + 1) % 24;
                    final newEndTime =
                        TimeOfDay(hour: newHour, minute: time.minute);
                    cubit.setEndTime(newEndTime);
                  }
                });
              },
            ),
            StandardSelector(
              label: context.l10n.permissions_endTime,
              value:
                  state.endTime != null ? state.endTime!.format(context) : null,
              icon: PhosphorIcons.clock(PhosphorIconsStyle.light),
              color: state.endTime != null
                  ? cs.primary
                  : (state.startTime != null
                      ? cs.onSurfaceVariant
                      : cs.onSurface.withValues(alpha: 0.38)),
              isSelected: state.endTime != null,
              trailing: state.endTime != null
                  ? IconButton(
                      icon: Icon(PhosphorIcons.trash(PhosphorIconsStyle.light),
                          color: cs.error),
                      onPressed: () => cubit.setEndTime(null),
                    )
                  : (state.startTime != null
                      ? Icon(
                          PhosphorIcons.pencilSimple(PhosphorIconsStyle.light))
                      : null),
              onTap: state.startTime != null
                  ? () {
                      const DefaultTimePickerAdapter()
                          .show(
                        context,
                        initialTime: state.endTime ?? TimeOfDay.now(),
                      )
                          .then((time) {
                        if (time != null) {
                          cubit.setEndTime(time);
                        }
                      });
                    }
                  : () {},
            ),
          ],
        ),
      ];
    } else if (state.selectedType == PermissionType.vacation ||
        state.selectedType == PermissionType.illness) {
      children = [
        ControlRow(
          children: [
            StandardSelector(
              label: context.l10n.permissions_startDate,
              value: state.selectedType == PermissionType.illness &&
                      state.startDate == null
                  ? DateFormat.yMd().format(DateTime.now())
                  : state.startDate != null
                      ? DateFormat.yMd().format(state.startDate!)
                      : null,
              icon: PhosphorIcons.calendarBlank(PhosphorIconsStyle.light),
              color: state.startDate != null ? cs.primary : cs.onSurfaceVariant,
              isSelected: state.startDate != null,
              trailing: state.startDate != null
                  ? IconButton(
                      icon: Icon(PhosphorIcons.trash(PhosphorIconsStyle.light),
                          color: cs.error),
                      onPressed: () => cubit.setStartDate(null),
                    )
                  : Icon(PhosphorIcons.pencilSimple(PhosphorIconsStyle.light)),
              onTap: () {
                const DefaultDatePickerAdapter()
                    .show(
                  context,
                  initialDate: state.startDate ?? DateTime.now(),
                  futureOnly: true,
                )
                    .then((date) {
                  if (date != null) {
                    cubit.setStartDate(date);
                    cubit.setEndDate(date);
                  }
                });
              },
            ),
            StandardSelector(
              label: context.l10n.permissions_endDate,
              value: state.endDate != null
                  ? DateFormat.yMd().format(state.endDate!)
                  : null,
              icon: PhosphorIcons.calendarBlank(PhosphorIconsStyle.light),
              color: state.endDate != null ? cs.primary : cs.onSurfaceVariant,
              isSelected: state.endDate != null,
              trailing: state.endDate != null
                  ? IconButton(
                      icon: Icon(PhosphorIcons.trash(PhosphorIconsStyle.light),
                          color: cs.error),
                      onPressed: () => cubit.setEndDate(null),
                    )
                  : Icon(PhosphorIcons.pencilSimple(PhosphorIconsStyle.light)),
              onTap: () {
                const DefaultDatePickerAdapter()
                    .show(
                  context,
                  initialDate: state.endDate ?? DateTime.now(),
                  futureOnly: true,
                )
                    .then((date) {
                  if (date != null) {
                    cubit.setEndDate(date);
                  }
                });
              },
            ),
          ],
        ),
      ];
    } else {
      children = const [];
    }

    final notesField = _buildNotesField(context, cs, state, cubit);
    if (notesField != null) {
      children.add(notesField);
    }

    // Wrap all fields in a single ControlSection to enforce standard spacing (12px)
    return [
      ControlSection.children(
        title: null,
        children: children,
        itemSpacing: LayoutConstants.spacing12,
        sectionPadding: EdgeInsets.zero,
      )
    ];
  }

  Widget? _buildNotesField(
    BuildContext context,
    ColorScheme cs,
    PermissionRequestState state,
    PermissionRequestCubit cubit,
  ) {
    if (!cubit.needsJustification) return null;

    return TextControl(
      label: context.l10n.permissions_justification,
      controller: _notesController,
      focusNode: _notesFocusNode,
      isTextarea: true,
      minLines: 2,
      maxLines: 5,
      maxLength: 1000,
      autovalidateMode: AutovalidateMode.onUserInteraction,
      validator: (value) {
        if (value == null || value.isEmpty) {
          return context.l10n.permissions_required;
        }
        return null;
      },
      placeholder: context.l10n.permissions_justificationPlaceholder,
      onChanged: cubit.setNotes,
    );
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    return BlocConsumer<PermissionRequestCubit, PermissionRequestState>(
      listenWhen: (previous, current) =>
          current.isSuccess ||
          (current.errorMessage != null &&
              current.errorMessage != previous.errorMessage),
      listener: (context, state) {
        if (state.isSuccess) {
          ControlDialog.showSuccess(
            context,
            message: context.l10n.permissions_requestSent,
          ).then((_) {
            if (context.mounted) {
              Navigator.of(context).pop(true);
            }
          });
        } else if (state.errorMessage != null) {
          ControlDialog.showError(
            context,
            message: state.errorMessage!,
          );
        }
      },
      builder: (context, state) {
        final cubit = context.read<PermissionRequestCubit>();

        final formWidgets = <Widget>[
          StandardSelector(
            label: context.l10n.permissions_typeLabel,
            value: state.selectedType != null
                ? PermissionTypeSheet.labelOf(state.selectedType!)
                : null,
            icon: state.selectedType != null
                ? PermissionTypeSheet.iconOf(state.selectedType!)
                : PhosphorIcons.maskSad(PhosphorIconsStyle.light),
            color: state.selectedType != null
                ? PermissionTypeSheet.colorOf(state.selectedType!)
                : PermissionProperties.vacation,
            isSelected: state.selectedType != null,
            trailing: state.selectedType != null
                ? IconButton(
                    icon: Icon(PhosphorIcons.trash(PhosphorIconsStyle.light),
                        color: cs.error),
                    onPressed: () => cubit.setPermissionType(null),
                  )
                : Icon(
                    PhosphorIcons.pencilSimple(PhosphorIconsStyle.light),
                    color: Theme.of(context).colorScheme.onSurfaceVariant,
                    size: 20,
                  ),
            onTap: () => PermissionTypeSheet.show(
              context: context,
              selectedType: state.selectedType,
              onTypeSelected: cubit.setPermissionType,
            ),
          ),
          ..._buildFormFields(context, cs, state, cubit),
        ];

        final actionWidgets = <Widget>[
          ControlButton(
            icon: PhosphorIcons.paperPlaneTilt(PhosphorIconsStyle.light),
            label: state.isSubmitting
                ? context.l10n.permissions_submitting
                : context.l10n.permissions_submitRequest,
            variant: ButtonVariant.filled,
            isLoading: state.isSubmitting,
            isEnabled: cubit.canSubmit && !state.isSubmitting,
            onPressed: cubit.submitRequest,
          ),
        ];

        return PageScaffold(
          title: context.l10n.permissions_requestTitle,
          backRoute: Routes.profilePersonalPermissions,
          loading: state.isSubmitting,
          body: TiledPageContent(
            centered: true,
            groups: [
              formWidgets,
              actionWidgets,
            ],
          ),
        );
      },
    );
  }
}

