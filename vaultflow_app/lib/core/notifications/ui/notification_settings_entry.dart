import 'package:flutter/material.dart';
import 'package:vaultflow_app/core/notifications/permission/notification_permission_service.dart';
import 'package:get_it/get_it.dart';
import 'package:permission_handler/permission_handler.dart';

class NotificationSettingsEntry extends StatelessWidget {
  const NotificationSettingsEntry({super.key});

  @override
  Widget build(BuildContext context) {
    return ListTile(
      leading: const Icon(Icons.notifications),
      title: const Text('Notifiche'),
      subtitle: const Text('Gestisci le preferenze di notifica'),
      trailing: const Icon(Icons.chevron_right),
      onTap: () async {
        // Check permission status
        final service = GetIt.I<NotificationPermissionService>();
        final status = await service.status;

        if (status.isDenied || status.isPermanentlyDenied) {
          // Open app settings if denied
          await service.openSettings();
        } else {
          // Navigate to in-app notification settings (to be implemented)
          // For now, show a dialog or snackbar
          if (context.mounted) {
            ScaffoldMessenger.of(context).showSnackBar(
              const SnackBar(
                  content: Text('Impostazioni notifiche in arrivo...')),
            );
          }
        }
      },
    );
  }
}

