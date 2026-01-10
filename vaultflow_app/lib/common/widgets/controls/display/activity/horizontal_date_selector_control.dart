import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:vaultflow_app/common/widgets/controls/base/ui_control.dart';
import 'package:vaultflow_app/common/widgets/layouts/constants.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

class HorizontalDateSelectorControl extends UiControl {
  final DateTime selectedDate;
  final ValueChanged<DateTime>? onDateSelected;
  final bool showBackground;
  final EdgeInsetsGeometry padding;
  final bool isExpanded;
  final VoidCallback? onToggleExpand;

  const HorizontalDateSelectorControl({
    super.key,
    required this.selectedDate,
    this.onDateSelected,
    this.showBackground = true,
    this.padding = const EdgeInsets.symmetric(horizontal: 4),
    this.isExpanded = false,
    this.onToggleExpand,
    super.label,
    super.isEnabled,
    super.wrapWithDecorator = false,
  });

  @override
  Widget buildCore(BuildContext context) {
    return _DateSelectorContent(
      selectedDate: selectedDate,
      onDateSelected: onDateSelected,
      showBackground: showBackground,
      padding: padding,
      isEnabled: isEnabled,
      isExpanded: isExpanded,
      onToggleExpand: onToggleExpand,
    );
  }
}

class _DateSelectorContent extends StatefulWidget {
  final DateTime selectedDate;
  final ValueChanged<DateTime>? onDateSelected;
  final bool showBackground;
  final EdgeInsetsGeometry padding;
  final bool isEnabled;
  final bool isExpanded;
  final VoidCallback? onToggleExpand;

  const _DateSelectorContent({
    required this.selectedDate,
    required this.onDateSelected,
    required this.showBackground,
    required this.padding,
    required this.isEnabled,
    required this.isExpanded,
    required this.onToggleExpand,
  });

  @override
  State<_DateSelectorContent> createState() => _DateSelectorContentState();
}

class _DateSelectorContentState extends State<_DateSelectorContent> {
  late ScrollController _scrollController;
  late DateTime _anchorDate;
  late DateTime _currentDisplayedDate;
  final double _itemWidth = 55.0;
  final double _separatorWidth = 8.0;
  final Key _centerKey = UniqueKey();
  int _direction = 1;
  bool _showLeftArrow = false;
  bool _showRightArrow = false;

  @override
  void initState() {
    super.initState();
    _scrollController = ScrollController();
    final now = DateTime.now();
    _anchorDate = DateTime(now.year, now.month, now.day);
    _currentDisplayedDate = widget.selectedDate;

    _scrollController.addListener(_onScroll);

    WidgetsBinding.instance.addPostFrameCallback((_) {
      _scrollToSelectedDate();
      _checkArrowVisibility();
    });
  }

