import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:get_it/get_it.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/app/presentation/routing/generated/routing_tree.g.dart';
import 'package:vaultflow_app/common/widgets/controls/actions/button_control.dart';
import 'package:vaultflow_app/common/widgets/controls/inputs/text_control.dart';
import 'package:vaultflow_app/common/widgets/controls/inputs/standard_selector.dart';
import 'package:vaultflow_app/common/widgets/controls/dialogs/control_dialog.dart';
import 'package:vaultflow_app/common/widgets/containers/section.dart';
import 'package:vaultflow_app/common/widgets/layouts/constants.dart';
import 'package:vaultflow_app/common/widgets/layouts/tiled_content.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/support/presentation/cubit/issue_report_cubit.dart';
import 'package:vaultflow_app/features/support/presentation/cubit/issue_report_state.dart';
import 'package:vaultflow_app/features/support/domain/entities/issue.dart';
import 'package:vaultflow_app/features/support/domain/repositories/support_repository.dart';
import 'package:vaultflow_app/features/support/presentation/widgets/issue_category_sheet.dart';

/// Page for reporting an issue
class ReportIssuePage extends StatelessWidget {
  const ReportIssuePage({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      create: (_) => IssueReportCubit(
        repository: GetIt.I<SupportRepository>(),
      ),
      child: const _ReportIssueView(),
    );
  }
}

class _ReportIssueView extends StatefulWidget {
  const _ReportIssueView();

  @override
  State<_ReportIssueView> createState() => _ReportIssueViewState();
}

class _ReportIssueViewState extends State<_ReportIssueView> {
  final _titleController = TextEditingController();
  final _descriptionController = TextEditingController();
  final _titleFocusNode = FocusNode();
  final _descriptionFocusNode = FocusNode();

  @override
  void dispose() {
    _titleController.dispose();
    _descriptionController.dispose();
    _titleFocusNode.dispose();
    _descriptionFocusNode.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final cs = Theme.of(context).colorScheme;

    return BlocConsumer<IssueReportCubit, IssueReportState>(
      listenWhen: (previous, current) =>
          current is IssueReportSuccess || current is IssueReportError,
      listener: (context, state) {
        if (state is IssueReportSuccess) {
          ControlDialog.showSuccess(
            context,
            message: context.l10n.support_reportSuccessMessage,
          ).then((_) {
            if (mounted) {
              Navigator.of(context).pop(true);
            }
          });
        } else if (state is IssueReportError) {
          ControlDialog.showError(context, message: state.message);
        }
      },
      builder: (context, state) {
        final cubit = context.read<IssueReportCubit>();
        final formState =
            state is IssueReportForm ? state : const IssueReportForm();
        final isSubmitting = formState.isSubmitting;

        final formWidgets = <Widget>[
          ControlSection.children(
            title: null,
            itemSpacing: LayoutConstants.spacing12,
            sectionPadding: EdgeInsets.zero,
            children: [
              // Category selector
              StandardSelector(
                label: context.l10n.support_reportCategoryLabel,
                value: formState.category != null
                    ? _getCategoryLabel(context, formState.category!)
                    : null,
                icon: formState.category != null
                    ? _getCategoryIcon(formState.category!)
                    : PhosphorIcons.tag(PhosphorIconsStyle.light),
                color: formState.category != null
                    ? _getCategoryColor(formState.category!)
                    : FeatureColors.getColorFor('teal', 1),
                isSelected: formState.category != null,
                trailing: formState.category != null
                    ? IconButton(
                        icon: Icon(
                          PhosphorIcons.trash(PhosphorIconsStyle.light),
                          color: cs.error,
                        ),
                        onPressed: () => cubit.updateCategory(null),
                      )
                    : Icon(
                        PhosphorIcons.pencilSimple(PhosphorIconsStyle.light),
                        color: cs.onSurfaceVariant,
                        size: 20,
                      ),
                onTap: () => IssueCategorySheet.show(
                  context: context,
                  selectedCategory: formState.category,
                  onCategorySelected: cubit.updateCategory,
                ),
              ),
              // Title field
              TextControl(
                label: context.l10n.support_reportTitleLabel,
                controller: _titleController,
                focusNode: _titleFocusNode,
                placeholder: context.l10n.support_reportTitleHint,
                isEnabled: !isSubmitting,
                onChanged: cubit.updateTitle,
              ),
              // Description field
              TextControl(
                label: context.l10n.support_reportDescriptionLabel,
                controller: _descriptionController,
                focusNode: _descriptionFocusNode,
                placeholder: context.l10n.support_reportDescriptionHint,
                isTextarea: true,
                minLines: 3,
                maxLines: 6,
                isEnabled: !isSubmitting,
                onChanged: cubit.updateDescription,
              ),
            ],
          ),
        ];

        final actionWidgets = <Widget>[
          ControlButton(
            icon: PhosphorIcons.paperPlaneTilt(PhosphorIconsStyle.light),
            label: isSubmitting
                ? context.l10n.support_reportSubmitting
                : context.l10n.support_reportSubmit,
            variant: ButtonVariant.filled,
            isLoading: isSubmitting,
            isEnabled: formState.isValid && !isSubmitting,
            onPressed: cubit.submit,
          ),
        ];

        return PageScaffold(
          title: context.l10n.support_reportTitle,
          backRoute: Routes.profileSupport,
          loading: isSubmitting,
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

  String _getCategoryLabel(BuildContext context, IssueCategory category) {
    switch (category) {
      case IssueCategory.timestampProblem:
        return context.l10n.support_categoryTimestamp;
      case IssueCategory.bug:
        return context.l10n.support_categoryBug;
      case IssueCategory.suggestion:
        return context.l10n.support_categorySuggestion;
      case IssueCategory.other:
        return context.l10n.support_categoryOther;
    }
  }

  IconData _getCategoryIcon(IssueCategory category) {
    switch (category) {
      case IssueCategory.timestampProblem:
        return PhosphorIcons.clock(PhosphorIconsStyle.light);
      case IssueCategory.bug:
        return PhosphorIcons.bug(PhosphorIconsStyle.light);
      case IssueCategory.suggestion:
        return PhosphorIcons.lightbulb(PhosphorIconsStyle.light);
      case IssueCategory.other:
        return PhosphorIcons.dotsThree(PhosphorIconsStyle.light);
    }
  }

  Color _getCategoryColor(IssueCategory category) {
    switch (category) {
      case IssueCategory.timestampProblem:
        return FeatureColors.getColorFor('orange', 1);
      case IssueCategory.bug:
        return FeatureColors.getColorFor('red', 1);
      case IssueCategory.suggestion:
        return FeatureColors.getColorFor('blue', 1);
      case IssueCategory.other:
        return FeatureColors.getColorFor('gray', 1);
    }
  }
}

