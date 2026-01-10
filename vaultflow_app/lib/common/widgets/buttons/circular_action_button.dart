import 'package:flutter/material.dart';

/// Classe base astratta per pulsanti circolari con animazioni avanzate
/// di pressione e uno stato "attivo" pulsante.
abstract class CircularActionButton extends StatefulWidget {
  final VoidCallback onAction;
  final double size;
  final bool isActive;
  final bool isDisabled;

  const CircularActionButton({
    super.key,
    required this.onAction,
    this.size = 180.0,
    this.isActive = false,
    this.isDisabled = false,
  });
}

abstract class CircularActionButtonState<T extends CircularActionButton>
    extends State<T> with SingleTickerProviderStateMixin {
  late AnimationController _animationController;
  late Animation<double> _scaleAnimation;
  late Animation<double> _pulseAnimation;

  Color get baseColor;
  Gradient? get gradient => null;

  IconData get icon;

  String get label;

  @override
  void initState() {
    super.initState();
    _animationController = AnimationController(
      duration: const Duration(milliseconds: 2000),
      vsync: this,
    );

    _scaleAnimation = Tween<double>(begin: 1.0, end: 0.95).animate(
      CurvedAnimation(
        parent: _animationController,
        curve: const Interval(0.0, 0.1, curve: Curves.easeInOut),
      ),
    );

    _pulseAnimation = Tween<double>(begin: 1.0, end: 1.1).animate(
      CurvedAnimation(parent: _animationController, curve: Curves.easeInOut),
    );

    if (widget.isActive && !widget.isDisabled) {
      _animationController.repeat(reverse: true);
    }
  }

  @override
  void didUpdateWidget(T oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.isActive != oldWidget.isActive ||
        widget.isDisabled != oldWidget.isDisabled) {
      if (widget.isActive && !widget.isDisabled) {
        _animationController.repeat(reverse: true);
      } else {
        _animationController.stop();
        _animationController.reset();
      }
    }
  }

  @override
  void dispose() {
    _animationController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Opacity(
        opacity: widget.isDisabled ? 0.5 : 1.0,
        child: _buildButton(context),
      ),
    );
  }

  Widget _buildButton(BuildContext context) {
    final theme = Theme.of(context);
    final tt = theme.textTheme;
    return AnimatedBuilder(
      animation: _animationController,
      builder: (context, child) {
        final scale =
            widget.isActive ? _pulseAnimation.value : _scaleAnimation.value;
        final currentColor = baseColor;

        return Transform.scale(
          scale: scale,
          child: GestureDetector(
            onTapDown: (_) {
              if (widget.isDisabled) return;
              debugPrint(
                  '[CircularActionButton] 👇 onTapDown - isActive: ${widget.isActive}');
              if (!widget.isActive) _animationController.forward();
            },
            onTapUp: (_) {
              if (widget.isDisabled) return;
              debugPrint(
                  '[CircularActionButton] 👆 onTapUp - calling onAction');
              if (!widget.isActive) _animationController.reverse();
              debugPrint(
                  '[CircularActionButton] 🎯 About to call widget.onAction()');
              widget.onAction();
              debugPrint(
                  '[CircularActionButton] ✅ widget.onAction() completed');
            },
            onTapCancel: () {
              if (widget.isDisabled) return;
              debugPrint('[CircularActionButton] ❌ onTapCancel');
              if (!widget.isActive) _animationController.reverse();
            },
            child: Container(
              width: widget.size,
              height: widget.size,
              decoration: BoxDecoration(
                gradient: gradient,
                color: gradient != null ? null : currentColor,
                shape: BoxShape.circle,
                boxShadow: [
                  BoxShadow(
                    color: currentColor.withValues(alpha: 0.4),
                    blurRadius: 12,
                    offset: const Offset(0, 6),
                  ),
                  if (widget.isActive)
                    BoxShadow(
                      color: currentColor.withValues(
                          alpha: 0.2 * _pulseAnimation.value),
                      blurRadius: 10 * _pulseAnimation.value,
                    ),
                ],
              ),
              child: Center(
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Icon(
                      icon,
                      color: Colors.white,
                      size: widget.size * 0.3,
                    ),
                    const SizedBox(height: 4),
                    Text(
                      label,
                      style: tt.titleMedium?.copyWith(
                        color: Colors.white,
                        fontWeight: FontWeight.w700,
                        letterSpacing: 1.2,
                        fontSize: widget.size * 0.12,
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
