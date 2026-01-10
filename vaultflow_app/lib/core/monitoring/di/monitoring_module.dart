import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/core/db/core/migration_metadata.dart';
import 'package:vaultflow_app/core/module/feature_module.dart';

import 'package:vaultflow_app/core/monitoring/core/observer_bus.dart';
import 'package:vaultflow_app/core/monitoring/core/observer_manager.dart';
import 'package:vaultflow_app/core/monitoring/diagnostics/observer_diagnostics.dart';

class MonitoringModule extends FeatureModule {
  @override
  String get id => 'monitoring';

  @override
  List<MigrationMetadata> get migrations => [];

  @override
  List<RouteBase> get routes => [];

  @override
  Future<void> registerDependencies(GetIt sl, AppDatabase db) async {
    if (!sl.isRegistered<ObserverBus>()) {
      sl.registerLazySingleton<ObserverBus>(() => ObserverBus());
    }

    if (!sl.isRegistered<ObserverManager>()) {
      sl.registerLazySingleton<ObserverManager>(
        () => ObserverManager(sl<ObserverBus>()),
      );
    }

    if (!sl.isRegistered<ObserverDiagnostics>()) {
      sl.registerLazySingleton<ObserverDiagnostics>(
        () => ObserverDiagnostics(sl<ObserverBus>()),
      );
    }
  }
}

