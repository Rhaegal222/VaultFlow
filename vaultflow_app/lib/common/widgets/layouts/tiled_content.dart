import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/layouts/constants.dart';

/// A widget that displays content in a tiled layout with optional animations.
///
/// Features:
/// - Staggered animations for groups
/// - Support for header and footer groups
/// - Optional centered narrow layout for forms
/// - Consistent spacing using LayoutConstants
///
/// Example:
/// ```dart
/// TiledPageContent(
///   groups: [
///     [TextControl(...), PasswordControl(...)],
///     [ButtonControl(...)],
///   ],
///   centered: true, // For login/form pages
///   animate: true,
/// )
/// ```
class TiledPageContent extends StatelessWidget {
  /// Main content groups
  final List<List<Widget>> groups;

  /// Optional header groups (displayed before main content)
  final List<List<Widget>>? header;

  /// Optional footer groups (displayed after main content)
  final List<List<Widget>>? footer;

  /// Optional scroll controller
  final ScrollController? scrollController;

  /// Custom padding override
  final EdgeInsets? padding;

  /// Whether to animate groups with staggered fade-in effect
  final bool animate;

  /// Whether to center content with max width constraint (useful for forms)
  final bool centered;

  /// Maximum width when centered (defaults to kMaxContentWidth)
  final double? maxWidth;

  const TiledPageContent({
    super.key,
    required this.groups,
    this.header,
    this.footer,
    this.scrollController,
    this.padding,
    this.animate = true,
    this.centered = false,
    this.maxWidth,
  });

  @override
  Widget build(BuildContext context) {
    final headerGroups = header ?? [];
    final footerGroups = footer ?? [];
    final bodyGroups = groups;

    final allGroups = [
      ...headerGroups,
      ...bodyGroups,
      ...footerGroups,
    ];

    Widget content = ListView.builder(
      controller: scrollController,
      padding: padding ??
          const EdgeInsets.symmetric(
            horizontal: LayoutConstants.kPageHorizontalPadding,
            vertical: LayoutConstants.kPageVerticalPadding,
          ).copyWith(bottom: LayoutConstants.kBottomSpacing * 3),
      itemCount: allGroups.length,
      itemBuilder: (context, index) {
        final group = allGroups[index];
        return _buildAnimatedGroup(context, index, group);
      },
    );

    // If centered, wrap in LayoutBuilder for responsive centering
    if (centered) {
      content = LayoutBuilder(
        builder: (context, constraints) {
          return SingleChildScrollView(
            controller: scrollController,
            physics: const BouncingScrollPhysics(),
            child: ConstrainedBox(
              constraints: BoxConstraints(
                minHeight: constraints.maxHeight,
              ),
              child: Center(
                child: Padding(
                  padding: padding ??
                      const EdgeInsets.symmetric(
                        horizontal: LayoutConstants.kPageHorizontalPadding,
                        vertical: LayoutConstants.kPageVerticalPadding,
                      ),
                  child: ConstrainedBox(
                    constraints: BoxConstraints(
                      maxWidth: maxWidth ?? LayoutConstants.kMaxContentWidth,
                    ),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        for (var i = 0; i < allGroups.length; i++) ...[
                          _buildAnimatedGroup(context, i, allGroups[i]),
                        ],
                      ],
                    ),
                  ),
                ),
              ),
            ),
          );
        },
      );
    }

    return content;
  }

  Widget _buildAnimatedGroup(
    BuildContext context,
    int index,
    List<Widget> group,
  ) {
    final visibleChildren = group.where((w) {
      if (w is SizedBox) {
        return (w.width ?? -1) != 0.0 || (w.height ?? -1) != 0.0;
      }
      return true;
    }).toList();

    if (visibleChildren.isEmpty) {
      return const SizedBox.shrink();
    }

    final content = Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        for (var i = 0; i < visibleChildren.length; i++) ...[
          visibleChildren[i],
          if (i < visibleChildren.length - 1)
            const SizedBox(height: LayoutConstants.kTileSpacing),
        ],
        const SizedBox(height: LayoutConstants.kSectionSpacing),
      ],
    );

    if (!animate) return content;

    return TweenAnimationBuilder<double>(
      duration: Duration(
        milliseconds: LayoutConstants.kStaggerAnimationBaseDuration +
            (LayoutConstants.kStaggerAnimationStep * index),
      ),
      tween: Tween(begin: 0.0, end: 1.0),
      curve: Curves.easeOutBack,
      builder: (context, value, child) {
        return Transform.translate(
          offset: Offset(0, (1 - value) * 50),
          child: Opacity(
            opacity: value.clamp(0.0, 1.0),
            child: child,
          ),
        );
      },
      child: content,
    );
  }
}

