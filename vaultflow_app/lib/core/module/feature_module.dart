import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/core/db/core/migration_metadata.dart';

/// Contratto che ogni Feature deve implementare per essere integrata nell'App.
///
/// Questo permette di disaccoppiare il Core/App dalle Feature specifiche,
/// abilitando la composizione dinamica dei moduli (es. versione Lite).
abstract class FeatureModule {
  /// Identificativo univoco del modulo (es. 'timestamp', 'auth').
  String get id;

  /// Registra le dipendenze della feature nel Service Locator (GetIt).
  ///
  /// [sl] Istanza di GetIt.
  /// [db] Istanza del database applicativo (per registrare DAO).
  Future<void> registerDependencies(GetIt sl, AppDatabase db);

  /// Restituisce la lista delle migrazioni del database specifiche per questa feature.
  List<MigrationMetadata> get migrations;

  /// Restituisce la lista delle rotte di navigazione della feature.
  List<RouteBase> get routes;
}

