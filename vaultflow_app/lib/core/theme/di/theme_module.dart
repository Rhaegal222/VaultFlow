import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/core/db/core/migration_metadata.dart';
import 'package:vaultflow_app/core/fonts/font_cubit.dart';
import 'package:vaultflow_app/core/fonts/font_repository.dart';
import 'package:vaultflow_app/core/module/feature_module.dart';
import 'package:vaultflow_app/common/widgets/theme/decorators/core/decorator_notifier.dart';
import 'package:shared_preferences/shared_preferences.dart';

class ThemeModule extends FeatureModule {
  @override
  String get id => 'theme';

  @override
  List<MigrationMetadata> get migrations => [];

  @override
  List<RouteBase> get routes => [];

  @override
  Future<void> registerDependencies(GetIt sl, AppDatabase db) async {
    if (!sl.isRegistered<DecoratorNotifier>()) {
      sl.registerLazySingleton<DecoratorNotifier>(() => DecoratorNotifier());
    }

    // Font dependencies
    if (!sl.isRegistered<FontRepository>()) {
      sl.registerLazySingleton<FontRepository>(
        () => FontRepository(sl<SharedPreferences>()),
      );
    }
    if (!sl.isRegistered<FontCubit>()) {
      sl.registerLazySingleton<FontCubit>(
        () => FontCubit(sl<FontRepository>())..loadFont(),
      );
    }
  }
}

