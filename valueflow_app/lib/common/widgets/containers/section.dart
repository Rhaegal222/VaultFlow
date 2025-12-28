// lib\core\ui\controls\layout\control_section.dart
import 'package:flutter/material.dart';

typedef SectionItemBuilder = Widget Function(BuildContext context, int index);
typedef ItemWidgetBuilder<T> = Widget Function(BuildContext context, T item);
typedef GroupSubtitleBuilder<T> = String? Function(
    String groupKey, List<T> items);

/// Sezione riutilizzabile: header (titolo + sottotitolo) + lista di elementi.
/// Pensata per essere usata dentro Column/ListView/SliverToBoxAdapter.
///
/// Modalità:
/// - `ControlSection.children(...)` se hai già i widget degli item.
/// - `ControlSection.builder(...)` se vuoi costruirli a richiesta.
/// - `ControlSection.header(...)` per header informativo senza item.
///
/// Helper:
/// - `buildSections<T>(...)` per generare sezioni da `Map<String, List<T>>`.
/// - `fromSectionGroups<T>(...)` se lavori con `SectionGroup<T>`.
class ControlSection extends StatelessWidget {
  // Header
  final String? title;
  final String? subtitle;
  final IconData? icon;
  final Color? color;
  final Widget? leading;
  final Widget? trailing;
  final TextStyle? titleStyle;
  final TextStyle? subtitleStyle;

  // Lista
  final List<Widget>? children;
  final SectionItemBuilder? itemBuilder;
  final int? itemCount;
  final double itemSpacing;
  final double titleItemsSpacing;

  // Sezione
  final EdgeInsetsGeometry sectionPadding;
  final Decoration? sectionDecoration;

  // Divider opzionale tra header e contenuto
  final bool showHeaderDivider;
  final double headerDividerThickness;
  final EdgeInsetsGeometry headerDividerPadding;

  // Empty state
  final bool hideWhenEmpty; // se true e non ci sono item → SizedBox.shrink()
  final Widget? emptyWidget; // mostrato quando non ci sono item

  const ControlSection._internal({
    // header
    this.title,
    this.subtitle,
    this.icon,
    this.color,
    this.leading,
    this.trailing,
    this.titleStyle,
    this.subtitleStyle,
    this.children,
    this.itemBuilder,
    this.itemCount,
    this.itemSpacing = 8,
    this.titleItemsSpacing = 12,
    // sezione
    this.sectionPadding = const EdgeInsets.symmetric(vertical: 8),
    this.sectionDecoration,
    // divider
    this.showHeaderDivider = false,
    this.headerDividerThickness = 1,
    this.headerDividerPadding = const EdgeInsets.symmetric(horizontal: 16),
    // empty
    this.hideWhenEmpty = false,
    this.emptyWidget,
    super.key,
  });

  /// Variante header: solo intestazione con icona, titolo e sottotitolo (nessun item).
  /// Usata per mostrare informazioni generali senza lista di elementi.
  const ControlSection.header({
    Key? key,
    IconData? icon,
    required String title,
    String? subtitle,
    Color? color,
  }) : this._internal(
          key: key,
          icon: icon,
          title: title,
          subtitle: subtitle,
          color: color,
          children: const [], // nessun item
          itemSpacing: 0,
          titleItemsSpacing: 0,
          sectionPadding: EdgeInsets.zero,
        );

  /// Variante con lista di widget già pronta.
  const ControlSection.children({
    Key? key,
    String? title,
    String? subtitle,
    Widget? leading,
    Widget? trailing,
    TextStyle? titleStyle,
    TextStyle? subtitleStyle,
    required List<Widget> children,
    double itemSpacing = 8,
    double titleItemsSpacing = 12,
    EdgeInsetsGeometry sectionPadding = const EdgeInsets.symmetric(vertical: 8),
    Decoration? sectionDecoration,
    bool showHeaderDivider = false,
    double headerDividerThickness = 1,
    EdgeInsetsGeometry headerDividerPadding =
        const EdgeInsets.symmetric(horizontal: 16),
    bool hideWhenEmpty = false,
    Widget? emptyWidget,
  }) : this._internal(
          key: key,
          title: title,
          subtitle: subtitle,
          leading: leading,
          trailing: trailing,
          titleStyle: titleStyle,
          subtitleStyle: subtitleStyle,
          children: children,
          itemSpacing: itemSpacing,
          titleItemsSpacing: titleItemsSpacing,
          sectionPadding: sectionPadding,
          sectionDecoration: sectionDecoration,
          showHeaderDivider: showHeaderDivider,
          headerDividerThickness: headerDividerThickness,
          headerDividerPadding: headerDividerPadding,
          hideWhenEmpty: hideWhenEmpty,
          emptyWidget: emptyWidget,
        );

