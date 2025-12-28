import 'package:flutter/widgets.dart';
import 'package:vaultflow/l10n/app_localizations.dart';

export 'package:vaultflow/l10n/app_localizations.dart';

extension L10nExtensions on BuildContext {
  AppLocalizations get l10n => AppLocalizations.of(this)!;
}
