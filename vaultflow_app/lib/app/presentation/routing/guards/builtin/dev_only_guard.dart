import 'package:vaultflow_app/app/presentation/routing/guards/core/guard_context.dart';
import 'package:vaultflow_app/app/presentation/routing/guards/core/guard_interface.dart';
import 'package:vaultflow_app/app/presentation/routing/guards/core/guard_result.dart';

class DevOnlyGuard implements RouteGuard {
  DevOnlyGuard();
  @override
  String get type => 'dev_only';

  @override
  GuardResult evaluate({
    required dynamic config,
    required GuardContext context,
  }) {
    final isDev = context.permissions.contains('read-debug');
    final isUnlocked = context.isDebugUnlocked;

    return isDev || isUnlocked
        ? const GuardResult.allow()
        : const GuardResult.deny(reason: 'forbidden');
  }
}

