import 'package:vaultflow/core/tasks/di/tasks_module.dart';
import 'package:vaultflow/core/infrastructure/di/infrastructure_module.dart';
import 'package:vaultflow/core/localization/di/localization_module.dart';
import 'package:vaultflow/core/logging/di/logging_module.dart';
import 'package:vaultflow/core/module/feature_module.dart';
import 'package:vaultflow/core/monitoring/di/monitoring_module.dart';
import 'package:vaultflow/core/network/di/network_module.dart';
import 'package:vaultflow/core/notifications/di/notification_module.dart';
import 'package:vaultflow/core/theme/di/theme_module.dart';
import 'package:vaultflow/features/auth/di/auth_module.dart';
import 'package:vaultflow/features/dashboard/di/dashboard_module.dart';
import 'package:vaultflow/features/debug/di/debug_module.dart';
import 'package:vaultflow/features/error/di/error_module.dart';
import 'package:vaultflow/core/location/di/location_module.dart';
import 'package:vaultflow/features/profile/di/profile_module.dart';
import 'package:vaultflow/features/sync/di/sync_module.dart';

/// Registry of all active feature modules in the application.
/// This is the single point of truth for enabling/disabling features (e.g. Lite version).
class AppModules {
  static final List<FeatureModule> activeModules = [
    // Core Modules
    InfrastructureModule(),
    NetworkModule(),
    LoggingModule(),
    LocalizationModule(),
    ThemeModule(),
    NotificationModule(),
    MonitoringModule(),
    TasksModule(),

    // Feature Modules
    AuthModule(),
    ProfileModule(),
    DashboardModule(),
    LocationModule(),
    ErrorModule(),
    DebugModule(),
    SyncModule(),
  ];
}
