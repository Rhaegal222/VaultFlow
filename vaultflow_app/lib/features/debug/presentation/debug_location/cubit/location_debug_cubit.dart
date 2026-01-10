import 'dart:async';

import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/refresh_location_debug_info.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/send_debug_position.dart';
import 'package:vaultflow_app/features/debug/domain/usecases/watch_location_debug_info.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_location/cubit/location_debug_state.dart';

class LocationDebugCubit extends Cubit<LocationDebugState> {
  final WatchLocationDebugInfo watchLocationDebugInfo;
  final RefreshLocationDebugInfo refreshLocationDebugInfo;
  final SendDebugPosition sendDebugPosition;

  StreamSubscription? _subscription;

  LocationDebugCubit({
    required this.watchLocationDebugInfo,
    required this.refreshLocationDebugInfo,
    required this.sendDebugPosition,
  }) : super(LocationDebugInitial());

  Future<void> initialize() async {
    // Non emettere Loading se abbiamo già dati
    if (state is! LocationDebugLoaded) {
      emit(LocationDebugLoading());
    }

    // Inizializza il repository per iniziare il tracking
    final initResult = await watchLocationDebugInfo.repository.initialize();

    if (isClosed) return;

    initResult.fold(
      (failure) {
        emit(LocationDebugError(failure.message));
        return;
      },
      (_) {
        // Inizializzazione OK, continua
      },
    );

    // Avvia l'ascolto dello stream
    _subscription?.cancel();
    _subscription = watchLocationDebugInfo().listen(
      (info) {
        if (isClosed) return;
        emit(LocationDebugLoaded(info));
      },
      onError: (e) {
        if (isClosed) return;
        emit(LocationDebugError(e.toString()));
      },
    );

    // Forza un refresh iniziale
    await refresh();
  }

  Future<void> refresh() async {
    final result = await refreshLocationDebugInfo();
    result.fold(
      (failure) {
        // Mantiene lo stato corrente ma notifica l'errore se necessario
        // O emette uno stato di errore se non c'è nulla
        if (state is LocationDebugLoaded) {
          // Potremmo voler aggiungere un campo errore allo stato Loaded invece di sostituirlo
          // Per ora lasciamo così ma logghiamo
        } else {
          if (isClosed) return;
          emit(LocationDebugError(failure.message));
        }
      },
      (_) {}, // Lo stream aggiornerà lo stato
    );
  }

  Future<void> sendPosition() async {
    final currentState = state;
    if (currentState is LocationDebugLoaded) {
      final position = currentState.info.position;
      if (position != null) {
        final result = await sendDebugPosition(position);
        result.fold(
          (failure) => emit(LocationDebugError(failure.message)),
          (_) {
            // Successo gestito dal repository che aggiorna lo stream
          },
        );
      }
    }
  }

  @override
  Future<void> close() {
    _subscription?.cancel();
    return super.close();
  }
}