  /// Variante builder: costruisce gli item su richiesta.
  const ControlSection.builder({
    Key? key,
    required String title,
    String? subtitle,
    Widget? leading,
    Widget? trailing,
    EdgeInsetsGeometry headerPadding =
        const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
    TextStyle? titleStyle,
    TextStyle? subtitleStyle,
    required SectionItemBuilder itemBuilder,
    required int itemCount,
    double itemSpacing = 8,
    double titleItemsSpacing = 12,
    EdgeInsetsGeometry sectionPadding = const EdgeInsets.symmetric(vertical: 8),
    Decoration? sectionDecoration,
    bool showHeaderDivider = false,
    double headerDividerThickness = 1,
    EdgeInsetsGeometry headerDividerPadding =
        const EdgeInsets.symmetric(horizontal: 16),
    bool hideWhenEmpty = false,
    Widget? emptyWidget,
  }) : this._internal(
          key: key,
          title: title,
          subtitle: subtitle,
          leading: leading,
          trailing: trailing,
          titleStyle: titleStyle,
          subtitleStyle: subtitleStyle,
          itemBuilder: itemBuilder,
          itemCount: itemCount,
          itemSpacing: itemSpacing,
          titleItemsSpacing: titleItemsSpacing,
          sectionPadding: sectionPadding,
          sectionDecoration: sectionDecoration,
          showHeaderDivider: showHeaderDivider,
          headerDividerThickness: headerDividerThickness,
          headerDividerPadding: headerDividerPadding,
          hideWhenEmpty: hideWhenEmpty,
          emptyWidget: emptyWidget,
        );

  /// Costruisce un elenco di sezioni da una mappa raggruppata.
  ///
  /// Requisiti richiesti:
  /// - Se TUTTI i gruppi sono vuoti → non mostrare nulla, nemmeno il titolo della sezione.
  /// - Titolo della sezione centrato, color `primary`.
  /// - Spazio 16 tra titolo della sezione e primo titolo di gruppo.
  /// - Spazio 12 tra titolo del gruppo e il contenuto del gruppo.
  /// - Conteggio richieste sulla stessa riga del titolo del gruppo, disattivabile.
  static List<Widget> buildSections<T>({
    required String titleHeader,
    required Map<String, List<T>> groups,
    required ItemWidgetBuilder<T> itemBuilder,
    GroupSubtitleBuilder<T>? subtitleForGroup,
    bool showGroupCount = true,
    String Function(int count)? countFormatter,
    // spacing
    double sectionTitleToFirstGroupSpacing = 16,
    double groupTitleToItemsSpacing = 12,
    // visibilità gruppi vuoti
    bool hideEmptyGroups = true,
    Widget? emptyGroupWidget,
  }) {
    // Filtra gruppi vuoti se richiesto
    final entries = groups.entries
        .where((e) => !hideEmptyGroups || e.value.isNotEmpty)
        .toList();
    if (entries.isEmpty) return const <Widget>[]; // niente anche il titolo

    final widgets = <Widget>[];

    // Titolo sezione centrato, colore primary (solo se titleHeader non è vuoto)
    if (titleHeader.trim().isNotEmpty) {
      widgets.add(
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
          child: Builder(
            builder: (ctx) => Text(
              titleHeader,
              textAlign: TextAlign.center,
              style: Theme.of(ctx).textTheme.titleMedium?.copyWith(
                    fontWeight: FontWeight.w700,
                    color: Theme.of(ctx).colorScheme.primary,
                  ),
            ),
          ),
        ),
      );

      // Spazio tra titolo sezione e primo gruppo (solo se c'è il titolo)
      widgets.add(SizedBox(height: sectionTitleToFirstGroupSpacing));
    }

    for (final entry in entries) {
      final items = entry.value;
      final subtitle = subtitleForGroup?.call(entry.key, items);

      final trailingCount = showGroupCount
          ? Builder(
              builder: (ctx) => Text(
                countFormatter != null
                    ? countFormatter(items.length)
                    : '${items.length}',
                style: Theme.of(ctx).textTheme.bodySmall?.copyWith(
                      color: Theme.of(ctx).colorScheme.onSurfaceVariant,
                    ),
              ),
            )
          : null;

      widgets.add(
        Builder(
          builder: (ctx) => ControlSection.children(
            title: entry.key, // es. "Novembre 2025"
            subtitle: subtitle,
            trailing: trailingCount,
            titleStyle: Theme.of(ctx).textTheme.titleMedium?.copyWith(
                  fontWeight: FontWeight.w600,
                  color: Theme.of(ctx).colorScheme.primary,
                ),
            sectionPadding: const EdgeInsets.symmetric(vertical: 4),
            titleItemsSpacing: groupTitleToItemsSpacing, // 12 richiesto
            children: items.isEmpty
                ? [emptyGroupWidget ?? const SizedBox.shrink()]
                : [
                    for (final it in items)
                      Builder(builder: (ctx) => itemBuilder(ctx, it))
                  ],
          ),
        ),
      );
    }

