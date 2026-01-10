import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/layouts/constants.dart';
import 'package:vaultflow_app/common/widgets/access/policy_gate.dart';

/// A widget that implements the "Tiled" layout pattern from the legacy `AppPageScaffold`.
///
/// Features:
/// - Staggered animations for groups.
/// - Standardized spacing (`LayoutConstants`).
/// - Header and Footer support.
/// - Collapsible header on scroll.
///
/// **Note**: Consider using `TiledPageContent` for new code, which offers
/// additional features like centered layouts.
class TiledPageBody extends StatefulWidget {
  final List<List<Widget>> groups;
  final List<List<Widget>>? header;
  final List<List<Widget>>? footer;
  final ScrollController? scrollController;
  final bool animate;
  final bool collapseHeaderOnScroll;

  const TiledPageBody({
    super.key,
    required this.groups,
    this.header,
    this.footer,
    this.scrollController,
    this.animate = true,
    this.collapseHeaderOnScroll = false,
  });

  @override
  State<TiledPageBody> createState() => _TiledPageBodyState();
}

class _TiledPageBodyState extends State<TiledPageBody> {
  late ScrollController _scrollController;
  bool _showHeader = true;
  double _lastScrollOffset = 0.0;
  bool _isUpdating = false;

  @override
  void initState() {
    super.initState();
    _scrollController = widget.scrollController ?? ScrollController();

    if (widget.collapseHeaderOnScroll && widget.header != null) {
      _scrollController.addListener(_onScroll);
    }
  }

  @override
  void didUpdateWidget(TiledPageBody oldWidget) {
    super.didUpdateWidget(oldWidget);

    // Handle scroll controller changes
    if (oldWidget.scrollController != widget.scrollController) {
      if (widget.collapseHeaderOnScroll && widget.header != null) {
        _scrollController.removeListener(_onScroll);
      }

      if (oldWidget.scrollController == null &&
          widget.scrollController != null) {
        _scrollController = widget.scrollController!;
      }

      if (widget.collapseHeaderOnScroll && widget.header != null) {
        _scrollController.addListener(_onScroll);
      }
    }
  }

  @override
  void dispose() {
    if (widget.collapseHeaderOnScroll && widget.header != null) {
      _scrollController.removeListener(_onScroll);
    }
    // Only dispose if we created it
    if (widget.scrollController == null) {
      _scrollController.dispose();
    }
    super.dispose();
  }

  void _onScroll() {
    if (!mounted || _isUpdating) return;

    final currentOffset = _scrollController.offset;
    final delta = currentOffset - _lastScrollOffset;

    // Require significant scroll movement to change state (prevents AnimatedSize artifacts)
    const threshold = 20.0;

    if (delta.abs() < threshold) {
      _lastScrollOffset = currentOffset;
      return;
    }

    final isScrollingUp = delta < 0;
    final isScrollingDown = delta > 0;

    // Show header only when actively scrolling up
    // Hide header when scrolling down
    if (isScrollingDown && _showHeader) {
      _isUpdating = true;
      setState(() {
        _showHeader = false;
      });
      // Brief cooldown to ignore offset changes caused by AnimatedSize
      Future.delayed(const Duration(milliseconds: 300), () {
        if (mounted) {
          _isUpdating = false;
          _lastScrollOffset = _scrollController.offset;
        }
      });
    } else if (isScrollingUp && !_showHeader) {
      _isUpdating = true;
      setState(() {
        _showHeader = true;
      });
      // Brief cooldown to ignore offset changes caused by AnimatedSize
      Future.delayed(const Duration(milliseconds: 300), () {
        if (mounted) {
          _isUpdating = false;
          _lastScrollOffset = _scrollController.offset;
        }
      });
    } else {
      _lastScrollOffset = currentOffset;
    }
  }

  @override
  Widget build(BuildContext context) {
    final headerGroups = widget.header ?? [];
    final footerGroups = widget.footer ?? [];
    final bodyGroups = widget.groups;

    // If collapsible header is enabled, render header separately
    if (widget.collapseHeaderOnScroll && headerGroups.isNotEmpty) {
      return Column(
        children: [
          AnimatedSize(
            duration: const Duration(milliseconds: 200),
            curve: Curves.easeInOut,
            child: _showHeader
                ? Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Padding(
                        padding: const EdgeInsets.symmetric(
                          horizontal: LayoutConstants.kPageHorizontalPadding,
                        ).copyWith(bottom: LayoutConstants.kTileSpacing),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: [
                            for (var i = 0; i < headerGroups.length; i++)
                              _buildStaticGroup(headerGroups[i]),
                          ],
                        ),
                      ),
                    ],
                  )
                : const SizedBox.shrink(),
          ),
          Expanded(
            child: ListView.builder(
              controller: _scrollController,
              physics: const BouncingScrollPhysics(
                parent: AlwaysScrollableScrollPhysics(),
              ),
              padding: const EdgeInsets.symmetric(
                horizontal: LayoutConstants.kPageHorizontalPadding,
              ).copyWith(bottom: LayoutConstants.kBottomSpacing * 3),
              itemCount: bodyGroups.length + footerGroups.length,
              itemBuilder: (context, index) {
                if (index < bodyGroups.length) {
                  return _buildAnimatedGroup(context, index, bodyGroups[index]);
                } else {
                  final footerIndex = index - bodyGroups.length;
                  return _buildAnimatedGroup(
                    context,
                    index,
                    footerGroups[footerIndex],
                  );
                }
              },
            ),
          ),
        ],
      );
    }

    // Original behavior: all groups in single ListView
    final allGroups = [
      ...headerGroups,
      ...bodyGroups,
      ...footerGroups,
    ];

    return ListView.builder(
      controller: _scrollController,
      physics: const BouncingScrollPhysics(
        parent: AlwaysScrollableScrollPhysics(),
      ),
      padding: const EdgeInsets.symmetric(
        horizontal: LayoutConstants.kPageHorizontalPadding,
      ).copyWith(bottom: LayoutConstants.kBottomSpacing * 3),
      itemCount: allGroups.length,
      itemBuilder: (context, index) {
        final group = allGroups[index];
        return _buildAnimatedGroup(context, index, group);
      },
    );
  }

  Widget _buildStaticGroup(List<Widget> group) {
    final visibleChildren = group.where((w) {
      if (w is SizedBox) {
        return (w.width ?? -1) != 0.0 || (w.height ?? -1) != 0.0;
      }
      if (w is PolicyGate) {
        return w.isVisible(context);
      }
      return true;
    }).toList();

    if (visibleChildren.isEmpty) {
      return const SizedBox.shrink();
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        for (var i = 0; i < visibleChildren.length; i++) ...[
          visibleChildren[i],
          if (i < visibleChildren.length - 1)
            const SizedBox(height: LayoutConstants.kTileSpacing),
        ],
        if (visibleChildren.length > 1)
          const SizedBox(height: LayoutConstants.kSectionSpacing)
        else
          const SizedBox.shrink(),
      ],
    );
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
      if (w is PolicyGate) {
        return w.isVisible(context);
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
          if (i < visibleChildren.length - 1 && visibleChildren.length > 1)
            const SizedBox(height: LayoutConstants.kTileSpacing),
        ],
        if (visibleChildren.length > 1)
          const SizedBox(height: LayoutConstants.kSectionSpacing)
        else
          const SizedBox(height: LayoutConstants.kTileSpacing),
      ],
    );

    if (!widget.animate) return content;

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

