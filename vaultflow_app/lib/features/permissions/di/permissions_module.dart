import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/core/db/core/migration_metadata.dart';
import 'package:vaultflow_app/core/module/feature_module.dart';
import 'package:vaultflow_app/features/permissions/data/datasources/permission_remote_datasource.dart';
import 'package:vaultflow_app/features/permissions/data/datasources/permission_remote_datasource_impl.dart';
import 'package:vaultflow_app/features/permissions/data/repositories/permission_repository_impl.dart';
import 'package:vaultflow_app/features/permissions/domain/repositories/permission_repository.dart';
import 'package:vaultflow_app/features/permissions/domain/usecases/approve_permission_usecase.dart';
import 'package:vaultflow_app/features/permissions/domain/usecases/create_permission_usecase.dart';
import 'package:vaultflow_app/features/permissions/domain/usecases/delete_permission_usecase.dart';
import 'package:vaultflow_app/features/permissions/domain/usecases/get_employee_permissions_usecase.dart';
import 'package:vaultflow_app/features/permissions/domain/usecases/get_my_permissions_usecase.dart';
import 'package:vaultflow_app/features/permissions/domain/usecases/reject_permission_usecase.dart';
import 'package:vaultflow_app/features/permissions/domain/usecases/update_permission_usecase.dart';
import 'package:vaultflow_app/features/permissions/domain/usecases/upload_certificate_usecase.dart';
import 'package:vaultflow_app/features/permissions/presentation/cubit/employee_permissions_cubit.dart';
import 'package:vaultflow_app/features/permissions/presentation/cubit/my_permissions_cubit.dart';
import 'package:vaultflow_app/features/permissions/presentation/cubit/permission_action_cubit.dart';
import 'package:vaultflow_app/features/permissions/presentation/cubit/permission_request_cubit.dart';

class PermissionsModule extends FeatureModule {
  @override
  String get id => 'permissions';

  @override
  List<MigrationMetadata> get migrations => [];

  @override
  List<RouteBase> get routes => [];

  @override
  Future<void> registerDependencies(GetIt sl, AppDatabase db) async {
    // Data Sources
    sl.registerLazySingleton<PermissionRemoteDataSource>(
      () => PermissionRemoteDataSourceImpl(dio: sl()),
    );

    // Repositories
    sl.registerLazySingleton<PermissionRepository>(
      () => PermissionRepositoryImpl(remoteDataSource: sl()),
    );

    // Use Cases
    sl.registerLazySingleton(() => GetMyPermissionsUseCase(sl()));
    sl.registerLazySingleton(() => GetEmployeePermissionsUseCase(sl()));
    sl.registerLazySingleton(() => CreatePermissionUseCase(sl()));
    sl.registerLazySingleton(() => DeletePermissionUseCase(sl()));
    sl.registerLazySingleton(() => UpdatePermissionUseCase(sl()));
    sl.registerLazySingleton(() => UploadCertificateUseCase(sl()));
    sl.registerLazySingleton(() => ApprovePermissionUseCase(sl()));
    sl.registerLazySingleton(() => RejectPermissionUseCase(sl()));

    // Cubits
    sl.registerFactory(() => MyPermissionsCubit(getMyPermissionsUseCase: sl()));
    sl.registerFactory(
        () => EmployeePermissionsCubit(getEmployeePermissionsUseCase: sl()));
    sl.registerFactory(
        () => PermissionRequestCubit(createPermissionUseCase: sl()));
    sl.registerFactory(() => PermissionActionCubit(
          approvePermissionUseCase: sl(),
          rejectPermissionUseCase: sl(),
          deletePermissionUseCase: sl(),
          uploadCertificateUseCase: sl(),
        ));
  }
}

