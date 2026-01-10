import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/controls/inputs/control_sheet.dart';
import 'package:vaultflow_app/common/widgets/controls/inputs/standard_selector.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/support/domain/entities/issue.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

class IssueCategorySheet {
  const IssueCategorySheet._();

  static Future<void> show({
    required BuildContext context,
    required IssueCategory? selectedCategory,
    required ValueChanged<IssueCategory?> onCategorySelected,
  }) async {
    await SheetScaffold.showSheet(
      context: context,
      builder: (sheetContext) => _CategorySheetContent(
        selectedCategory: selectedCategory,
        onCategorySelected: (category) {
          onCategorySelected(category);
          Navigator.pop(sheetContext);
        },
      ),
    );
  }

  // Helpers exposed for public usage
  static String labelOf(BuildContext context, IssueCategory c) => switch (c) {
        IssueCategory.timestampProblem =>
          context.l10n.support_categoryTimestamp,
        IssueCategory.bug => context.l10n.support_categoryBug,
        IssueCategory.suggestion => context.l10n.support_categorySuggestion,
        IssueCategory.other => context.l10n.support_categoryOther,
      };

  static IconData iconOf(IssueCategory c) => switch (c) {
        IssueCategory.timestampProblem =>
          PhosphorIcons.clock(PhosphorIconsStyle.light),
        IssueCategory.bug => PhosphorIcons.bug(PhosphorIconsStyle.light),
        IssueCategory.suggestion =>
          PhosphorIcons.lightbulb(PhosphorIconsStyle.light),
        IssueCategory.other =>
          PhosphorIcons.dotsThree(PhosphorIconsStyle.light),
      };

  static Color colorOf(IssueCategory c) => switch (c) {
        IssueCategory.timestampProblem =>
          FeatureColors.getColorFor('orange', 1),
        IssueCategory.bug => FeatureColors.getColorFor('red', 1),
        IssueCategory.suggestion => FeatureColors.getColorFor('blue', 1),
        IssueCategory.other => FeatureColors.getColorFor('gray', 1),
      };
}

class _CategorySheetContent extends StatelessWidget {
  final IssueCategory? selectedCategory;
  final ValueChanged<IssueCategory> onCategorySelected;

  const _CategorySheetContent({
    required this.selectedCategory,
    required this.onCategorySelected,
  });

  @override
  Widget build(BuildContext context) {
    return SheetScaffold(
      title: context.l10n.support_reportCategoryLabel,
      actionLabel: context.l10n.common_back,
      actionIcon: PhosphorIcons.arrowLeft(PhosphorIconsStyle.light),
      onAction: () => Navigator.pop(context),
      children: IssueCategory.values.map((category) {
        return StandardSelector(
          label: IssueCategorySheet.labelOf(context, category),
          icon: IssueCategorySheet.iconOf(category),
          color: IssueCategorySheet.colorOf(category),
          isSelected: selectedCategory == category,
          onTap: () => onCategorySelected(category),
        );
      }).toList(),
    );
  }
}

