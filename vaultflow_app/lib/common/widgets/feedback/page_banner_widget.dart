import 'dart:io';

import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/features/profile/presentation/widgets/avatar_banner_widget.dart';

class PageBannerWidget extends StatefulWidget {
  final String title;
  final String subtitle;
  final IconData? icon;
  final Color? gradientStartColor;
  final Color? gradientEndColor;
  final String? imagePath;
  final String? badge;
  final double? iconSize;
  final bool showThemeIndicator;
  final VoidCallback? onTap;
  static const EdgeInsets kBannerPadding = EdgeInsets.all(16);

  const PageBannerWidget({
    super.key,
    required this.title,
    required this.subtitle,
    this.icon,
    required this.gradientStartColor,
    this.gradientEndColor,
    this.imagePath,
    this.badge,
    this.iconSize = 32,
    this.showThemeIndicator = false,
    this.onTap,
  });

  // Banner debug
  factory PageBannerWidget.debug() {
    return PageBannerWidget(
      title: 'Debug & Tools',
      subtitle: 'Strumenti per sviluppatori',
      icon: PhosphorIcons.bug(PhosphorIconsStyle.light),
      gradientStartColor: Colors.red,
      badge: 'DEV',
    );
  }
  // Banner profilo
  factory PageBannerWidget.profile({
    required String userName,
    required String userEmail,
    String? avatarPath,
    Color? primaryColor,
    VoidCallback? onAvatarTap,
  }) =>
      AvatarBannerWidget(
        name: userName,
        email: userEmail,
        imagePath: avatarPath,
        onAvatarTap: onAvatarTap,
      );

  @override
  State<PageBannerWidget> createState() => _PageBannerWidgetState();
}

class _PageBannerWidgetState extends State<PageBannerWidget> {
  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;
    final effectiveGradientEnd = widget.gradientEndColor;

    return Container(
      decoration: BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [
            widget.gradientStartColor ?? Colors.transparent,
            effectiveGradientEnd ?? Colors.transparent,
          ],
        ),
        borderRadius: BorderRadius.circular(20),
        boxShadow: [
          BoxShadow(
            color: (widget.gradientStartColor ?? Colors.transparent).withValues(
              alpha: 0.3,
            ),
            blurRadius: 8,
            offset: const Offset(1.2, 1.2),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          borderRadius: BorderRadius.circular(20),
          onTap: widget.onTap,
          child: Padding(
            padding: PageBannerWidget.kBannerPadding,
            child: Row(
              children: [
                _buildIconContainer(context, cs),
                const SizedBox(width: 16),
                Expanded(child: _buildTextContent(tt)),
                if (widget.showThemeIndicator) _buildThemeIndicator(context),
                if (widget.badge != null) _buildBadge(context),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildIconContainer(BuildContext context, ColorScheme cs) {
    return Container(
      width: 56,
      height: 56,
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.5),
        borderRadius: BorderRadius.circular(16),
        boxShadow: [
          BoxShadow(
            color: cs.shadow.withValues(alpha: 0.4),
            blurRadius: 8,
            offset: const Offset(1.2, 1.2),
          ),
        ],
      ),
      child: widget.imagePath != null
          ? ClipRRect(
              borderRadius: BorderRadius.circular(16),
              child: Image.file(
                File(widget.imagePath!),
                fit: BoxFit.cover,
                errorBuilder: (_, __, ___) => _buildDefaultIcon(),
              ),
            )
          : _buildDefaultIcon(),
    );
  }

  Widget _buildDefaultIcon() => widget.icon != null
      ? Icon(widget.icon, color: Colors.white, size: widget.iconSize)
      : const SizedBox.shrink();

  Widget _buildTextContent(TextTheme tt) => Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            widget.title,
            style: tt.titleLarge?.copyWith(
              color: Colors.white,
              fontWeight: FontWeight.bold,
            ),
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
          const SizedBox(height: 4),
          Text(
            widget.subtitle,
            style: Theme.of(
              context,
            )
                .textTheme
                .bodyMedium
                ?.copyWith(color: Colors.white.withValues(alpha: 0.22)),
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
          ),
        ],
      );

  Widget _buildThemeIndicator(BuildContext context) =>
      Icon(PhosphorIcons.sun(PhosphorIconsStyle.light),
          size: 24, color: Colors.white);

  Widget _buildBadge(BuildContext context) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
        decoration: BoxDecoration(
          color: Colors.white.withValues(alpha: 0.5),
          borderRadius: BorderRadius.circular(12),
        ),
        child: Text(
          widget.badge!,
          style: const TextStyle(
            color: Colors.white,
            fontWeight: FontWeight.bold,
            fontSize: 12,
          ),
        ),
      );
}

