import 'package:flutter/material.dart';

/// Callback to resolve the locale when the app starts or user changes device settings.
Locale? localeResolutionCallback(
    Locale? locale, Iterable<Locale> supportedLocales) {
  if (locale == null) {
    return supportedLocales.first;
  }

  // Check if the current device locale is supported
  for (final supportedLocale in supportedLocales) {
    if (supportedLocale.languageCode == locale.languageCode) {
      return supportedLocale;
    }
  }

  // If not supported, return the first supported locale (usually English)
  return supportedLocales.first;
}
