// lib/core/ui/controls/layout/horizontal_section_control.dart

import 'package:flutter/material.dart';

typedef HorizontalItemBuilder<T> = Widget Function(
    BuildContext context, T item);

/// Sezione con header (titolo + sottotitolo + trailing) e contenuto scrollabile orizzontalmente.
/// Segue la stessa struttura di ControlSection ma con layout orizzontale.
///
/// Modalità:
/// - `ControlHorizontalSection.children(...)` per lista di widget già pronti
/// - `ControlHorizontalSection.builder(...)` per costruire item su richiesta
class ControlHorizontalSection extends StatelessWidget {
  // Header
  final String? title;
  final String? subtitle;
  final Widget? leading;
  final Widget? trailing;
  final TextStyle? titleStyle;
  final TextStyle? subtitleStyle;
  final EdgeInsetsGeometry headerPadding;

  // Lista orizzontale
  final List<Widget>? children;
  final Widget Function(BuildContext, int)? itemBuilder;
  final int? itemCount;
  final double itemWidth;
  final double itemSpacing;
  final double sectionHeight;

  // Sezione
  final EdgeInsetsGeometry sectionPadding;

  // Empty state
  final bool hideWhenEmpty;
  final Widget? emptyWidget;

  const ControlHorizontalSection._internal({
    super.key,
    this.title,
    this.subtitle,
    this.leading,
    this.trailing,
    this.titleStyle,
    this.subtitleStyle,
    this.headerPadding =
        const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
    this.children,
    this.itemBuilder,
    this.itemCount,
    this.itemWidth = 280,
    this.itemSpacing = 12,
    this.sectionHeight = 280,
    this.sectionPadding = const EdgeInsets.symmetric(vertical: 8),
    this.hideWhenEmpty = false,
    this.emptyWidget,
  }) : assert(
          (children != null) ^ (itemBuilder != null && itemCount != null),
          'Specifica o children oppure itemBuilder+itemCount',
        );

  /// Costruttore con lista di widget già pronti
  const ControlHorizontalSection.children({
    Key? key,
    String? title,
    String? subtitle,
    Widget? leading,
    Widget? trailing,
    EdgeInsetsGeometry headerPadding =
        const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
    TextStyle? titleStyle,
    TextStyle? subtitleStyle,
    required List<Widget> children,
    double itemWidth = 280,
    double itemSpacing = 12,
    double sectionHeight = 280,
    EdgeInsetsGeometry sectionPadding = const EdgeInsets.symmetric(vertical: 8),
    bool hideWhenEmpty = false,
    Widget? emptyWidget,
  }) : this._internal(
          key: key,
          title: title,
          subtitle: subtitle,
          leading: leading,
          trailing: trailing,
          headerPadding: headerPadding,
          titleStyle: titleStyle,
          subtitleStyle: subtitleStyle,
          children: children,
          itemWidth: itemWidth,
          itemSpacing: itemSpacing,
          sectionHeight: sectionHeight,
          sectionPadding: sectionPadding,
          hideWhenEmpty: hideWhenEmpty,
          emptyWidget: emptyWidget,
        );

  /// Costruttore con builder per generare item su richiesta
  const ControlHorizontalSection.builder({
    Key? key,
    String? title,
    String? subtitle,
    Widget? leading,
    Widget? trailing,
    EdgeInsetsGeometry headerPadding =
        const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
    TextStyle? titleStyle,
    TextStyle? subtitleStyle,
    required Widget Function(BuildContext, int) itemBuilder,
    required int itemCount,
    double itemWidth = 280,
    double itemSpacing = 12,
    double sectionHeight = 280,
    EdgeInsetsGeometry sectionPadding = const EdgeInsets.symmetric(vertical: 8),
    bool hideWhenEmpty = false,
    Widget? emptyWidget,
  }) : this._internal(
          key: key,
          title: title,
          subtitle: subtitle,
          leading: leading,
          trailing: trailing,
          headerPadding: headerPadding,
          titleStyle: titleStyle,
          subtitleStyle: subtitleStyle,
          itemBuilder: itemBuilder,
          itemCount: itemCount,
          itemWidth: itemWidth,
          itemSpacing: itemSpacing,
          sectionHeight: sectionHeight,
          sectionPadding: sectionPadding,
          hideWhenEmpty: hideWhenEmpty,
          emptyWidget: emptyWidget,
        );

  bool get _hasItems {
    if (children != null) return children!.isNotEmpty;
    final c = itemCount ?? 0;
    return c > 0;
  }

  @override
  Widget build(BuildContext context) {
    if (hideWhenEmpty && !_hasItems) return const SizedBox.shrink();

    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    // Layout standard come ControlSection
    final TextStyle effectiveTitleStyle = titleStyle ??
        tt.titleMedium?.copyWith(fontWeight: FontWeight.w700) ??
        const TextStyle(fontSize: 16, fontWeight: FontWeight.w700);

    final TextStyle? effectiveSubtitleStyle = subtitleStyle ??
        tt.bodyMedium?.copyWith(
          color: cs.onSurfaceVariant,
        );

    final header = Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (leading != null)
          Padding(
            padding: const EdgeInsets.only(right: 12),
            child: leading!,
          ),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              if (title != null && title!.trim().isNotEmpty)
                Text(title!, style: effectiveTitleStyle),
              if (subtitle != null && subtitle!.trim().isNotEmpty) ...[
                const SizedBox(height: 4),
                Text(subtitle!, style: effectiveSubtitleStyle),
              ],
            ],
          ),
        ),
        if (trailing != null) trailing!,
      ],
    );

    final body = _buildItemsOrEmpty(context);

    final contentChildren = <Widget>[
      header,
      body,
    ];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      mainAxisSize: MainAxisSize.min,
      children: contentChildren,
    );
  }

  Widget _buildItemsOrEmpty(BuildContext context) {
    if (_hasItems) {
      return _buildHorizontalList(context);
    }
    return emptyWidget ?? const SizedBox.shrink();
  }

  Widget _buildHorizontalList(BuildContext context) {
    final items = children ?? _buildItemsFromBuilder(context);

    return SizedBox(
      height: sectionHeight,
      child: ListView.separated(
        scrollDirection: Axis.horizontal,
        itemCount: items.length,
        separatorBuilder: (_, __) => SizedBox(width: itemSpacing),
        itemBuilder: (context, index) {
          return SizedBox(
            width: itemWidth,
            child: items[index],
          );
        },
      ),
    );
  }

  List<Widget> _buildItemsFromBuilder(BuildContext context) {
    if (itemBuilder == null || itemCount == null) return [];
    return List.generate(
      itemCount!,
      (index) => itemBuilder!(context, index),
    );
  }
}
