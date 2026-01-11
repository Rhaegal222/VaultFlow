import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/core/db/core/migration_metadata.dart';
import 'package:vaultflow_app/core/module/feature_module.dart';
import 'package:vaultflow_app/features/transactions/data/datasources/transaction_remote_datasource.dart';
import 'package:vaultflow_app/features/transactions/data/repositories/transaction_repository_impl.dart';
import 'package:vaultflow_app/features/transactions/domain/repositories/transaction_repository.dart';
import 'package:vaultflow_app/features/transactions/presentation/cubit/transaction_cubit.dart';

class TransactionModule extends FeatureModule {
  @override
  String get id => 'transactions';

  @override
  List<MigrationMetadata> get migrations => [];

  @override
  List<RouteBase> get routes => []; // Add routes later when needed

  @override
  Future<void> registerDependencies(GetIt sl, AppDatabase db) async {
    // Data Source
    sl.registerLazySingleton<TransactionRemoteDataSource>(
      () => TransactionRemoteDataSourceImpl(client: sl()),
    );

    // Repository
    sl.registerLazySingleton<TransactionRepository>(
      () => TransactionRepositoryImpl(remoteDataSource: sl()),
    );

    // Cubit
    sl.registerFactory(() => TransactionCubit(repository: sl()));
  }
}
