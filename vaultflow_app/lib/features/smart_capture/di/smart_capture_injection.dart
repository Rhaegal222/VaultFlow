import 'package:get_it/get_it.dart';
import 'package:dio/dio.dart';
import '../data/datasources/smart_capture_remote_datasource.dart';
import '../data/repositories/smart_capture_repository.dart';
import '../presentation/cubit/smart_capture_cubit.dart';

/// SmartCapture dependency injection module
void registerSmartCaptureDependencies(GetIt getIt) {
  // Data Sources
  getIt.registerLazySingleton<SmartCaptureRemoteDataSource>(
    () => SmartCaptureRemoteDataSourceImpl(client: getIt<Dio>()),
  );

  // Repository
  getIt.registerLazySingleton<SmartCaptureRepository>(
    () => SmartCaptureRepositoryImpl(remoteDataSource: getIt()),
  );

  // Cubit (factory for multiple instances)
  getIt.registerFactory<SmartCaptureCubit>(
    () => SmartCaptureCubit(repository: getIt()),
  );
}
