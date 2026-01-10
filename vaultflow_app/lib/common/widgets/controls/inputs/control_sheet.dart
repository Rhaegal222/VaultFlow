// lib/core/ui/controls/inputs/control_sheet.dart

import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/common/widgets/controls/base/control_size.dart';
import '../controls.dart';

/// Modello per un'opzione selezionabile.
@immutable
class OptionItem {
  final String? value;
  final String label;
  final IconData? leading;
  final Color? color;

  const OptionItem({
    required this.value,
    required this.label,
    this.leading,
    this.color,
  });
}

/// Modello per una sezione di opzioni o widget custom.
@immutable
class OptionSection {
  final String? header;
  final List<OptionItem> items;
  final List<Widget>? customWidgets;

  const OptionSection({
    this.header,
    this.items = const [],
    this.customWidgets,
  }) : assert(
          items.length > 0 || customWidgets != null,
          'Either items or customWidgets must be provided',
        );

  /// Crea una sezione con solo widget custom
  const OptionSection.widgets({
    this.header,
    required this.customWidgets,
  }) : items = const [];

  /// Crea una sezione con solo option items
  const OptionSection.items({
    this.header,
    required this.items,
  }) : customWidgets = null;
}

/// Controllo di selezione con bottom sheet modale.
///
/// Può essere usato in due modi:
/// 1. Widget completo (pulsante + bottom sheet automatica)
/// 2. Solo bottom sheet tramite `ControlSheet.show()`
@immutable
class ControlSheet extends UiControl {
  /// Valore corrente selezionato.
  final String? value;

  /// Testo da mostrare quando non c'è valore selezionato.
  final String? hint;

  /// Sottotitolo opzionale (mostrato quando non c'è valore).
  final String? subtitle;

  /// Titolo della bottom sheet (default: "Seleziona").
  final String? sheetTitle;

  /// Sezioni di opzioni da mostrare nella sheet.
  final List<OptionSection> sections;

  /// Callback quando viene selezionato un valore.
  final ValueChanged<String> onChanged;

  /// Label per l'azione nell'header della sheet (es: "Resetta").
  final String actionLabel;

  /// Callback per l'azione nell'header della sheet.
  final VoidCallback? onAction;

  /// Icona per l'azione nell'header della sheet.
  final IconData actionIcon;

  /// Icona leading.
  final IconData icon;

  /// Colore accent per icone e testo selezionato.
  final Color color;

  /// Builder personalizzato per il trailing icon (opzionale).
  final Widget Function(bool selected)? trailingBuilder;

  /// Callback opzionale per sovrascrivere il comportamento al tap.
  /// Se fornito, la bottom sheet standard non verrà mostrata automaticamente.
  final VoidCallback? onTapOverride;

  const ControlSheet({
    super.key,
    required super.label,
    required this.sections,
    required this.onChanged,
    required this.icon,
    required this.color,
    required this.actionLabel,
    required this.onAction,
    required this.actionIcon,
    this.value,
    this.hint,
    this.subtitle,
    this.sheetTitle,
    this.trailingBuilder,
    this.onTapOverride,
    super.isEnabled = true,
    super.isDestructive = false,
    super.wrapWithDecorator = true,
    super.pillText,
    super.pillColor,
    super.size = ControlSize.full,
  });

  /// Mostra la bottom sheet di selezione senza widget wrapper.
  ///
  /// Uso:
  /// ```
  /// final result = await ControlSheet.show(
  ///   context: context,
  ///   title: 'Ordina per',
  ///   sections: [...],
  ///   currentValue: 'date_desc',
  ///   actionLabel: 'Resetta',
  ///   onAction: () { ... },
  /// );
  /// ```
  static Future<String?> show({
    required BuildContext context,
    required String title,
    required List<OptionSection> sections,
    required String actionLabel,
    required VoidCallback? onAction,
    required IconData actionIcon,
    String? currentValue,
  }) async {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    return await showModalBottomSheet<String>(
      context: context,
      useRootNavigator: true,
      isScrollControlled: true,
      useSafeArea: true,
      backgroundColor: cs.surface,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => _SelectionSheetView(
        title: title,
        sections: sections,
        value: currentValue,
        actionLabel: actionLabel,
        onAction: onAction,
        actionIcon: actionIcon,
      ),
    );
  }

