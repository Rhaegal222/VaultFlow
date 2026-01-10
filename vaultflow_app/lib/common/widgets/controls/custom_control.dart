import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/layouts/constants.dart';
import 'package:vaultflow_app/common/widgets/controls/base/ui_control.dart';

class CustomControl extends UiControl {
  final VoidCallback? onTap;
  final String? subtitle;
  final IconData icon;
  final Color color;
  final Widget child;
  final bool isExpanded;
  final EdgeInsets? contentPadding;

  final bool scrollable;
  final double? maxExpandedHeight;
  final bool showScrollbar;
  final ScrollController? scrollController;

  const CustomControl({
    super.key,
    required super.label,
    this.onTap,
    this.subtitle,
    required this.icon,
    required this.color,
    required this.child,
    this.isExpanded = false,
    this.contentPadding,
    this.scrollable = false,
    this.maxExpandedHeight,
    this.showScrollbar = false,
    this.scrollController,
    super.isEnabled,
    super.isDestructive,
    super.wrapWithDecorator,
    super.pillText,
    super.pillColor,
    super.size,
  });

  @override
  Widget buildCore(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;
    final effectiveColor =
        isDestructive ? cs.error : (isEnabled ? color : cs.onSurface);

    final canExpand = onTap != null;

    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        // Tappable Header
        Material(
          color: Colors.transparent,
          child: InkWell(
            borderRadius: (canExpand && isExpanded)
                ? const BorderRadius.vertical(
                    top: Radius.circular(LayoutConstants.radius16),
                  )
                : BorderRadius.circular(LayoutConstants.radius16),
            onTap: onTap,
            child: Padding(
              padding: const EdgeInsets.all(LayoutConstants.spacing16),
              child: Row(
                children: [
                  _buildIconContainer(effectiveColor, cs),
                  const SizedBox(width: LayoutConstants.spacing12),
                  Expanded(child: _buildTextContent(tt, cs)),
                  if (canExpand)
                    AnimatedRotation(
                      turns: isExpanded ? 0.5 : 0,
                      duration: LayoutConstants.mediumDuration,
                      child: Icon(
                        PhosphorIcons.caretDown(PhosphorIconsStyle.light),
                        color: cs.primary,
                        size: 20,
                      ),
                    ),
                ],
              ),
            ),
          ),
        ),

        // Expanded Content
        AnimatedSize(
          duration: LayoutConstants.mediumDuration,
          curve: Curves.easeInOut,
          clipBehavior: Clip.hardEdge,
          child: (canExpand && isExpanded)
              ? Container(
                  width: double.infinity,
                  padding: contentPadding ??
                      const EdgeInsets.fromLTRB(16, 0, 16, 16),
                  child: scrollable
                      ? _ScrollArea(
                          controller: scrollController,
                          showScrollbar: showScrollbar,
                          maxHeight: maxExpandedHeight,
                          child: child,
                        )
                      : child,
                )
              : const SizedBox.shrink(),
        ),
      ],
    );
  }

  Widget _buildIconContainer(Color effectiveColor, ColorScheme cs) {
    return Container(
      width: 48,
      height: 48,
      decoration: BoxDecoration(
        color: isEnabled
            ? color.withValues(alpha: 0.3)
            : cs.onSurface.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(LayoutConstants.radius12),
      ),
      child: Icon(icon,
          color: isEnabled
              ? effectiveColor
              : effectiveColor.withValues(alpha: 0.4),
          size: 24),
    );
  }

  Widget _buildTextContent(TextTheme tt, ColorScheme cs) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        if (label != null)
          Container(
            // Avoid text overlapping with the arrow icon
            margin: const EdgeInsets.only(right: 8),
            child: Text(
              label!,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: tt.titleMedium?.copyWith(
                color: isEnabled
                    ? cs.onSurface
                    : cs.onSurface.withValues(alpha: .5),
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        if (subtitle != null) ...[
          const SizedBox(height: 2),
          Text(
            subtitle!,
            style: tt.bodyMedium?.copyWith(
              color:
                  isEnabled ? cs.secondary : cs.onSurface.withValues(alpha: .5),
            ),
          ),
        ],
      ],
    );
  }
}

class _ScrollArea extends StatefulWidget {
  final Widget child;
  final ScrollController? controller;
  final bool showScrollbar;
  final double? maxHeight;

  const _ScrollArea({
    required this.child,
    this.controller,
    required this.showScrollbar,
    this.maxHeight,
  });

  @override
  State<_ScrollArea> createState() => _ScrollAreaState();
}

class _ScrollAreaState extends State<_ScrollArea> {
  ScrollController? _internalController;
  late ScrollController _effectiveController;
  bool _isControllerAttached = false;

  @override
  void initState() {
    super.initState();
    _updateEffectiveController();
  }

  @override
  void didUpdateWidget(_ScrollArea oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.controller != oldWidget.controller) {
      _effectiveController.removeListener(_scrollListener);
      _updateEffectiveController();
    }
  }

  void _updateEffectiveController() {
    if (widget.controller != null) {
      _internalController?.dispose();
      _internalController = null;
      _effectiveController = widget.controller!;
    } else {
      _internalController ??= ScrollController();
      _effectiveController = _internalController!;
    }
    // Start listening to the newly effective controller.
    _effectiveController.addListener(_scrollListener);
  }

  void _scrollListener() {
    // Check if the controller's attachment status has changed.
    final isAttached = _effectiveController.hasClients;
    if (isAttached != _isControllerAttached) {
      // If it has changed, trigger a rebuild to update thumbVisibility.
      setState(() {
        _isControllerAttached = isAttached;
      });
    }
  }

  @override
  void dispose() {
    _effectiveController.removeListener(_scrollListener);
    _internalController?.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    Widget body = SingleChildScrollView(
      controller: _effectiveController,
      primary: false,
      child: widget.child,
    );

    if (widget.maxHeight != null) {
      body = ConstrainedBox(
        constraints: BoxConstraints(maxHeight: widget.maxHeight!),
        child: body,
      );
    }
    final wrapped = widget.showScrollbar
        ? ScrollbarTheme(
            data: ScrollbarThemeData(
              thumbColor: WidgetStateProperty.all(
                cs.onSurface.withValues(alpha: 0.2),
              ),
              thickness: WidgetStateProperty.all(2),
              radius: const Radius.circular(4),
              crossAxisMargin: -10,
              mainAxisMargin: 4,
              trackVisibility: WidgetStateProperty.all(false),
              trackColor: WidgetStateProperty.all(Colors.transparent),
              interactive: true,
            ),
            child: Scrollbar(
              controller: _effectiveController,
              thumbVisibility: widget.showScrollbar && _isControllerAttached,
              child: body,
            ),
          )
        : body;

    // Isolate this scroll view from any parent scroll controllers.
    return PrimaryScrollController.none(child: wrapped);
  }
}

