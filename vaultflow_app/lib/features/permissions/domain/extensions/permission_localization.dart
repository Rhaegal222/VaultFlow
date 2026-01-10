import 'package:flutter/material.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/permissions/domain/entities/permission.dart';
import 'package:vaultflow_app/features/permissions/domain/enums/permission_status_enum.dart';
import 'package:vaultflow_app/features/permissions/domain/enums/permission_type_enum.dart';

/// Extension to provide localized display strings for Permission enums
extension PermissionLocalization on Permission {
  /// Get localized type display string (uppercase)
  String localizedType(BuildContext context) {
    final l10n = context.l10n;
    switch (type) {
      case PermissionType.vacation:
        return l10n.permissions_typeVacationDisplay;
      case PermissionType.illness:
        return l10n.permissions_typeIllnessDisplay;
      case PermissionType.hourlyLeave:
      case PermissionType.leave:
        return l10n.permissions_typeLeaveDisplay;
      case PermissionType.other:
        return l10n.permissions_typeOtherDisplay;
    }
  }

  /// Get localized status display string (uppercase)
  String localizedStatus(BuildContext context) {
    final l10n = context.l10n;
    switch (status) {
      case PermissionStatus.pending:
        return l10n.permissions_statusPending;
      case PermissionStatus.approved:
        return l10n.permissions_statusApproved;
      case PermissionStatus.rejected:
        return l10n.permissions_statusRejected;
    }
  }
}

