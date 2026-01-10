import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/controls/base/ui_control.dart';

/// Container for timeline slot with vertical indicator and time label.
///
/// Example:
/// ```
/// TimelineSectionControl(
///   timeSlot: '10:00 AM',
///   indicatorColor: cs.primary,
///   child: EventCard(...),
/// )
/// ```
class TimelineSectionControl extends UiControl {
  final String timeSlot;
  final Widget child;
  final Color indicatorColor;
  final bool showDot;

  const TimelineSectionControl({
    super.key,
    required this.timeSlot,
    required this.child,
    required this.indicatorColor,
    this.showDot = false,
    super.wrapWithDecorator = false,
  });

  @override
  Widget buildCore(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    return IntrinsicHeight(
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // Time label
          SizedBox(
            width: 30,
            child: Padding(
              padding: const EdgeInsets.only(top: 4),
              child: Text(
                timeSlot,
                style: tt.labelSmall?.copyWith(
                  color: cs.onSurfaceVariant,
                  fontWeight: FontWeight.w500,
                  fontSize: 10,
                ),
                textAlign: TextAlign.end,
              ),
            ),
          ),
          // Timeline indicator
          SizedBox(
            width: 16,
            child: Stack(
              alignment: Alignment.topCenter,
              children: [
                // Continuous line
                Positioned(
                  top: 0,
                  bottom: 0,
                  child: Container(
                    width: 2,
                    color: indicatorColor.withValues(alpha: 0.3),
                  ),
                ),
                // Dot
                if (showDot)
                  Padding(
                    padding: const EdgeInsets.only(top: 6),
                    child: Container(
                      width: 8,
                      height: 8,
                      decoration: BoxDecoration(
                        color: indicatorColor,
                        shape: BoxShape.circle,
                        border: Border.all(
                          color: theme.scaffoldBackgroundColor,
                          width: 1.5,
                        ),
                      ),
                    ),
                  ),
              ],
            ),
          ),
          // Content
          Expanded(child: child),
        ],
      ),
    );
  }
}

/// Groups multiple timeline items under a single sticky time slot.
/// Use this instead of individual TimelineSectionControl when you want
/// the time label to remain visible for all items in the group.
///
/// Example:
/// ```dart
/// TimelineGroupControl(
///   timeSlot: '08:00',
///   indicatorColor: Colors.green,
///   children: [
///     ActivityCard(...),
///     ActivityCard(...),
///   ],
/// )
/// ```
class TimelineGroupControl extends UiControl {
  final String timeSlot;
  final List<Widget> children;
  final Color indicatorColor;

  const TimelineGroupControl({
    super.key,
    required this.timeSlot,
    required this.children,
    required this.indicatorColor,
    super.wrapWithDecorator = false,
  });

  @override
  Widget buildCore(BuildContext context) {
    return IntrinsicHeight(
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // Header (Time + Indicator Line start)
          TimelineGroupHeader(
            timeSlot: timeSlot,
            indicatorColor: indicatorColor,
            isSticky: false, // Normal rendering (transparent bg)
          ),

          // Content - all children stacked vertically
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: children
                  .map((child) => Padding(
                        padding: const EdgeInsets.only(bottom: 8),
                        child: child,
                      ))
                  .toList(),
            ),
          ),
        ],
      ),
    );
  }
}

/// Header component for TimelineGroupControl (Time Label + Dot).
/// Can be used independently for sticky headers.
class TimelineGroupHeader extends StatelessWidget {
  final String timeSlot;
  final Color indicatorColor;
  final bool isSticky;

