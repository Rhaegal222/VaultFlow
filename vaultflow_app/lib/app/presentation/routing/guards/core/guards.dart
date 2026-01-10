import 'package:vaultflow_app/app/presentation/routing/guards/builtin/auth_guard.dart';
import 'package:vaultflow_app/app/presentation/routing/guards/builtin/dev_only_guard.dart';
import 'package:vaultflow_app/app/presentation/routing/guards/builtin/feature_flag_guard.dart';
import 'package:vaultflow_app/app/presentation/routing/guards/builtin/role_guard.dart';
import 'package:vaultflow_app/app/presentation/routing/guards/builtin/system_guard.dart';
import 'package:vaultflow_app/app/presentation/routing/guards/core/guard_registry.dart';
import 'package:vaultflow_app/app/presentation/routing/guards/builtin/permission_guard.dart';

class Guards {
  static void bootstrap() {
    final reg = GuardRegistry.I;

    // Tipi base
    reg.register(SystemGuard());
    reg.register(AuthGuard());
    reg.register(RoleGuard());
    reg.register(FeatureFlagGuard());
    reg.register(DevOnlyGuard());
    reg.register(PermissionGuard());
  }
}

