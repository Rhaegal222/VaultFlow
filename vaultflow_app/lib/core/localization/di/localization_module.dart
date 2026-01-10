import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/core/db/core/migration_metadata.dart';
import 'package:vaultflow_app/core/localization/locale_repository.dart';
import 'package:vaultflow_app/core/localization/locale_repository_impl.dart';
import 'package:vaultflow_app/core/module/feature_module.dart';
import 'package:vaultflow_app/core/localization/locale_cubit.dart';
import 'package:shared_preferences/shared_preferences.dart';

class LocalizationModule extends FeatureModule {
  @override
  String get id => 'localization';

  @override
  List<MigrationMetadata> get migrations => [];

  @override
  List<RouteBase> get routes => [];

  @override
  Future<void> registerDependencies(GetIt sl, AppDatabase db) async {
    if (!sl.isRegistered<LocaleRepository>()) {
      sl.registerLazySingleton<LocaleRepository>(
        () => LocaleRepositoryImpl(sl<SharedPreferences>()),
      );
    }

    if (!sl.isRegistered<LocaleCubit>()) {
      sl.registerFactory(() => LocaleCubit(sl<LocaleRepository>()));
    }
  }
}

