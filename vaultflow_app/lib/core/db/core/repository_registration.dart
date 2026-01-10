// lib/core/db/core/repository_registration.dart
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';

abstract class RepositoryRegistration<T extends Object> {
  Type get interfaceType => T;
  T create(AppDatabase db);

  void register(GetIt sl, AppDatabase db) {
    sl.registerLazySingleton<T>(() => create(db));
  }
}

