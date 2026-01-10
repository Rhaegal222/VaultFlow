import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/core/db/core/migration_metadata.dart';
import 'package:vaultflow_app/core/infrastructure/data/services/file_picker_service_impl.dart';
import 'package:vaultflow_app/core/infrastructure/data/services/system_settings_service_impl.dart';
import 'package:vaultflow_app/core/infrastructure/data/services/url_service_impl.dart';
import 'package:vaultflow_app/core/infrastructure/domain/services/device_info_service.dart';
import 'package:vaultflow_app/core/infrastructure/domain/services/file_picker_service.dart';
import 'package:vaultflow_app/core/infrastructure/domain/services/system_settings_service.dart';
import 'package:vaultflow_app/core/infrastructure/domain/services/url_service.dart';
import 'package:vaultflow_app/core/module/feature_module.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Module for infrastructure services (file picker, system settings, URL launcher)
class InfrastructureModule extends FeatureModule {
  @override
  String get id => 'infrastructure_module';

  @override
  List<MigrationMetadata> get migrations => [];

  @override
  List<RouteBase> get routes => [];

  @override
  Future<void> registerDependencies(GetIt sl, AppDatabase database) async {
    // Device Info Service
    if (!sl.isRegistered<DeviceInfoService>()) {
      sl.registerLazySingleton<DeviceInfoService>(() => DeviceInfoService());
    }

    // Flutter Secure Storage
    if (!sl.isRegistered<FlutterSecureStorage>()) {
      sl.registerLazySingleton<FlutterSecureStorage>(
          () => const FlutterSecureStorage());
    }

    // Shared Preferences (Async)
    if (!sl.isRegistered<SharedPreferences>()) {
      final prefs = await SharedPreferences.getInstance();
      sl.registerLazySingleton<SharedPreferences>(() => prefs);
    }

    // File Picker Service
    if (!sl.isRegistered<FilePickerService>()) {
      sl.registerLazySingleton<FilePickerService>(
        () => FilePickerServiceImpl(),
      );
    }

    // System Settings Service
    if (!sl.isRegistered<SystemSettingsService>()) {
      sl.registerLazySingleton<SystemSettingsService>(
        () => SystemSettingsServiceImpl(),
      );
    }

    // URL Service
    if (!sl.isRegistered<UrlService>()) {
      sl.registerLazySingleton<UrlService>(
        () => UrlServiceImpl(),
      );
    }

    // Connectivity
    if (!sl.isRegistered<Connectivity>()) {
      sl.registerLazySingleton<Connectivity>(
        () => Connectivity(),
      );
    }
  }
}

