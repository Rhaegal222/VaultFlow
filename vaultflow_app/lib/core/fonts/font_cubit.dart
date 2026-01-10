import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/core/fonts/font_config.dart';
import 'package:vaultflow_app/core/fonts/font_repository.dart';
import 'package:vaultflow_app/core/fonts/font_state.dart';

/// Cubit for managing font state globally
class FontCubit extends Cubit<FontState> {
  final FontRepository fontRepository;

  FontCubit(this.fontRepository) : super(const FontInitial());

  /// Load the saved font preference
  void loadFont() {
    try {
      final savedFont = fontRepository.getCurrentFont();
      emit(FontLoaded(savedFont));
    } catch (e) {
      emit(FontError(e.toString()));
      // Fallback to default
      emit(const FontLoaded(FontConfig.defaultFont));
    }
  }

  /// Set a new font and persist it
  Future<void> setFont(String fontFamily) async {
    try {
      await fontRepository.saveFont(fontFamily);
      emit(FontLoaded(fontFamily));
    } catch (e) {
      emit(FontError(e.toString()));
    }
  }

  /// Get current font family (convenience getter)
  String get currentFont {
    final s = state;
    if (s is FontLoaded) return s.fontFamily;
    return FontConfig.defaultFont;
  }
}