  @override
  void didUpdateWidget(covariant _DateSelectorContent oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.selectedDate != widget.selectedDate) {
      _currentDisplayedDate = widget.selectedDate;
      WidgetsBinding.instance.addPostFrameCallback((_) {
        _scrollToSelectedDate();
        _checkArrowVisibility();
      });
    } else if (widget.isExpanded && !oldWidget.isExpanded) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        _scrollToSelectedDate();
        _checkArrowVisibility();
      });
    }
  }

  @override
  void dispose() {
    _scrollController.removeListener(_onScroll);
    _scrollController.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (!_scrollController.hasClients) return;

    final itemTotalWidth = _itemWidth + _separatorWidth;
    // Calculate the date at the center of the screen
    // Offset 0 is at the start of the center sliver (Anchor Date)
    final centerOffset =
        _scrollController.offset + (MediaQuery.of(context).size.width / 2);

    // Index relative to anchor date
    final index = (centerOffset / itemTotalWidth).floor();
    final date = _anchorDate.add(Duration(days: index));

    // Check if month/year changed
    if (date.month != _currentDisplayedDate.month ||
        date.year != _currentDisplayedDate.year) {
      setState(() {
        _direction = date.isAfter(_currentDisplayedDate) ? 1 : -1;
        _currentDisplayedDate = date;
      });
    }
    _checkArrowVisibility();
  }

  void _checkArrowVisibility() {
    if (!_scrollController.hasClients) return;

    // Today is the anchor date, so index is 0
    // Calculate offset of Today (Anchor)
    // Anchor is at index 0 of the center sliver.
    // Its visual position starts at scroll offset 0.
    const todayStartOffset = 0.0;
    final todayEndOffset = _itemWidth;

    final viewportStart = _scrollController.offset;
    final viewportEnd =
        viewportStart + _scrollController.position.viewportDimension;

    // Check if today is visible (partially or fully)
    final isTodayVisible =
        todayStartOffset < viewportEnd && todayEndOffset > viewportStart;

    bool showLeft = false;
    bool showRight = false;

    if (!isTodayVisible) {
      if (todayEndOffset <= viewportStart) {
        // Today is to the left (we are in future)
        showLeft = true;
      } else if (todayStartOffset >= viewportEnd) {
        // Today is to the right (we are in past)
        showRight = true;
      }
    }

    if (showLeft != _showLeftArrow || showRight != _showRightArrow) {
      setState(() {
        _showLeftArrow = showLeft;
        _showRightArrow = showRight;
      });
    }
  }

  void _scrollToSelectedDate() {
    _scrollToDate(widget.selectedDate);
  }

  void _scrollToDate(DateTime targetDate) {
    if (!_scrollController.hasClients) return;

    final daysDifference = targetDate.difference(_anchorDate).inDays;

    // Calculate offset to center the item
    final screenWidth = MediaQuery.of(context).size.width;
    final itemTotalWidth = _itemWidth + _separatorWidth;

    // Offset of the item's start edge relative to scroll origin (0)
    final itemStartOffset = daysDifference * itemTotalWidth;

    // We want center of item to be at center of screen
    // itemCenter = itemStartOffset + itemWidth/2
    // screenCenter = scrollOffset + screenWidth/2
    // => scrollOffset = itemCenter - screenWidth/2

    final offset = (itemStartOffset + _itemWidth / 2) - (screenWidth / 2);

    // No clamping needed for infinite scroll
    _scrollController.jumpTo(offset);
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final locale = Localizations.localeOf(context).toString();

    return ClipRRect(
      borderRadius: BorderRadius.circular(LayoutConstants.radius16),
      child: AnimatedSwitcher(
        duration: const Duration(milliseconds: 400),
        switchInCurve: Curves.easeInOut,
        switchOutCurve: Curves.easeInOut,
        transitionBuilder: (child, animation) {
          final isExpanded = child.key == const ValueKey('expanded');

          if (isExpanded) {
            return SizeTransition(
              sizeFactor: animation,
              axisAlignment: -1.0,
              child: FadeTransition(
                opacity: CurvedAnimation(
                  parent: animation,
                  curve: const Interval(0.6, 1.0, curve: Curves.easeIn),
                ),
                child: child,
              ),
            );
          }

          return FadeTransition(
            opacity: CurvedAnimation(
              parent: animation,
              curve: const Interval(0.0, 0.4, curve: Curves.easeOut),
            ),
            child: child,
          );
        },
        layoutBuilder: (currentChild, previousChildren) {
          return Stack(
            alignment: Alignment.topCenter,
            children: <Widget>[
              ...previousChildren,
              if (currentChild != null) currentChild,
            ],
          );
        },
        child: !widget.isExpanded
            ? _buildCollapsed(context, theme, cs, locale)
            : _buildExpanded(context, theme, cs, locale),
      ),
    );
  }

  Widget _buildCollapsed(
      BuildContext context, ThemeData theme, ColorScheme cs, String locale) {
    return GestureDetector(
      key: const ValueKey('collapsed'),
      onTap: widget.onToggleExpand,
      child: Container(
        padding: widget.padding
            .add(const EdgeInsets.symmetric(vertical: 4, horizontal: 16)),
        decoration: BoxDecoration(
          color: widget.showBackground ? cs.surfaceContainerHighest : null,
          borderRadius: BorderRadius.circular(LayoutConstants.radius16),
        ),
        child: Row(
          children: [
            Expanded(
              child: Text(
                toBeginningOfSentenceCase(DateFormat.yMMMMEEEEd(locale)
                        .format(widget.selectedDate)) ??
                    '',
                style: theme.textTheme.titleMedium?.copyWith(
                  fontWeight: FontWeight.bold,
                  color: cs.onSurface,
                ),
                textAlign: TextAlign.left,
              ),
            ),
            const SizedBox(width: 8),
            Icon(
              PhosphorIcons.caretDown(PhosphorIconsStyle.light),
              color: cs.primary,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildExpanded(
      BuildContext context, ThemeData theme, ColorScheme cs, String locale) {
    return Container(
      key: const ValueKey('expanded'),
      padding: widget.padding,
      decoration: BoxDecoration(
        color: widget.showBackground ? cs.surfaceContainerHighest : null,
        borderRadius: BorderRadius.circular(LayoutConstants.radius16),
      ),
      child: Stack(
        children: [
          Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              // Month Header
              Padding(
                padding:
                    const EdgeInsets.only(bottom: 8.0, left: 16, right: 16),
                child: Row(
                  children: [
                    Expanded(
                      child: TweenAnimationBuilder<Offset>(
                        tween: Tween<Offset>(
                            begin: const Offset(0.2, 0.0), end: Offset.zero),
                        duration: const Duration(milliseconds: 400),
                        curve: Curves.easeOut,
                        builder: (context, offset, child) {
                          return FractionalTranslation(
                            translation: offset,
                            child: child,
                          );
                        },
                        child: AnimatedSwitcher(
                          duration: const Duration(milliseconds: 400),
                          transitionBuilder: (child, animation) {
                            final inOffset = _direction == 1
                                ? const Offset(1.0, 0.0)
                                : const Offset(-1.0, 0.0);
                            final outOffset = _direction == 1
                                ? const Offset(-1.0, 0.0)
                                : const Offset(1.0, 0.0);

                            return AnimatedBuilder(
                              animation: animation,
                              builder: (context, child) {
                                Offset offset;
                                double opacity;
                                if (animation.status ==
                                    AnimationStatus.reverse) {
                                  offset = outOffset * (1.0 - animation.value);
                                  opacity = 1.0 - animation.value;
                                } else {
                                  offset = inOffset * (1.0 - animation.value);
                                  opacity = animation.value;
                                }
                                return FractionalTranslation(
                                  translation: offset,
                                  child: Opacity(
                                    opacity: opacity,
                                    child: child,
                                  ),
                                );
                              },
                              child: child,
                            );
                          },
                          child: Text(
                            toBeginningOfSentenceCase(DateFormat.yMMMM(locale)
                                    .format(_currentDisplayedDate)) ??
                                '',
                            key: ValueKey(
                                '${_currentDisplayedDate.month}-${_currentDisplayedDate.year}'),
                            style: theme.textTheme.titleMedium?.copyWith(
                              fontWeight: FontWeight.bold,
                              color: cs.onSurface,
                            ),
                            textAlign: TextAlign.center,
                          ),
                        ),
                      ),
                    ),
                    GestureDetector(
                      onTap: widget.onToggleExpand,
                      child: Icon(
                        PhosphorIcons.caretUp(PhosphorIconsStyle.light),
                        color: cs.primary,
                      ),
                    ),
                  ],
                ),
              ),
              SizedBox(
                height: 85,
                child: CustomScrollView(
                  controller: _scrollController,
                  scrollDirection: Axis.horizontal,
                  center: _centerKey,
                  slivers: [
                    // Past dates (negative indices)
                    SliverFixedExtentList(
                      itemExtent: _itemWidth + _separatorWidth,
                      delegate: SliverChildBuilderDelegate(
                        (context, index) {
                          // Index 0 is anchor - 1 day
                          final date =
                              _anchorDate.subtract(Duration(days: index + 1));
                          return _buildDateItem(
                              context, theme, cs, locale, date);
                        },
                      ),
                    ),
                    // Future dates (positive indices, starting from anchor)
                    SliverFixedExtentList(
                      key: _centerKey,
                      itemExtent: _itemWidth + _separatorWidth,
                      delegate: SliverChildBuilderDelegate(
                        (context, index) {
                          // Index 0 is anchor
                          final date = _anchorDate.add(Duration(days: index));
                          return _buildDateItem(
                              context, theme, cs, locale, date);
                        },
                      ),
                    ),
                  ],
                ),
              )
            ],
          ),
          // Floating left arrow
          if (_showLeftArrow)
            Positioned(
              left: 0,
              right: 0,
              top: 50,
              child: Align(
                alignment: Alignment.centerLeft,
                child: Padding(
                  padding: const EdgeInsets.only(left: 16),
                  child: SizedBox(
                    width: 38,
                    height: 38,
                    child: IconButton(
                      onPressed: () => _scrollToDate(DateTime.now()),
                      icon: Icon(
                        PhosphorIcons.arrowLeft(PhosphorIconsStyle.light),
                        size: 22,
                      ),
                      style: IconButton.styleFrom(
                        backgroundColor: cs.surface,
                        foregroundColor: cs.primary,
                      ),
                    ),
                  ),
                ),
              ),
            ),
          // Floating right arrow
          if (_showRightArrow)
            Positioned(
              left: 0,
              right: 0,
              top: 50,
              child: Align(
                alignment: Alignment.centerRight,
                child: Padding(
                  padding: const EdgeInsets.only(right: 16),
                  child: SizedBox(
                    width: 38,
                    height: 38,
                    child: IconButton(
                      onPressed: () => _scrollToDate(DateTime.now()),
                      icon: Icon(
                        PhosphorIcons.arrowRight(PhosphorIconsStyle.light),
                        size: 22,
                      ),
                      style: IconButton.styleFrom(
                        backgroundColor: cs.surface,
                        foregroundColor: cs.primary,
                      ),
                    ),
                  ),
                ),
              ),
            ),
        ],
      ),
    );
  }

  Widget _buildDateItem(BuildContext context, ThemeData theme, ColorScheme cs,
      String locale, DateTime date) {
    final isSelected = date.year == widget.selectedDate.year &&
        date.month == widget.selectedDate.month &&
        date.day == widget.selectedDate.day;

    return Container(
      padding: EdgeInsets.only(right: _separatorWidth),
      alignment: Alignment.centerLeft,
      child: GestureDetector(
        onTap:
            widget.isEnabled ? () => widget.onDateSelected?.call(date) : null,
        behavior: HitTestBehavior.opaque,
        child: Container(
          width: _itemWidth,
          margin: const EdgeInsets.symmetric(vertical: 4),
          decoration: BoxDecoration(
            color: isSelected ? cs.primary : cs.onInverseSurface,
            borderRadius: BorderRadius.circular(LayoutConstants.radius30),
          ),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Text(
                DateFormat.E(locale).format(date).toUpperCase(),
                style: theme.textTheme.labelSmall?.copyWith(
                  color: isSelected ? cs.onPrimary : cs.onSurfaceVariant,
                  fontWeight: FontWeight.w500,
                ),
              ),
              const SizedBox(height: 4),
              Text(
                date.day.toString(),
                style: theme.textTheme.titleMedium?.copyWith(
                  color: isSelected ? cs.onPrimary : cs.onSurfaceVariant,
                  fontWeight: FontWeight.bold,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

