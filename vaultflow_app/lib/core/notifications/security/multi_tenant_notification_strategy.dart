import 'package:vaultflow_app/core/notifications/domain/models/notification_payload.dart';

abstract class MultiTenantNotificationStrategy {
  Future<bool> shouldHandle(NotificationPayload payload);
  Future<void> switchTenantIfNeeded(NotificationPayload payload);
}

class MultiTenantNotificationStrategyImpl
    implements MultiTenantNotificationStrategy {
  // Inject TenantService or similar

  @override
  Future<bool> shouldHandle(NotificationPayload payload) async {
    final tenantId = payload.metadata?['tenant_id'];
    if (tenantId == null) return true; // Global notification

    // Check if user belongs to this tenant
    // return tenantService.hasAccess(tenantId);
    return true;
  }

  @override
  Future<void> switchTenantIfNeeded(NotificationPayload payload) async {
    final tenantId = payload.metadata?['tenant_id'];
    if (tenantId != null) {
      // final currentTenant = tenantService.currentTenant;
      // if (currentTenant != tenantId) {
      //   await tenantService.switchTenant(tenantId);
      // }
    }
  }
}

