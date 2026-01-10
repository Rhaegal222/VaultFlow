import 'package:vaultflow_app/app/presentation/routing/navigation/navigation_service.dart';
import 'package:vaultflow_app/core/notifications/domain/models/notification_payload.dart';

class NotificationRouter {
  final NavigationService _navigationService;

  NotificationRouter({NavigationService? navigationService})
      : _navigationService = navigationService ?? NavigationService.I;

  void handleNotification(NotificationPayload payload) {
    if (payload.route != null && payload.route!.isNotEmpty) {
      // Use goSafe to navigate to the route specified in the payload
      // We can also pass data as query parameters or extra if needed,
      // but for now we assume the route string is complete (e.g. /details/123)
      _navigationService.goSafe(payload.route!);
    } else {
      // Default behavior if no route is specified (e.g. go to home or notifications list)
      // For now, we do nothing or could log it.
    }
  }
}