  const TimelineGroupHeader({
    super.key,
    required this.timeSlot,
    required this.indicatorColor,
    this.isSticky = false,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    return Container(
      // width: 46, // Removed fixed width to avoid conflicts in Positioned
      color: isSticky ? theme.scaffoldBackgroundColor : null,
      child: Row(
        crossAxisAlignment:
            isSticky ? CrossAxisAlignment.start : CrossAxisAlignment.stretch,
        children: [
          // Time label
          SizedBox(
            width: 30,
            child: Align(
              alignment: Alignment.topRight,
              child: Padding(
                padding: const EdgeInsets.only(top: 4),
                child: Text(
                  timeSlot,
                  style: tt.labelSmall?.copyWith(
                    color: cs.onSurfaceVariant,
                    fontWeight: FontWeight.w500,
                    fontSize: 10,
                  ),
                  textAlign: TextAlign.end,
                ),
              ),
            ),
          ),
          // Timeline indicator
          SizedBox(
            width: 16,
            child: Stack(
              alignment: Alignment.topCenter,
              children: [
                // Continuous line - Hide if sticky
                if (!isSticky)
                  Positioned(
                    top: 0,
                    bottom: 0,
                    child: Container(
                      width: 2,
                      color: indicatorColor.withValues(alpha: 0.3),
                    ),
                  ),
                // Dot
                Padding(
                  padding: const EdgeInsets.only(top: 6),
                  child: Container(
                    width: 8,
                    height: 8,
                    decoration: BoxDecoration(
                      color: indicatorColor,
                      shape: BoxShape.circle,
                      border: Border.all(
                        color: theme.scaffoldBackgroundColor,
                        width: 1.5,
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// A timeline list with sticky time headers.
///
/// When scrolling, the current time slot remains visible at the top.
///
/// Example:
/// ```
/// StickyTimelineList(
///   scrollController: _scrollController,
///   items: [
///     StickyTimelineItem(timeSlot: '08:00', child: ActivityCard(...)),
///     StickyTimelineItem(timeSlot: '09:00', child: ActivityCard(...)),
///   ],
/// )
/// ```
class StickyTimelineList extends StatefulWidget {
  final ScrollController scrollController;
  final List<StickyTimelineItem> items;
  final Color Function(int index)? indicatorColorBuilder;
  final Color defaultIndicatorColor;

  const StickyTimelineList({
    super.key,
    required this.scrollController,
    required this.items,
    this.indicatorColorBuilder,
    this.defaultIndicatorColor = Colors.grey,
  });

  @override
  State<StickyTimelineList> createState() => _StickyTimelineListState();
}

class _StickyTimelineListState extends State<StickyTimelineList> {
  String _currentStickyTime = '';
  final Map<int, GlobalKey> _itemKeys = {};

  @override
  void initState() {
    super.initState();
    widget.scrollController.addListener(_onScroll);
    if (widget.items.isNotEmpty) {
      _currentStickyTime = widget.items.first.timeSlot;
    }
  }

  @override
  void dispose() {
    widget.scrollController.removeListener(_onScroll);
    super.dispose();
  }

  void _onScroll() {
    if (!mounted) return;

    // Find which item is currently at the top of the viewport
    for (int i = widget.items.length - 1; i >= 0; i--) {
      final key = _itemKeys[i];
      if (key?.currentContext != null) {
        final RenderBox? box =
            key!.currentContext!.findRenderObject() as RenderBox?;
        if (box != null) {
          final position = box.localToGlobal(Offset.zero);
          // Check if this item is at or above the top of the visible area (with some threshold)
          if (position.dy <= 150) {
            final newTime = widget.items[i].timeSlot;
            if (newTime.isNotEmpty && newTime != _currentStickyTime) {
              setState(() {
                _currentStickyTime = newTime;
              });
            }
            break;
          }
        }
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    return Column(
      children: [
        // Sticky header
        if (_currentStickyTime.isNotEmpty)
          Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
            decoration: BoxDecoration(
              color: theme.scaffoldBackgroundColor,
              border: Border(
                bottom: BorderSide(
                  color: cs.outlineVariant.withValues(alpha: 0.3),
                  width: 1,
                ),
              ),
            ),
            child: Text(
              _currentStickyTime,
              style: tt.labelMedium?.copyWith(
                color: cs.primary,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        // Timeline items
        Expanded(
          child: ListView.builder(
            controller: widget.scrollController,
            padding: const EdgeInsets.symmetric(horizontal: 16),
            itemCount: widget.items.length,
            itemBuilder: (context, index) {
              _itemKeys[index] = GlobalKey();
              final item = widget.items[index];
              final indicatorColor =
                  widget.indicatorColorBuilder?.call(index) ??
                      widget.defaultIndicatorColor;

              return KeyedSubtree(
                key: _itemKeys[index],
                child: TimelineSectionControl(
                  timeSlot: item.timeSlot,
                  indicatorColor: indicatorColor,
                  showDot: true,
                  child: item.child,
                ),
              );
            },
          ),
        ),
      ],
    );
  }
}

/// Item for StickyTimelineList
class StickyTimelineItem {
  final String timeSlot;
  final Widget child;
  final Color? indicatorColor;

  const StickyTimelineItem({
    required this.timeSlot,
    required this.child,
    this.indicatorColor,
  });
}

/// A complete daily timeline view showing hours with events.
///
/// Example:
/// ```
/// TimelineDailyScheduleControl(
///   startHour: 8,
///   endHour: 18,
///   events: [
///     TimelineDailyScheduleEvent(title: 'Meeting', startHour: 10, durationHours: 1, color: Colors.blue),
///   ],
/// )
/// ```
class TimelineDailyScheduleControl extends UiControl {
  final List<TimelineDailyScheduleEvent> events;
  final int startHour;
  final int endHour;

  const TimelineDailyScheduleControl({
    super.key,
    required this.events,
    this.startHour = 8,
    this.endHour = 18,
    super.isEnabled,
  });

  @override
  Widget buildCore(BuildContext context) {
    return Column(
      children: List.generate(endHour - startHour + 1, (index) {
        final hour = startHour + index;
        final timeLabel = '${hour.toString().padLeft(2, '0')}:00';

        // Find events starting at this hour
        final eventsAtHour = events.where((e) => e.startHour == hour).toList();

        return IntrinsicHeight(
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              SizedBox(
                width: 50,
                child: Text(
                  timeLabel,
                  style: Theme.of(context).textTheme.bodySmall?.copyWith(
                        color: Theme.of(context).colorScheme.onSurfaceVariant,
                      ),
                ),
              ),
              Expanded(
                child: Column(
                  children: [
                    const Divider(height: 1),
                    if (eventsAtHour.isNotEmpty)
                      ...eventsAtHour.map((event) => Container(
                            margin: const EdgeInsets.only(top: 4, bottom: 4),
                            padding: const EdgeInsets.all(8),
                            decoration: BoxDecoration(
                              color: event.color.withValues(alpha: 0.2),
                              border: Border(
                                left: BorderSide(
                                  color: event.color,
                                  width: 4,
                                ),
                              ),
                              borderRadius: BorderRadius.circular(4),
                            ),
                            child: Row(
                              children: [
                                Expanded(
                                  child: Text(
                                    event.title,
                                    style: Theme.of(context)
                                        .textTheme
                                        .bodySmall
                                        ?.copyWith(
                                          fontWeight: FontWeight.bold,
                                        ),
                                  ),
                                ),
                              ],
                            ),
                          )),
                    if (eventsAtHour.isEmpty)
                      const SizedBox(height: 48), // Empty slot height
                  ],
                ),
              ),
            ],
          ),
        );
      }),
    );
  }
}

/// Represents an event in the daily timeline.
class TimelineDailyScheduleEvent {
  final String title;
  final int startHour;
  final int durationHours;
  final Color color;

  const TimelineDailyScheduleEvent({
    required this.title,
    required this.startHour,
    required this.durationHours,
    required this.color,
  });
}

