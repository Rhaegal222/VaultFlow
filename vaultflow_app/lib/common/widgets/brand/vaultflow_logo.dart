// lib/common/widgets/brand/vaultflow_logo.dart
// ============================================================================
// VaultFlow Brand Logo
// Matches the frontend VaultFlowIcon and VaultFlowLogo components
// ============================================================================

import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/vaultflow_colors.dart';

/// VaultFlow icon - matches frontend VaultFlowIcon component
class VaultFlowIcon extends StatelessWidget {
  final double size;
  final Color? color;

  const VaultFlowIcon({
    super.key,
    this.size = 32,
    this.color,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final bodyColor = isDark ? Colors.white : VaultFlowColors.slate900;
    final waveColor = isDark ? VaultFlowColors.slate900 : Colors.white;
    final accentColor = color ?? VaultFlowColors.emerald500;

    return CustomPaint(
      size: Size(size, size),
      painter: _VaultFlowIconPainter(
        bodyColor: bodyColor,
        waveColor: waveColor,
        accentColor: accentColor,
      ),
    );
  }
}

class _VaultFlowIconPainter extends CustomPainter {
  final Color bodyColor;
  final Color waveColor;
  final Color accentColor;

  _VaultFlowIconPainter({
    required this.bodyColor,
    required this.waveColor,
    required this.accentColor,
  });

  @override
  void paint(Canvas canvas, Size size) {
    final scale = size.width / 32;

    // 1. Archetto (lock shackle)
    final shacklePaint = Paint()
      ..color = accentColor
      ..style = PaintingStyle.stroke
      ..strokeWidth = 2.5 * scale
      ..strokeCap = StrokeCap.round
      ..strokeJoin = StrokeJoin.round;

    final shacklePath = Path()
      ..moveTo(8 * scale, 16 * scale)
      ..lineTo(8 * scale, 10.5 * scale)
      ..quadraticBezierTo(8 * scale, 4 * scale, 15.5 * scale, 4 * scale)
      ..quadraticBezierTo(23 * scale, 4 * scale, 23 * scale, 10.5 * scale);

    canvas.drawPath(shacklePath, shacklePaint);

    // 2. Corpo del lucchetto (lock body)
    final bodyPaint = Paint()
      ..color = bodyColor
      ..style = PaintingStyle.fill;

    final bodyPath = Path()
      ..moveTo(5 * scale, 16 * scale)
      ..lineTo(26 * scale, 16 * scale)
      ..quadraticBezierTo(27 * scale, 16 * scale, 27 * scale, 17 * scale)
      ..lineTo(27 * scale, 26.5 * scale)
      ..quadraticBezierTo(27 * scale, 31.5 * scale, 22 * scale, 31.5 * scale)
      ..lineTo(10 * scale, 31.5 * scale)
      ..quadraticBezierTo(5 * scale, 31.5 * scale, 5 * scale, 26.5 * scale)
      ..close();

    canvas.drawPath(bodyPath, bodyPaint);

    // 3. Onde nel corpo (wave lines)
    final wavePaint = Paint()
      ..color = waveColor
      ..style = PaintingStyle.stroke
      ..strokeWidth = 2 * scale
      ..strokeCap = StrokeCap.round
      ..strokeJoin = StrokeJoin.round;

    // Upper wave
    final wave1 = Path()
      ..moveTo(9 * scale, 24 * scale)
      ..lineTo(13 * scale, 21 * scale)
      ..lineTo(17 * scale, 23 * scale)
      ..lineTo(22 * scale, 20 * scale);
    canvas.drawPath(wave1, wavePaint);

    // Lower wave
    final wave2 = Path()
      ..moveTo(9 * scale, 27 * scale)
      ..lineTo(13 * scale, 24 * scale)
      ..lineTo(17 * scale, 26 * scale)
      ..lineTo(22 * scale, 23 * scale);
    canvas.drawPath(wave2, wavePaint);

    // 4. Freccia (arrow)
    final arrowPaint = Paint()
      ..color = accentColor
      ..style = PaintingStyle.stroke
      ..strokeWidth = 2.5 * scale
      ..strokeCap = StrokeCap.round
      ..strokeJoin = StrokeJoin.round;

    final arrowPath = Path()
      ..moveTo(20 * scale, 14 * scale)
      ..lineTo(30 * scale, 14 * scale)
      ..moveTo(30 * scale, 14 * scale)
      ..lineTo(27 * scale, 11 * scale)
      ..moveTo(30 * scale, 14 * scale)
      ..lineTo(27 * scale, 17 * scale);

    canvas.drawPath(arrowPath, arrowPaint);
  }

  @override
  bool shouldRepaint(covariant _VaultFlowIconPainter oldDelegate) {
    return oldDelegate.bodyColor != bodyColor ||
        oldDelegate.waveColor != waveColor ||
        oldDelegate.accentColor != accentColor;
  }
}

/// VaultFlow logo with icon and text
class VaultFlowLogo extends StatelessWidget {
  final double size;
  final bool showText;

  const VaultFlowLogo({
    super.key,
    this.size = 32,
    this.showText = true,
  });

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final textColor = isDark ? Colors.white : VaultFlowColors.slate900;

    if (!showText) {
      return VaultFlowIcon(size: size);
    }

    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        VaultFlowIcon(size: size),
        const SizedBox(width: 12),
        RichText(
          text: TextSpan(
            style: TextStyle(
              fontFamily: 'Inter',
              fontWeight: FontWeight.w800,
              fontSize: size * 0.8,
              letterSpacing: -0.5,
            ),
            children: [
              TextSpan(
                text: 'Vault',
                style: TextStyle(color: textColor),
              ),
              const TextSpan(
                text: 'Flow',
                style: TextStyle(color: VaultFlowColors.emerald500),
              ),
            ],
          ),
        ),
      ],
    );
  }
}
