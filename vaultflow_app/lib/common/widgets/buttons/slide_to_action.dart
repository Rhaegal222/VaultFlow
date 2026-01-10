// lib/widgets/shared/slide_to_action.dart

import 'dart:math';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

abstract class SlideToActionButton extends StatefulWidget {
  final bool isActive;
  final VoidCallback? onAction;
  final String text;
  final Color baseColor;
  final IconData icon;
  final double height;
  final Duration animationDuration;
  final double slideThreshold;
  final bool enableHaptic;
  final bool isDisabled;

  const SlideToActionButton({
    super.key,
    required this.isActive,
    required this.onAction,
    required this.text,
    required this.baseColor,
    required this.icon,
    this.height = 70,
    this.animationDuration = const Duration(milliseconds: 300),
    this.slideThreshold = 0.8,
    this.enableHaptic = true,
    this.isDisabled = false,
  });

  @override
  SlideToActionButtonState<SlideToActionButton> createState();
}

abstract class SlideToActionButtonState<T extends SlideToActionButton>
    extends State<T> with TickerProviderStateMixin {
  late final AnimationController _shimmer, _pulse;
  late final Animation<double> _shimmerAnim;

  double _dragPos = 0.0;
  bool _dragging = false;

  @override
  void initState() {
    super.initState();
    _shimmer = AnimationController(
      vsync: this,
      duration: const Duration(seconds: 2),
    );
    _pulse = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1500),
    );
    _shimmerAnim = Tween(
      begin: -1.0,
      end: 1.0,
    ).animate(CurvedAnimation(parent: _shimmer, curve: Curves.easeInOut));
    _pulse.repeat(reverse: true);
    if (widget.isActive && !widget.isDisabled) {
      _shimmer.repeat();
    }
  }

  @override
  void didUpdateWidget(covariant T oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.isActive != oldWidget.isActive ||
        widget.isDisabled != oldWidget.isDisabled) {
      if (widget.isActive && !widget.isDisabled) {
        _shimmer.repeat();
        _pulse.repeat(reverse: true);
      } else {
        _shimmer.stop();
        _pulse.stop();
      }
    }
  }

  @override
  void dispose() {
    _shimmer.dispose();
    _pulse.dispose();
    super.dispose();
  }

  void _onStart(DragStartDetails _) {
    if (widget.isDisabled) return;
    setState(() {
      _dragging = true;
      _shimmer.stop();
      _pulse.stop();
      if (widget.enableHaptic) HapticFeedback.selectionClick();
    });
  }

  void _onUpdate(DragUpdateDetails details, double maxW) {
    if (!_dragging) return;
    final thumbSize = widget.height - 8;
    final track = maxW - thumbSize;

    if (track > 0) {
      setState(() {
        _dragPos = (_dragPos + details.delta.dx / track).clamp(0.0, 1.0);
        if (widget.enableHaptic && _dragPos >= widget.slideThreshold) {
          HapticFeedback.mediumImpact();
        }
      });
    }
  }

  void _onEnd(DragEndDetails _) {
    if (!_dragging) return;

    if (_dragPos >= widget.slideThreshold) {
      widget.onAction?.call();
    }

    setState(() {
      _dragPos = 0.0;
      _dragging = false;
      if (widget.isActive) {
        _shimmer.repeat();
        _pulse.repeat(reverse: true);
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final base = widget.baseColor;

    return LayoutBuilder(
      builder: (ctx, constraints) {
        final maxW = constraints.maxWidth;
        final thumbSize = widget.height - 8;
        final track = maxW - thumbSize;

        final safeTrack = max(0.0, track);
        final offset = (_dragPos * safeTrack).clamp(0.0, safeTrack);

        return AnimatedBuilder(
          animation: _pulse,
          builder: (_, __) => Transform.scale(
            scale:
                _dragging ? 1.05 : 1.0, // Leggero ingrandimento durante il drag
            child: GestureDetector(
              behavior: HitTestBehavior.translucent,
              onHorizontalDragStart: _onStart,
              onHorizontalDragUpdate: (d) => _onUpdate(d, maxW),
              onHorizontalDragEnd: _onEnd,
              child: Container(
                height: widget.height,
                decoration: BoxDecoration(
                  color: cs.surfaceContainer,
                  borderRadius: BorderRadius.circular(widget.height / 2),
                  border: Border.all(
                    color: base.withValues(alpha: 0.6),
                    width: 1.5,
                  ),
                ),
                child: Stack(
                  alignment: Alignment.center,
                  children: [
                    // Testo con effetto shimmer
                    Positioned.fill(
                      child: Padding(
                        padding: EdgeInsets.only(
                          left: thumbSize + 8,
                          right: 16,
                        ),
                        child: AnimatedBuilder(
                          animation: _shimmer,
                          builder: (_, __) {
                            return ShaderMask(
                              shaderCallback: (bounds) => LinearGradient(
                                begin: Alignment.centerLeft,
                                end: Alignment.centerRight,
                                colors: [
                                  base.withValues(alpha: 0.5),
                                  base,
                                  base.withValues(alpha: 0.5),
                                ],
                                stops: [
                                  (_shimmerAnim.value - 0.5).clamp(0.0, 1.0),
                                  _shimmerAnim.value.clamp(0.0, 1.0),
                                  (_shimmerAnim.value + 0.5).clamp(0.0, 1.0),
                                ],
                              ).createShader(bounds),
                              blendMode: BlendMode.srcIn,
                              child: Center(
                                child: Text(
                                  widget.text,
                                  textAlign: TextAlign.center,
                                  style: theme.textTheme.titleMedium?.copyWith(
                                    color: cs.onSurfaceVariant,
                                    fontWeight: FontWeight.w600,
                                  ),
                                ),
                              ),
                            );
                          },
                        ),
                      ),
                    ),
                    // Cursore
                    AnimatedPositioned(
                      duration: _dragging
                          ? Duration.zero
                          : const Duration(milliseconds: 150),
                      curve: Curves.easeOut,
                      left: 4.0 + offset, // 4px di padding iniziale
                      top: 4.0,
                      bottom: 4.0,
                      child: Container(
                        width: thumbSize,
                        decoration: BoxDecoration(
                          gradient: LinearGradient(
                            colors: [base.withValues(alpha: 0.9), base],
                            begin: Alignment.topLeft,
                            end: Alignment.bottomRight,
                          ),
                          shape: BoxShape.circle,
                          boxShadow: [
                            BoxShadow(
                              color: base.withValues(alpha: 0.4),
                              blurRadius: _dragging ? 12 : 6,
                              spreadRadius: _dragging ? 2 : 0,
                            ),
                          ],
                        ),
                        child: Center(
                          child: Icon(
                            widget.icon,
                            color: Colors.white,
                            size: 24,
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        );
      },
    );
  }
}
