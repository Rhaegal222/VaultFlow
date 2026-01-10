import 'package:flutter/material.dart';

/// Animated overlay that appears when a QR code is detected
/// Shows a frame that "hugs" the QR code with an animation
class QrDetectionOverlay extends StatefulWidget {
  final bool isDetecting;
  final Duration animationDuration;

  const QrDetectionOverlay({
    super.key,
    required this.isDetecting,
    this.animationDuration = const Duration(milliseconds: 300),
  });

  @override
  State<QrDetectionOverlay> createState() => _QrDetectionOverlayState();
}

class _QrDetectionOverlayState extends State<QrDetectionOverlay>
    with SingleTickerProviderStateMixin {
  late AnimationController _controller;
  late Animation<double> _scaleAnimation;
  late Animation<double> _opacityAnimation;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      duration: widget.animationDuration,
      vsync: this,
    );

    _scaleAnimation = Tween<double>(
      begin: 1.2,
      end: 1.0,
    ).animate(CurvedAnimation(
      parent: _controller,
      curve: Curves.easeOutBack,
    ));

    _opacityAnimation = Tween<double>(
      begin: 0.0,
      end: 1.0,
    ).animate(CurvedAnimation(
      parent: _controller,
      curve: Curves.easeOut,
    ));
  }

  @override
  void didUpdateWidget(QrDetectionOverlay oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.isDetecting && !oldWidget.isDetecting) {
      _controller.forward();
    } else if (!widget.isDetecting && oldWidget.isDetecting) {
      _controller.reverse();
    }
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    if (!widget.isDetecting) {
      return const SizedBox.shrink();
    }

    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    return AnimatedBuilder(
      animation: _controller,
      builder: (context, child) {
        return Opacity(
          opacity: _opacityAnimation.value,
          child: Transform.scale(
            scale: _scaleAnimation.value,
            child: Center(
              child: Container(
                width: 280,
                height: 280,
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(24),
                  border: Border.all(
                    color: cs.primary,
                    width: 4,
                  ),
                  boxShadow: [
                    BoxShadow(
                      color: cs.primary.withValues(alpha: 0.4),
                      blurRadius: 20,
                      spreadRadius: 4,
                    ),
                  ],
                ),
                child: Stack(
                  children: [
                    // Corner accents
                    _buildCorner(
                      alignment: Alignment.topLeft,
                      color: cs.primary,
                      rotation: 0,
                    ),
                    _buildCorner(
                      alignment: Alignment.topRight,
                      color: cs.primary,
                      rotation: 90,
                    ),
                    _buildCorner(
                      alignment: Alignment.bottomLeft,
                      color: cs.primary,
                      rotation: -90,
                    ),
                    _buildCorner(
                      alignment: Alignment.bottomRight,
                      color: cs.primary,
                      rotation: 180,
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

  Widget _buildCorner({
    required Alignment alignment,
    required Color color,
    required double rotation,
  }) {
    return Align(
      alignment: alignment,
      child: Transform.rotate(
        angle: rotation * (3.14159 / 180),
        child: Container(
          width: 40,
          height: 40,
          decoration: BoxDecoration(
            border: Border(
              top: BorderSide(color: color, width: 6),
              left: BorderSide(color: color, width: 6),
            ),
          ),
        ),
      ),
    );
  }
}
