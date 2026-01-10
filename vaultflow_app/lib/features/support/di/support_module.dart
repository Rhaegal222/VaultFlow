import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/core/db/core/migration_metadata.dart';
import 'package:vaultflow_app/core/module/feature_module.dart';
import 'package:vaultflow_app/features/support/data/datasources/support_remote_datasource.dart';
import 'package:vaultflow_app/features/support/data/repositories/support_repository_impl.dart';
import 'package:vaultflow_app/features/support/domain/repositories/support_repository.dart';

import 'package:vaultflow_app/core/notifications/handlers/reverb_subscription_manager.dart';
import 'package:vaultflow_app/core/notifications/local/local_notification_datasource.dart';
import 'package:vaultflow_app/core/notifications/ports/notification_port.dart';
import 'package:vaultflow_app/features/auth/domain/repositories/auth_repository.dart';
import 'package:vaultflow_app/features/support/notifications/support_notification_handler.dart';

class SupportModule extends FeatureModule {
  @override
  String get id => 'support';

  @override
  List<MigrationMetadata> get migrations => [];

  @override
  List<RouteBase> get routes => [];

  @override
  Future<void> registerDependencies(GetIt sl, AppDatabase db) async {
    // Data Sources
    sl.registerLazySingleton<SupportRemoteDataSource>(
      () => SupportRemoteDataSourceImpl(dio: sl()),
    );

    // Repositories
    sl.registerLazySingleton<SupportRepository>(
      () => SupportRepositoryImpl(remoteDataSource: sl()),
    );

    // Notifications
    sl.registerLazySingleton<SupportNotificationHandler>(
      () => SupportNotificationHandler(
        subscriptionManager: sl<ReverbSubscriptionManager>(),
        localNotifications:
            sl<NotificationPort>() as LocalNotificationDataSource,
        authRepository: sl<AuthRepository>(),
      ),
    );

    // Note: Cubits are created via BlocProvider in pages with GetIt.I<SupportRepository>()
  }
}

