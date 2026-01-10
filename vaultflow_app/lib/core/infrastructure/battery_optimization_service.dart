import 'dart:io';
import 'package:flutter/foundation.dart';
import 'package:permission_handler/permission_handler.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Service to request battery optimization exemption on Android devices.
///
/// Samsung (OneUI) and other manufacturers aggressively kill apps in the background.
/// Requesting this exemption shows a system dialog asking the user to allow
/// the app to run without battery restrictions, similar to banking apps.
class BatteryOptimizationService {
  static const _prefKey = 'battery_optimization_requested_v1';

  /// Request battery optimization exemption (one-time prompt).
  ///
  /// This should be called after login to ensure the user receives
  /// notifications and background tasks run reliably.
  Future<void> requestExemptionIfNeeded() async {
    if (!Platform.isAndroid) return;

    try {
      final prefs = await SharedPreferences.getInstance();
      final alreadyRequested = prefs.getBool(_prefKey) ?? false;

      if (!alreadyRequested) {
        final isExempt = await Permission.ignoreBatteryOptimizations.isGranted;
        if (!isExempt) {
          debugPrint(
              '[BatteryOptimizationService] Requesting battery optimization exemption...');
          final result = await Permission.ignoreBatteryOptimizations.request();
          debugPrint('[BatteryOptimizationService] Result: $result');
        } else {
          debugPrint(
              '[BatteryOptimizationService] Already exempt from battery optimization');
        }
        await prefs.setBool(_prefKey, true);
      }
    } catch (e) {
      debugPrint('[BatteryOptimizationService] Error requesting exemption: $e');
    }
  }

  /// Check if battery optimization exemption is granted.
  Future<bool> get isExempt async {
    if (!Platform.isAndroid) return true;
    return await Permission.ignoreBatteryOptimizations.isGranted;
  }

  /// Force re-request exemption (for settings/debug purposes).
  Future<void> forceRequest() async {
    if (!Platform.isAndroid) return;

    final isExempt = await Permission.ignoreBatteryOptimizations.isGranted;
    if (!isExempt) {
      await Permission.ignoreBatteryOptimizations.request();
    }
  }
}
