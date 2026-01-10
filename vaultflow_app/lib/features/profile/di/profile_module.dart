import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/core/db/core/migration_metadata.dart';
import 'package:vaultflow_app/core/module/feature_module.dart';
import 'package:vaultflow_app/features/profile/data/datasources/navigation_bar_style_local_datasource.dart';
import 'package:vaultflow_app/features/profile/data/datasources/settings_local_datasource.dart';
import 'package:vaultflow_app/features/profile/data/repositories/navigation_bar_style_repository_impl.dart';
import 'package:vaultflow_app/features/profile/data/repositories/settings_repository_impl.dart';
import 'package:vaultflow_app/features/profile/domain/repositories/navigation_bar_style_repository.dart';
import 'package:vaultflow_app/features/profile/domain/repositories/settings_repository.dart';
import 'package:vaultflow_app/features/profile/domain/usecases/get_app_settings.dart';
import 'package:vaultflow_app/features/profile/domain/usecases/get_navigation_bar_style_usecase.dart';
import 'package:vaultflow_app/features/profile/domain/usecases/set_navigation_bar_style_usecase.dart';
import 'package:vaultflow_app/features/profile/domain/usecases/update_nav_style.dart';
import 'package:vaultflow_app/features/profile/domain/usecases/update_theme_mode.dart';
import 'package:vaultflow_app/features/profile/presentation/cubit/navigation_bar_style_cubit.dart';
import 'package:vaultflow_app/features/profile/presentation/cubit/settings_cubit.dart';
import 'package:vaultflow_app/features/profile/presentation/cubit/notification_settings_cubit.dart';

class ProfileModule extends FeatureModule {
  @override
  String get id => 'profile';

  @override
  List<MigrationMetadata> get migrations => [];

  @override
  List<RouteBase> get routes => [];

  @override
  Future<void> registerDependencies(GetIt sl, AppDatabase db) async {
    // =========================================================================
    // CUBITS
    // =========================================================================
    sl.registerFactory(
      () => SettingsCubit(
        getAppSettings: sl(),
        updateThemeMode: sl(),
        updateNavStyle: sl(),
      ),
    );

    sl.registerFactory(
      () => NotificationSettingsCubit(
        getPreferences: sl(),
        savePreferences: sl(),
      ),
    );

    sl.registerFactory(
      () => NavigationBarStyleCubit(
        getNavigationBarStyle: sl(),
        setNavigationBarStyle: sl(),
      ),
    );

    // =========================================================================
    // DATA SOURCES
    // =========================================================================
    sl.registerLazySingleton<SettingsLocalDataSource>(
      () => SettingsLocalDataSourceImpl(prefs: sl()),
    );

    // Navigation Bar Style Data Source
    sl.registerLazySingleton<NavigationBarStyleLocalDataSource>(
      () => NavigationBarStyleLocalDataSourceImpl(sl()),
    );

    // =========================================================================
    // REPOSITORIES
    // =========================================================================
    sl.registerLazySingleton<SettingsRepository>(
      () => SettingsRepositoryImpl(localDataSource: sl()),
    );

    // Navigation Bar Style Repository
    sl.registerLazySingleton<NavigationBarStyleRepository>(
      () => NavigationBarStyleRepositoryImpl(sl()),
    );

    // =========================================================================
    // USE CASES
    // =========================================================================
    sl.registerLazySingleton(() => GetAppSettings(sl()));
    sl.registerLazySingleton(() => UpdateThemeMode(sl()));
    sl.registerLazySingleton(() => UpdateNavStyle(sl()));

    // Navigation Bar Style Use Cases
    sl.registerLazySingleton(() => GetNavigationBarStyleUseCase(sl()));
    sl.registerLazySingleton(() => SetNavigationBarStyleUseCase(sl()));
  }
}