  @override
  Widget buildCore(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final effectiveColor = isDestructive
        ? cs.error
        : (isEnabled ? color : cs.onSurface.withValues(alpha: 0.4));
    final hasValue = value != null;

    return Material(
      color: Colors.transparent,
      child: InkWell(
        borderRadius: BorderRadius.circular(LayoutConstants.radius16),
        onTap: isEnabled ? (onTapOverride ?? () => _openSheet(context)) : null,
        child: Padding(
          padding: const EdgeInsets.all(LayoutConstants.spacing16),
          child: Row(
            children: [
              _buildIconContainer(effectiveColor),
              const SizedBox(width: LayoutConstants.spacing12),
              Expanded(
                child: _buildTextContent(context, hasValue),
              ),
              trailingBuilder != null
                  ? trailingBuilder!(hasValue)
                  : Icon(
                      PhosphorIcons.caretDown(PhosphorIconsStyle.light),
                      color: isEnabled
                          ? cs.onSurfaceVariant
                          : cs.onSurface.withValues(alpha: 0.4),
                      size: 20,
                    ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildIconContainer(Color effectiveColor) {
    return Container(
      width: 48,
      height: 48,
      decoration: BoxDecoration(
        color: color.withValues(alpha: isEnabled ? 0.1 : 0.05),
        borderRadius: BorderRadius.circular(LayoutConstants.radius12),
      ),
      child: Icon(icon, color: effectiveColor, size: 24),
    );
  }

  Widget _buildTextContent(
    BuildContext context,
    bool hasValue,
  ) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    final displayValue = _labelOf(value) ?? hint ?? subtitle ?? 'Seleziona';
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      mainAxisSize: MainAxisSize.min,
      children: [
        AnimatedDefaultTextStyle(
          duration: LayoutConstants.shortDuration,
          style: tt.titleMedium!.copyWith(
            fontSize: hasValue ? 14 : 16,
            color: isEnabled
                ? (hasValue ? cs.onSurfaceVariant : cs.onSurface)
                : cs.onSurfaceVariant,
            fontWeight: hasValue ? FontWeight.w500 : FontWeight.w600,
          ),
          child: Text(label!),
        ),
        const SizedBox(height: 2),
        AnimatedDefaultTextStyle(
          duration: LayoutConstants.shortDuration,
          style: tt.bodyMedium!.copyWith(
            fontSize: hasValue ? 16 : 13,
            color: hasValue
                ? (isEnabled ? cs.primary : cs.primary.withValues(alpha: 0.4))
                : cs.onSurfaceVariant,
            fontWeight: hasValue ? FontWeight.w600 : FontWeight.normal,
          ),
          child: Text(
            displayValue,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
        ),
      ],
    );
  }

  Future<void> _openSheet(BuildContext context) async {
    final selected = await ControlSheet.show(
      context: context,
      title: sheetTitle ?? 'Seleziona',
      sections: sections,
      currentValue: value,
      actionLabel: actionLabel,
      onAction: onAction,
      actionIcon: actionIcon,
    );

    if (selected != null) {
      onChanged(selected);
    }
  }

  String? _labelOf(String? v) {
    if (v == null) return null;
    for (final s in sections) {
      for (final it in s.items) {
        if (it.value == v) return it.label;
      }
    }
    return null;
  }
}

/// Widget pubblico riutilizzabile per bottom sheet con layout standard.
/// Include: SafeArea, grabber, header con action opzionale, divider e contenuto scrollabile.
class SheetScaffold extends StatelessWidget {
  final String title;
  final String? actionLabel;
  final IconData? actionIcon;
  final VoidCallback? onAction;
  final VoidCallback? onBack;
  final List<Widget> children;
  final EdgeInsets? contentPadding;

  const SheetScaffold({
    super.key,
    required this.title,
    required this.children,
    this.actionIcon,
    this.actionLabel,
    this.onAction,
    this.onBack,
    this.contentPadding,
  });

  static Future<T?> showSheet<T>({
    required BuildContext context,
    required WidgetBuilder builder,
  }) async {
    final cs = Theme.of(context).colorScheme;
    return showModalBottomSheet<T>(
      context: context,
      useRootNavigator: true,
      isScrollControlled: true,
      useSafeArea: true,
      backgroundColor: cs.surface,
      constraints: BoxConstraints(
        maxHeight: MediaQuery.of(context).size.height * 0.9,
      ),
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
      ),
      builder: builder,
    );
  }

  static void replaceSheet({
    required BuildContext context,
    required void Function(BuildContext safeContext) showNext,
  }) {
    final navigator = Navigator.of(context);
    navigator.pop();
    showNext(navigator.context);
  }

  List<Widget> _buildSpacedChildren() {
    final spacedChildren = <Widget>[];
    for (var i = 0; i < children.length; i++) {
      spacedChildren.add(children[i]);
      if (i < children.length - 1) {
        spacedChildren.add(
          const SizedBox(height: LayoutConstants.spacing12),
        );
      }
    }
    return spacedChildren;
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final tt = theme.textTheme;

    final effectiveLabel = actionLabel ??
        (onBack != null ? context.l10n.common_back : context.l10n.common_close);

    final effectiveIcon = actionIcon ??
        (onBack != null
            ? PhosphorIcons.arrowLeft(PhosphorIconsStyle.light)
            : PhosphorIcons.x(PhosphorIconsStyle.light));

    final effectiveAction = onAction ??
        (onBack != null
            ? () {
                Navigator.of(context).pop();
                onBack!();
              }
            : () => Navigator.of(context).pop());

    // Safe Area padding calculation
    final safeBottom = MediaQuery.of(context).padding.bottom / 1.5;

    return SafeArea(
      bottom: false,
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          const SizedBox(height: 8),
          const _Grabber(),
          Padding(
            padding: const EdgeInsets.all(16),
            child: Row(
              children: [
                Text(
                  title,
                  style: tt.titleLarge?.copyWith(fontWeight: FontWeight.w700),
                ),
                const Spacer(),
                TextButton.icon(
                  onPressed: effectiveAction,
                  icon: Icon(effectiveIcon),
                  label: Text(effectiveLabel),
                ),
              ],
            ),
          ),
          const Divider(height: 1),
          Flexible(
            child: ListView(
              padding: (contentPadding ?? const EdgeInsets.all(16))
                  .copyWith(bottom: 16 + safeBottom),
              shrinkWrap: true,
              children: _buildSpacedChildren(),
            ),
          ),
        ],
      ),
    );
  }
}

class _SelectionSheetView extends StatelessWidget {
  final String title;
  final List<OptionSection> sections;
  final String? value;
  final String actionLabel;
  final VoidCallback? onAction;
  final IconData actionIcon;

  const _SelectionSheetView({
    required this.title,
    required this.sections,
    required this.value,
    required this.actionIcon,
    required this.actionLabel,
    required this.onAction,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final tt = theme.textTheme;

    final safeBottom = MediaQuery.of(context).padding.bottom;

    return SafeArea(
      bottom: false,
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          const SizedBox(height: 8),
          const _Grabber(),
          Padding(
            padding: const EdgeInsets.all(16),
            child: Row(
              children: [
                Text(
                  title,
                  style: tt.titleLarge?.copyWith(fontWeight: FontWeight.w700),
                ),
                const Spacer(),
                if (onAction != null)
                  TextButton.icon(
                    onPressed: onAction,
                    icon: Icon(actionIcon),
                    label: Text(actionLabel),
                  ),
              ],
            ),
          ),
          const Divider(height: 1),
          Flexible(
            child: ListView.builder(
              shrinkWrap: true,
              padding: EdgeInsets.only(
                top: LayoutConstants.spacing16,
                bottom: LayoutConstants.spacing8 + safeBottom,
              ),
              itemCount: sections.length,
              itemBuilder: (context, i) => _SectionList(
                section: sections[i],
                selectedValue: value,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _SectionList extends StatelessWidget {
  final OptionSection section;
  final String? selectedValue;

  const _SectionList({
    required this.section,
    required this.selectedValue,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final tt = theme.textTheme;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if ((section.header ?? '').trim().isNotEmpty)
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 6),
            child: Text(
              section.header!,
              style: tt.labelLarge?.copyWith(
                color: tt.bodySmall?.color,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        if (section.customWidgets != null)
          ...section.customWidgets!
        else
          ...section.items.map((item) {
            final selected = item.value == selectedValue;
            return _OptionTile(
              item: item,
              selected: selected,
            );
          }),
      ],
    );
  }
}

class _OptionTile extends StatelessWidget {
  final OptionItem item;
  final bool selected;

  const _OptionTile({
    required this.item,
    required this.selected,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;
    final itemColor = item.color ?? cs.primary;

    return Padding(
      padding: const EdgeInsets.symmetric(
        horizontal: LayoutConstants.spacing12,
        vertical: LayoutConstants.spacing4,
      ),
      child: InkWell(
        borderRadius: BorderRadius.circular(12),
        onTap: () => Navigator.of(context).pop(item.value),
        child: Container(
          decoration: selected
              ? BoxDecoration(
                  color: cs.surfaceContainerLow,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(
                    color: cs.outlineVariant.withValues(alpha: 0.5),
                    width: 1,
                  ),
                )
              : null,
          child: ListTile(
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(12),
            ),
            leading: _IconBadge(
              icon: item.leading,
              color: itemColor,
            ),
            title: Text(
              item.label,
              style: tt.bodyLarge?.copyWith(
                fontWeight: selected ? FontWeight.w600 : FontWeight.normal,
              ),
            ),
            trailing: selected ? Icon(Icons.check, color: cs.primary) : null,
          ),
        ),
      ),
    );
  }
}

class _IconBadge extends StatelessWidget {
  final IconData? icon;
  final Color color;

  const _IconBadge({
    required this.icon,
    required this.color,
  });

  @override
  Widget build(BuildContext context) {
    if (icon == null) return const SizedBox(width: 40, height: 40);

    return Container(
      width: 40,
      height: 40,
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.15),
        borderRadius: BorderRadius.circular(LayoutConstants.radius12),
      ),
      alignment: Alignment.center,
      child: Icon(icon, color: color, size: 22),
    );
  }
}

class _Grabber extends StatelessWidget {
  const _Grabber();

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    return Container(
      width: 44,
      height: 5,
      margin: const EdgeInsets.only(bottom: 8),
      decoration: BoxDecoration(
        color: cs.onSurface.withValues(alpha: 0.2),
        borderRadius: BorderRadius.circular(3),
      ),
    );
  }
}

