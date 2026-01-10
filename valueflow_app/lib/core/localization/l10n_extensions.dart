import 'package:flutter/widgets.dart';
import 'package:kmsmobile/l10n/app_localizations.dart';

export 'package:kmsmobile/l10n/app_localizations.dart';

extension L10nExtensions on BuildContext {
  AppLocalizations get l10n => AppLocalizations.of(this)!;
}
