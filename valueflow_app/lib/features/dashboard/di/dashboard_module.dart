import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:kmsmobile/app/data/database/app_database.dart';
import 'package:kmsmobile/core/db/core/migration_metadata.dart';
import 'package:kmsmobile/core/module/feature_module.dart';
import 'package:kmsmobile/features/dashboard/presentation/cubit/dashboard_cubit.dart';

class DashboardModule extends FeatureModule {
  @override
  String get id => 'dashboard';

  @override
  List<MigrationMetadata> get migrations => [];

  @override
  List<RouteBase> get routes => [];

  @override
  Future<void> registerDependencies(GetIt sl, AppDatabase db) async {
    // Cubit
    sl.registerFactory(() => DashboardCubit());
  }
}
