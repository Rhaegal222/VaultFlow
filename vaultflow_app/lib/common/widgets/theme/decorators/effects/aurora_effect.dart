// effects/aurora_effect.dart
import 'package:flutter/material.dart';

class AuroraEffect extends StatefulWidget {
  final Widget child;
  final double intensity;
  final List<Color>? colors;
  final double animationSpeed;
  final double borderRadius;

  const AuroraEffect({
    super.key,
    required this.child,
    this.intensity = 0.8,
    this.colors,
    this.animationSpeed = 1.0,
    this.borderRadius = 16.0,
  });

  @override
  State<AuroraEffect> createState() => _AuroraEffectState();
}

class _AuroraEffectState extends State<AuroraEffect>
    with TickerProviderStateMixin {
  late AnimationController _controller1;
  late AnimationController _controller2;
  late Animation<double> _animation1;
  late Animation<double> _animation2;

  @override
  void initState() {
    super.initState();
    _controller1 = AnimationController(
      duration: Duration(milliseconds: (3000 / widget.animationSpeed).round()),
      vsync: this,
    );
    _controller2 = AnimationController(
      duration: Duration(milliseconds: (4000 / widget.animationSpeed).round()),
      vsync: this,
    );

    _animation1 = Tween<double>(begin: 0, end: 1).animate(_controller1);
    _animation2 = Tween<double>(begin: 0, end: 1).animate(_controller2);

    _controller1.repeat();
    _controller2.repeat();
  }

  @override
  void didUpdateWidget(AuroraEffect oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.animationSpeed != widget.animationSpeed) {
      _controller1.duration = Duration(
        milliseconds: (3000 / widget.animationSpeed).round(),
      );
      _controller2.duration = Duration(
        milliseconds: (4000 / widget.animationSpeed).round(),
      );
    }
  }

  @override
  void dispose() {
    _controller1.dispose();
    _controller2.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final auroraColors = widget.colors ??
        [
          Colors.purple.shade300,
          Colors.blue.shade300,
          Colors.cyan.shade300,
          Colors.pink.shade300,
        ];

    return AnimatedBuilder(
      animation: Listenable.merge([_animation1, _animation2]),
      builder: (context, child) {
        return Container(
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(widget.borderRadius),
            gradient: LinearGradient(
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
              colors: auroraColors
                  .map(
                    (color) => color.withValues(alpha: 0.3 * widget.intensity),
                  )
                  .toList(),
              stops: [
                (_animation1.value * 0.3),
                (_animation1.value * 0.6),
                (_animation2.value * 0.8),
                1.0,
              ],
              transform: GradientRotation(_animation2.value * 6.28),
            ),
            boxShadow: [
              BoxShadow(
                color: auroraColors.first.withValues(
                  alpha: 0.4 * widget.intensity,
                ),
                blurRadius: 20 * widget.intensity,
                spreadRadius: 2 * widget.intensity,
              ),
            ],
          ),
          child: ClipRRect(
            borderRadius: BorderRadius.circular(widget.borderRadius),
            child: widget.child,
          ),
        );
      },
    );
  }
}
