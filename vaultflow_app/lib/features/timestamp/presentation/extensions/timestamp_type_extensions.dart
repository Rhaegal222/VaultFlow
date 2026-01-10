import 'package:flutter/widgets.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/timestamp.dart';

extension TimestampTypeLocalization on TimestampType {
  String localizedDescription(BuildContext context) {
    switch (this) {
      case TimestampType.work:
        return context.l10n.timestamp_type_work;
      case TimestampType.overtime:
        return context.l10n.timestamp_type_overtime;
      case TimestampType.onCall:
        return context.l10n.timestamp_type_onCall;
      case TimestampType.travel:
        return context.l10n.timestamp_type_travel;
      case TimestampType.other:
        return context.l10n.timestamp_type_other;
    }
  }
}

