import 'dart:io';
import 'dart:math';
import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/feedback/page_banner_widget.dart';

enum Season { spring, summer, autumn, winter }

class AvatarBannerWidget extends PageBannerWidget {
  final VoidCallback? onAvatarTap;

  const AvatarBannerWidget({
    super.key,
    required String name,
    required String email,
    super.imagePath,
    this.onAvatarTap,
  }) : super(
          title: name,
          subtitle: email,
          icon: null,
          gradientStartColor: Colors.transparent, // non usato, ma richiesto
          showThemeIndicator: true,
        );

  @override
  State<AvatarBannerWidget> createState() => _AvatarBannerWidgetState();
}

class _AvatarBannerWidgetState extends State<AvatarBannerWidget>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller;

  static const double _kAvatarRadius = 40;
  static const double _kAvatarIconSize = 36;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      duration: const Duration(seconds: 20),
      vsync: this,
    )..repeat();
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  Season _getCurrentSeason() {
    final m = DateTime.now().month;
    if (m >= 3 && m <= 5) return Season.spring;
    if (m >= 6 && m <= 8) return Season.summer;
    if (m >= 9 && m <= 11) return Season.autumn;
    return Season.winter;
  }

  CustomPainter _getPainterForSeason(Season s, double t) {
    switch (s) {
      case Season.spring:
        return _SpringPainter(animationValue: t);
      case Season.summer:
        return _SummerPainter(animationValue: t);
      case Season.autumn:
        return _AutumnPainter(animationValue: t);
      case Season.winter:
        return _WinterPainter(animationValue: t);
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;
    final season = _getCurrentSeason();

    final lightGradients = <Season, List<Color>>{
      Season.spring: [Colors.lightBlue.shade100, Colors.green.shade200],
      Season.summer: [Colors.orange.shade200, Colors.cyan.shade300],
      Season.autumn: [Colors.orange.shade300, Colors.brown.shade300],
      Season.winter: [Colors.blueGrey.shade200, Colors.lightBlue.shade300],
    };
    final darkGradients = <Season, List<Color>>{
      Season.spring: [Colors.blue.shade900, Colors.green.shade900],
      Season.summer: [Colors.orange.shade800, Colors.cyan.shade800],
      Season.autumn: [Colors.deepOrange.shade900, Colors.brown.shade800],
      Season.winter: [Colors.blueGrey.shade800, Colors.lightBlue.shade800],
    };
    final isDark = theme.brightness == Brightness.dark;
    final gradientColors =
        isDark ? darkGradients[season]! : lightGradients[season]!;

    return Container(
      width: double.infinity,
      decoration: BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topCenter,
          end: Alignment.bottomCenter,
          colors: gradientColors,
        ),
        borderRadius: BorderRadius.circular(20),
      ),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(20),
        child: Stack(
          children: [
            Positioned.fill(
              child: AnimatedBuilder(
                animation: _controller,
                builder: (_, __) => CustomPaint(
                  painter: _getPainterForSeason(season, _controller.value),
                ),
              ),
            ),

            // Contenuto
            Padding(
              padding: PageBannerWidget.kBannerPadding,
              child: Column(
                children: [
                  // Avatar
                  GestureDetector(
                    onTap: widget.onAvatarTap,
                    child: Container(
                      alignment: Alignment.center,
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        boxShadow: [
                          BoxShadow(
                            color: cs.shadow.withValues(alpha: 0.4),
                            blurRadius: 8,
                            offset: const Offset(1.2, 1.2),
                          ),
                        ],
                      ),
                      child: CircleAvatar(
                        radius: _kAvatarRadius,
                        backgroundColor: cs.surface,
                        backgroundImage: widget.imagePath != null
                            ? FileImage(File(widget.imagePath!))
                            : null,
                        child: widget.imagePath == null
                            ? Icon(
                                PhosphorIcons.user(PhosphorIconsStyle.light),
                                size: _kAvatarIconSize,
                                color: cs.primary,
                              )
                            : null,
                      ),
                    ),
                  ),
                  const SizedBox(height: 12),

                  // Nome
                  Text(
                    widget.title,
                    style: tt.titleLarge?.copyWith(
                      fontWeight: FontWeight.bold,
                      color: cs.onSurface,
                    ),
                    textAlign: TextAlign.center,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),

                  const SizedBox(height: 6),

                  // Email
                  Text(
                    widget.subtitle,
                    style: Theme.of(
                      context,
                    ).textTheme.bodyMedium?.copyWith(color: cs.onSurface),
                    textAlign: TextAlign.center,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

abstract class _SeasonPainter extends CustomPainter {
  final double animationValue;
  final Random random;

  _SeasonPainter({required this.animationValue}) : random = Random();

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => true;
}

class _SummerPainter extends _SeasonPainter {
  _SummerPainter({required super.animationValue});

  @override
  void paint(Canvas canvas, Size size) {
    _drawSun(canvas, size);
    _drawWaves(canvas, size);
  }

  void _drawSun(Canvas canvas, Size size) {
    final sunPaint = Paint()..color = Colors.yellow.shade600;
    final raysPaint = Paint()
      ..color = Colors.yellow.shade500.withValues(alpha: 0.8)
      ..strokeWidth = 2.5
      ..style = PaintingStyle.stroke;

    final sunPulse = 1 + (sin(animationValue * 2 * pi) * 0.05);
    final sunPosition = Offset(size.width * 0.85, size.height * 0.25);

    canvas.drawCircle(sunPosition, 18 * sunPulse, sunPaint);

    canvas.save();
    canvas.translate(sunPosition.dx, sunPosition.dy);
    canvas.rotate(animationValue * 2 * pi * 0.5);
    for (int i = 0; i < 8; i++) {
      final angle = i * (pi / 4);
      canvas.drawLine(
        Offset.fromDirection(angle, 22 * sunPulse),
        Offset.fromDirection(angle, 30 * sunPulse),
        raysPaint,
      );
    }
    canvas.restore();
  }

  void _drawWaves(Canvas canvas, Size size) {
    _drawWave(
      canvas,
      size,
      Colors.cyan.shade600.withValues(alpha: 0.6),
      size.height * 0.75,
      15,
      0.015,
      animationValue * 2 * pi * 1.5,
    );
    _drawWave(
      canvas,
      size,
      Colors.cyan.shade500.withValues(alpha: 0.5),
      size.height * 0.80,
      20,
      0.012,
      animationValue * 2 * pi * 1.2,
    );
    _drawWave(
      canvas,
      size,
      Colors.cyan.shade400.withValues(alpha: 0.4),
      size.height * 0.85,
      25,
      0.010,
      animationValue * 2 * pi,
    );
  }

  void _drawWave(
    Canvas canvas,
    Size size,
    Color color,
    double baseHeight,
    double amplitude,
    double frequency,
    double phaseShift,
  ) {
    final path = Path();
    final paint = Paint()..color = color;
    path.moveTo(0, baseHeight);
    for (double x = 0; x <= size.width; x++) {
      path.lineTo(
        x,
        baseHeight + sin((x * frequency) + phaseShift) * amplitude,
      );
    }
    path.lineTo(size.width, size.height);
    path.lineTo(0, size.height);
    path.close();
    canvas.drawPath(path, paint);
  }
}

class _AutumnPainter extends _SeasonPainter {
  _AutumnPainter({required super.animationValue});

  @override
  void paint(Canvas canvas, Size size) {
    const leafCount = 20;
    final colors = [
      Colors.orange.shade700,
      Colors.red.shade700,
      Colors.yellow.shade800,
    ];

    for (int i = 0; i < leafCount; i++) {
      final rnd = Random(i);
      final startX = rnd.nextDouble() * size.width;
      final startY = -size.height * 0.2;

      final currentY = startY +
          (animationValue * size.height * 1.2 +
                  rnd.nextDouble() * size.height) %
              (size.height * 1.4);

      final drift =
          sin(animationValue * 2 * pi * (rnd.nextDouble() + 0.5)) * 40;
      final rotation =
          (animationValue * 2 * pi * (rnd.nextDouble() * 0.5 + 0.2)) % (2 * pi);

      final leafPaint = Paint()
        ..color = colors[rnd.nextInt(colors.length)].withValues(alpha: 0.8);

      canvas.save();
      canvas.translate(startX + drift, currentY);
      canvas.rotate(rotation);

      final path = Path()
        ..moveTo(0, 0)
        ..cubicTo(-15, 10, -5, 25, 0, 30)
        ..cubicTo(5, 25, 15, 10, 0, 0)
        ..close();

      canvas.drawPath(path, leafPaint);
      canvas.restore();
    }
  }
}

class _WinterPainter extends _SeasonPainter {
  _WinterPainter({required super.animationValue});

  @override
  void paint(Canvas canvas, Size size) {
    const flakeCount = 50;
    final flakePaint = Paint();

    for (int i = 0; i < flakeCount; i++) {
      final rnd = Random(i);
      final startX = rnd.nextDouble() * size.width;
      final startY = -size.height * 0.2;
      final radius = rnd.nextDouble() * 2.5 + 1.0;

      final currentY = startY +
          (animationValue * size.height * 1.2 +
                  rnd.nextDouble() * size.height) %
              (size.height * 1.4);

      flakePaint.color =
          Colors.white.withValues(alpha: rnd.nextDouble() * 0.5 + 0.5);
      canvas.drawCircle(Offset(startX, currentY), radius, flakePaint);
    }
  }
}

class _SpringPainter extends _SeasonPainter {
  _SpringPainter({required super.animationValue});

  @override
  void paint(Canvas canvas, Size size) {
    _drawRain(canvas, size);
    _drawPetals(canvas, size);
  }

  void _drawRain(Canvas canvas, Size size) {
    const rainCount = 60;
    final rainPaint = Paint()
      ..color = Colors.blue.shade200.withValues(alpha: 0.6)
      ..strokeWidth = 1.2;

    for (int i = 0; i < rainCount; i++) {
      final rnd = Random(i);
      final startX = rnd.nextDouble() * size.width;
      final startY = -size.height * 0.5;
      final length = rnd.nextDouble() * 15 + 10;

      final currentY = startY +
          (animationValue * size.height * 2.5 +
                  rnd.nextDouble() * size.height) %
              (size.height * 1.5);

      canvas.drawLine(
        Offset(startX, currentY),
        Offset(startX, currentY + length),
        rainPaint,
      );
    }
  }

  void _drawPetals(Canvas canvas, Size size) {
    const petalCount = 15;
    final colors = [Colors.pink.shade100, Colors.white, Colors.pink.shade50];

    for (int i = 0; i < petalCount; i++) {
      final rnd = Random(i);
      final startX = rnd.nextDouble() * size.width;
      final startY = -size.height * 0.2;

      final currentY = startY +
          (animationValue * size.height * 1.2 +
                  rnd.nextDouble() * size.height) %
              (size.height * 1.4);

      final drift =
          sin(animationValue * 2 * pi * (rnd.nextDouble() + 0.5)) * 60;
      final rotation =
          (animationValue * 2 * pi * (rnd.nextDouble() * 0.5 + 0.2)) % (2 * pi);

      final petalPaint = Paint()
        ..color = colors[rnd.nextInt(colors.length)].withValues(alpha: 0.9);

      canvas.save();
      canvas.translate(startX + drift, currentY);
      canvas.rotate(rotation);

      final path = Path()
        ..moveTo(0, 0)
        ..quadraticBezierTo(5, 5, 10, 0)
        ..quadraticBezierTo(5, -5, 0, 0)
        ..close();

      canvas.drawPath(path, petalPaint);
      canvas.restore();
    }
  }
}

