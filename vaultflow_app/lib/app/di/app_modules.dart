import 'package:vaultflow_app/core/tasks/di/tasks_module.dart';
import 'package:vaultflow_app/core/infrastructure/di/infrastructure_module.dart';
import 'package:vaultflow_app/core/localization/di/localization_module.dart';
import 'package:vaultflow_app/core/logging/di/logging_module.dart';
import 'package:vaultflow_app/core/module/feature_module.dart';
import 'package:vaultflow_app/core/monitoring/di/monitoring_module.dart';
import 'package:vaultflow_app/core/network/di/network_module.dart';
import 'package:vaultflow_app/core/notifications/di/notification_module.dart';
import 'package:vaultflow_app/core/theme/di/theme_module.dart';
// import 'package:vaultflow_app/features/time/di/time_module.dart';
// import 'package:vaultflow_app/features/activities/di/activities_module.dart';
import 'package:vaultflow_app/features/auth/di/auth_module.dart';
import 'package:vaultflow_app/features/dashboard/di/dashboard_module.dart';
import 'package:vaultflow_app/features/debug/di/debug_module.dart';
import 'package:vaultflow_app/features/error/di/error_module.dart';
import 'package:vaultflow_app/core/location/di/location_module.dart';

import 'package:vaultflow_app/features/profile/di/profile_module.dart';
import 'package:vaultflow_app/features/support/di/support_module.dart';
import 'package:vaultflow_app/features/system_health/di/system_health_module.dart';
// import 'package:vaultflow_app/features/timestamp/di/timestamp_module.dart';
import 'package:vaultflow_app/features/version_control/di/version_control_module.dart';
import 'package:vaultflow_app/features/transactions/di/transaction_module.dart';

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
    // ActivitiesModule(),
    // TimeModule(),
    // TimestampModule(),
    VersionControlModule(),
    ProfileModule(),
    DashboardModule(),
    LocationModule(),
    SystemHealthModule(),
    ErrorModule(),
    DebugModule(),
    SupportModule(),
    TransactionModule(),
  ];
}
