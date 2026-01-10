import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/profile/domain/entities/navigation_bar_style.dart';
import 'package:vaultflow_app/features/profile/domain/usecases/get_navigation_bar_style_usecase.dart';
import 'package:vaultflow_app/features/profile/domain/usecases/set_navigation_bar_style_usecase.dart';
import 'package:vaultflow_app/features/profile/presentation/cubit/navigation_bar_style_state.dart';

/// Cubit managing navigation bar style customization state.
/// Handles loading current style and persisting user selections.
class NavigationBarStyleCubit extends Cubit<NavigationBarStyleState> {
  final GetNavigationBarStyleUseCase getNavigationBarStyle;
  final SetNavigationBarStyleUseCase setNavigationBarStyle;

  NavigationBarStyleCubit({
    required this.getNavigationBarStyle,
    required this.setNavigationBarStyle,
  }) : super(const NavigationBarStyleInitial());

  /// Loads the current navigation bar style from storage.
  /// Emits Loading -> Loaded or Error states.
  Future<void> loadStyle() async {
    emit(const NavigationBarStyleLoading());

    final result = await getNavigationBarStyle(NoParams());
    result.fold(
      (failure) => emit(const NavigationBarStyleError(
          'Impossibile caricare lo stile di navigazione')),
      (style) => emit(NavigationBarStyleLoaded(style)),
    );
  }

  /// Persists a new navigation bar style selection.
  /// Updates UI optimistically, then saves to storage.
  Future<void> selectStyle(NavigationBarStyle style) async {
    final previous = state;
    emit(NavigationBarStyleLoaded(style));
    (await setNavigationBarStyle(style)).fold(
      (_) {
        emit(previous);
        emit(const NavigationBarStyleError('Errore salvataggio.'));
      },
      (_) {},
    );
  }
}

