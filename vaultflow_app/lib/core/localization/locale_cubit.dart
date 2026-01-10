import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/app/config/app_defaults.dart';
import 'locale_repository.dart';
import 'locale_state.dart';

class LocaleCubit extends Cubit<LocaleState> {
  final LocaleRepository localeRepository;

  LocaleCubit(this.localeRepository) : super(const LocaleInitial());

  Future<void> loadLocale() async {
    try {
      final savedLocale = await localeRepository.getSavedLocale();
      if (savedLocale != null) {
        emit(LocaleLoaded(savedLocale));
      } else {
        // If no locale is saved, we don't emit anything, allowing the app to use system default
        // or we could emit a default locale here if we wanted to force one.
        // For now, let's assume we want to fallback to system default which is handled by MaterialApp.
        // But to be explicit in state, we might want to emit a default 'en' if nothing else.
        // However, the requirement says "support System Default".
        // If we emit nothing (Initial), the BlocBuilder in main needs to handle it.
        emit(const LocaleLoaded(AppDefaults.locale)); // Default fallback
      }
    } catch (e) {
      emit(LocaleError(e.toString()));
    }
  }

  Future<void> setLocale(Locale locale) async {
    try {
      await localeRepository.saveLocale(locale);
      emit(LocaleLoaded(locale));
    } catch (e) {
      emit(LocaleError(e.toString()));
    }
  }
}

