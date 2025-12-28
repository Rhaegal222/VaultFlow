import 'package:flutter/material.dart';

/// A wrapper widget that adds a highlight effect (glow + pulse animation)
/// to its child when [isHighlighted] is true.
///
/// Used to draw attention to new or updated items in lists that receive
/// real-time updates via WebSocket (Reverb).
///
/// Example:
/// ```dart
/// HighlightWrapper(
///   isHighlighted: isNewItem,
///   onHighlightComplete: () => removeFromHighlightedSet(item.id),
///   child: MyCardWidget(item: item),
/// )
/// ```
class HighlightWrapper extends StatefulWidget {
  /// The child widget to wrap with highlight effect.
  final Widget child;

  /// Whether to show the highlight effect.
  final bool isHighlighted;

  /// Custom highlight color. Defaults to theme's primary color.
  final Color? highlightColor;

  /// Total duration of the highlight effect before fade-out starts.
  final Duration duration;

  /// Duration of the fade-out animation.
  final Duration fadeOutDuration;

  /// Border radius for the glow effect. Defaults to 12.
  final double borderRadius;

  /// Called when the highlight animation completes (after fade-out).
  final VoidCallback? onHighlightComplete;

  const HighlightWrapper({
    super.key,
    required this.child,
    this.isHighlighted = false,
    this.highlightColor,
    this.duration = const Duration(seconds: 3),
    this.fadeOutDuration = const Duration(milliseconds: 500),
    this.borderRadius = 12,
    this.onHighlightComplete,
  });

  @override
  State<HighlightWrapper> createState() => _HighlightWrapperState();
}

class _HighlightWrapperState extends State<HighlightWrapper>
    with TickerProviderStateMixin {
  late AnimationController _pulseController;
  late AnimationController _fadeController;
  late Animation<double> _pulseAnimation;
  late Animation<double> _fadeAnimation;
  bool _isAnimating = false;

  @override
  void initState() {
    super.initState();
    _setupAnimations();
    if (widget.isHighlighted) {
      _startHighlight();
    }
  }

  void _setupAnimations() {
    // Pulse animation (subtle scale)
    _pulseController = AnimationController(
      duration: const Duration(milliseconds: 600),
      vsync: this,
    );
    _pulseAnimation = Tween<double>(begin: 1.0, end: 1.015).animate(
      CurvedAnimation(parent: _pulseController, curve: Curves.easeInOut),
    );

    // Fade animation for glow
    _fadeController = AnimationController(
      duration: widget.fadeOutDuration,
      vsync: this,
    );
    _fadeAnimation = Tween<double>(begin: 1.0, end: 0.0).animate(
      CurvedAnimation(parent: _fadeController, curve: Curves.easeOut),
    );
  }

  @override
  void didUpdateWidget(HighlightWrapper oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.isHighlighted && !oldWidget.isHighlighted) {
      _startHighlight();
    }
  }

  void _startHighlight() {
    if (_isAnimating) return;
    _isAnimating = true;

    // Reset controllers
    _fadeController.reset();
    _pulseController.repeat(reverse: true);

    // After duration, start fade out
    Future.delayed(widget.duration, () {
      if (!mounted) return;
      _pulseController.stop();
      _fadeController.forward().then((_) {
        if (!mounted) return;
        _isAnimating = false;
        widget.onHighlightComplete?.call();
      });
    });
  }

  @override
  void dispose() {
    _pulseController.dispose();
    _fadeController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    if (!widget.isHighlighted && !_isAnimating) {
      return widget.child;
    }

    final theme = Theme.of(context);
    final highlightColor = widget.highlightColor ?? theme.colorScheme.primary;

    return AnimatedBuilder(
      animation: Listenable.merge([_pulseAnimation, _fadeAnimation]),
      builder: (context, child) {
        final glowOpacity =
            _isAnimating ? (0.4 * _fadeAnimation.value).clamp(0.0, 1.0) : 0.0;

        return Transform.scale(
          scale: _isAnimating ? _pulseAnimation.value : 1.0,
          child: Container(
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(widget.borderRadius),
              boxShadow: glowOpacity > 0
                  ? [
                      BoxShadow(
                        color: highlightColor.withValues(alpha: glowOpacity),
                        blurRadius: 12,
                        spreadRadius: 2,
                      ),
                      BoxShadow(
                        color:
                            highlightColor.withValues(alpha: glowOpacity * 0.5),
                        blurRadius: 20,
                        spreadRadius: 4,
                      ),
                    ]
                  : null,
            ),
            child: child,
          ),
        );
      },
      child: widget.child,
    );
  }
}
