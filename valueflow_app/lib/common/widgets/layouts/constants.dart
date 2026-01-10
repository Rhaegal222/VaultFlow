import 'package:flutter/material.dart';

/// Centralized layout constants for the KMS Mobile app.
///
/// Provides consistent spacing, sizing, and timing values across all pages and components.
/// Use these constants instead of hardcoded values to maintain design consistency.
class LayoutConstants {
  LayoutConstants._(); // Private constructor to prevent instantiation

  // ========== Corner Radius ==========
  static const double radius48 = 48;
  static const double radius30 = 30;
  static const double radius24 = 24;
  static const double radius16 = 16;
  static const double radius12 = 12;
  static const double radius8 = 8;

  // ========== Spacing ==========
  static const double spacing24 = 24.0;
  static const double spacing20 = 20.0;
  static const double spacing16 = 16.0;
  static const double spacing12 = 12.0;
  static const double spacing8 = 8.0;
  static const double spacing6 = 6.0;
  static const double spacing4 = 4.0;

  // ========== Border Widths ==========
  static const double borderWidth = 1.5;
  static const double focusedBorderWidth = 2.0;

  // ========== Max Widths for Responsive Layouts ==========
  /// Maximum width for centered form/login layouts (mobile-first)
  static const double kMaxContentWidth = 480.0;

  /// Maximum width for wide content like dashboards (desktop)
  static const double kMaxWideContentWidth = 800.0;

// ========== Group & Section Spacing ==========

  /// Spacing between major groups of content (e.g., between menu groups)
  static const double kGroupSpacing = 18.0;

  /// Spacing between individual tiles/items within a group
  static const double kTileSpacing = 4.0;

  /// Spacing between sections (slightly less than group spacing)
  static const double kSectionSpacing = 12.0;

  // ========== Page-level Padding ==========

  /// Standard horizontal padding for page content
  static const double kPageHorizontalPadding = 16.0;

  /// Standard vertical padding for page content
  static const double kPageVerticalPadding = 8.0;

  /// Extra bottom spacing to ensure content clears FAB and bottom navigation
  static const double kBottomSpacing = 24.0;

  // ========== Cards & Containers ==========

  /// Standard border radius for cards and containers
  static const double kCardRadius = 12.0;

  /// Standard internal padding for cards
  static const double kCardPadding = 16.0;

  // ========== Animation ==========

  /// Standard animation duration for transitions
  static const Duration kAnimationDuration = Duration(milliseconds: 300);

  // ========== Durations ==========
  static const Duration shortDuration = Duration(milliseconds: 200);
  static const Duration mediumDuration = Duration(milliseconds: 300);

  /// Standard animation curve for smooth easing
  static const Curve kAnimationCurve = Curves.easeOutCubic;

  /// Base duration for staggered animations
  static const int kStaggerAnimationBaseDuration = 600;

  /// Step delay between staggered animation items
  static const int kStaggerAnimationStep = 200;
}
