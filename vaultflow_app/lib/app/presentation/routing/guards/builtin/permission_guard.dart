import 'package:vaultflow_app/app/presentation/routing/guards/core/guard_interface.dart';
import 'package:vaultflow_app/app/presentation/routing/guards/core/guard_context.dart';
import 'package:vaultflow_app/app/presentation/routing/guards/core/guard_result.dart';

/// Guard "permission"
/// Config accepted:
/// - 'permission_name' : allows access only if the user has the 'permission_name' permission.
class PermissionGuard implements RouteGuard {
  PermissionGuard();

  @override
  String get type => 'permission';

  @override
  GuardResult evaluate({
    required dynamic config,
    required GuardContext context,
  }) {
    final requiredPermission = (config ?? '').toString().trim();

    if (requiredPermission.isEmpty) {
      // No permission specified, allow access
      return const GuardResult.allow();
    }

    final hasPermission = context.permissions.contains(requiredPermission);

    if (hasPermission) {
      return const GuardResult.allow();
    } else {
      return const GuardResult.deny(reason: 'forbidden');
    }
  }
}