    return widgets;
  }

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

    // Per il costruttore .header() con icona
    if (icon != null && children != null && children!.isEmpty) {
      return Container(
        width: double.infinity,
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          gradient: LinearGradient(
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
            colors: [
              (color ?? cs.primary).withValues(alpha: 0.1),
              (color ?? cs.primary).withValues(alpha: 0.05),
            ],
          ),
          borderRadius: BorderRadius.circular(16),
          border: Border.all(
            color: (color ?? cs.primary).withValues(alpha: 0.2),
            width: 1.5,
          ),
        ),
        child: Row(
          children: [
            Container(
              width: 56,
              height: 56,
              decoration: BoxDecoration(
                color: (color ?? cs.primary).withValues(alpha: 0.15),
                borderRadius: BorderRadius.circular(12),
              ),
              child: Icon(
                icon,
                color: color ?? cs.primary,
                size: 28,
              ),
            ),
            const SizedBox(width: 16),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  if (title != null)
                    Text(
                      title!,
                      style: tt.titleMedium?.copyWith(
                        fontWeight: FontWeight.w600,
                        color: cs.onSurface,
                      ),
                    ),
                  if (subtitle != null) ...[
                    const SizedBox(height: 4),
                    Text(
                      subtitle!,
                      style: tt.bodyMedium?.copyWith(
                        color: cs.onSurfaceVariant,
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ],
        ),
      );
    }

    // Layout standard per .children() e .builder()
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

    final divider = showHeaderDivider
        ? Padding(
            padding: headerDividerPadding,
            child: Divider(
              thickness: headerDividerThickness,
              height: headerDividerThickness,
            ),
          )
        : const SizedBox.shrink();

    final body = _buildItemsOrEmpty(context);

    final contentChildren = <Widget>[
      header,
      if (showHeaderDivider) divider,
      if (_hasItems) SizedBox(height: titleItemsSpacing),
      body,
    ];

    final child = Padding(
      padding: sectionPadding,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: contentChildren,
      ),
    );

    if (sectionDecoration == null) return child;

    return Container(
      decoration: sectionDecoration,
      child: child,
    );
  }

  Widget _buildItemsOrEmpty(BuildContext context) {
    if (_hasItems) {
      return _buildItems(context);
    }
    return emptyWidget ?? const SizedBox.shrink();
  }

  Widget _buildItems(BuildContext context) {
    if (children != null) {
      return _spacedColumn(children!);
    }
    final count = itemCount ?? 0;
    final built = List<Widget>.generate(count, (i) => itemBuilder!(context, i));
    return _spacedColumn(built);
  }

  Widget _spacedColumn(List<Widget> items) {
    if (items.isEmpty) return const SizedBox.shrink();
    return Column(
      children: [
        for (int i = 0; i < items.length; i++) ...[
          items[i],
          if (i != items.length - 1) SizedBox(height: itemSpacing),
        ],
      ],
    );
  }
}

/// Modello opzionale se vuoi rappresentare gruppi tipizzati a livello dati.
class Section<T> {
  final String? title;
  final String? subtitle;
  final double itemSpacing;
  final List<T> items;

  const Section({
    this.title,
    this.subtitle,
    this.itemSpacing = 8,
    required this.items,
  });

  bool get isEmpty => items.isEmpty;
  bool get isNotEmpty => items.isNotEmpty;
}

/// Helper alternativo se lavori con `SectionGroup<T>`.
extension ControlSectionBuilderGroups on ControlSection {
  static List<Widget> fromSectionGroups<T>({
    String? titleHeader,
    required List<Section<T>> groups,
    required ItemWidgetBuilder<T> itemBuilder,
    bool showGroupCount = true,
    String Function(int count)? countFormatter,
  }) {
    if (groups.where((g) => g.items.isNotEmpty).isEmpty) {
      return const <Widget>[];
    }
    final widgets = <Widget>[];

    if (titleHeader != null) {
      widgets.add(
        Builder(
          builder: (ctx) => Text(
            titleHeader,
            textAlign: TextAlign.center,
            style: Theme.of(ctx).textTheme.titleMedium?.copyWith(
                  fontWeight: FontWeight.w700,
                  color: Theme.of(ctx).colorScheme.primary,
                ),
          ),
        ),
      );
    }

    for (final g in groups.where((g) => g.items.isNotEmpty)) {
      final trailing = showGroupCount
          ? Builder(
              builder: (ctx) => Text(
                countFormatter != null
                    ? countFormatter(g.items.length)
                    : '${g.items.length}',
                style: Theme.of(ctx).textTheme.bodySmall?.copyWith(
                      color: Theme.of(ctx).colorScheme.onSurfaceVariant,
                    ),
              ),
            )
          : null;

      widgets.add(
        ControlSection.children(
          title: g.title,
          subtitle: g.subtitle,
          trailing: trailing,
          sectionPadding: const EdgeInsets.symmetric(vertical: 6),
          itemSpacing: g.itemSpacing,
          children: [
            for (final it in g.items)
              Builder(builder: (ctx) => itemBuilder(ctx, it))
          ],
        ),
      );
    }

    return widgets;
  }
}
