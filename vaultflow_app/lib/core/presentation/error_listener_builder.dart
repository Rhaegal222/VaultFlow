// lib/core/presentation/error_listener_builder.dart
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/common/widgets/controls/dialogs/control_dialog.dart';

/// Builder for creating error listeners that automatically show dialogs
/// when errors occur in Cubit states.
///
/// Usage:
/// ```dart
/// PageScaffold(
///   errorListener: ErrorListenerBuilder.forCubit<MyCubit, MyState>(
///     hasError: (state) => state.error != null,
///     getErrorMessage: (state) => state.error!,
///   ),
///   body: ...,
/// )
/// ```
class ErrorListenerBuilder {
  const ErrorListenerBuilder._();

  /// Creates an error listener for a specific Cubit type.
  ///
  /// [hasError]: Function to determine if the state contains an error
  /// [getErrorMessage]: Function to extract the error message from the state
  /// [onErrorShown]: Optional callback after error dialog is displayed
  static Widget Function(Widget child)
      forCubit<C extends StateStreamable<S>, S>({
    required bool Function(S state) hasError,
    required String Function(S state) getErrorMessage,
    VoidCallback? onErrorShown,
  }) {
    return (Widget child) {
      return BlocListener<C, S>(
        listenWhen: (previous, current) => hasError(current),
        listener: (context, state) {
          final message = getErrorMessage(state);
          ControlDialog.showError(
            context,
            message: message,
          );
          onErrorShown?.call();
        },
        child: child,
      );
    };
  }

  /// Creates an error listener for a state that has a simple error field.
  ///
  /// Assumes the state has a `String? error` field.
  ///
  /// Usage:
  /// ```dart
  /// PageScaffold(
  ///   errorListener: ErrorListenerBuilder.simple<MyCubit, MyState>(
  ///     getError: (state) => state.error,
  ///   ),
  ///   body: ...,
  /// )
  /// ```
  static Widget Function(Widget child) simple<C extends StateStreamable<S>, S>({
    required String? Function(S state) getError,
    VoidCallback? onErrorShown,
  }) {
    return forCubit<C, S>(
      hasError: (state) => getError(state) != null,
      getErrorMessage: (state) => getError(state)!,
      onErrorShown: onErrorShown,
    );
  }

  /// Creates an error listener for multiple Cubits.
  ///
  /// All error listeners will wrap the child widget.
  static Widget Function(Widget child) multi(
    List<Widget Function(Widget child)> listeners,
  ) {
    return (Widget child) {
      Widget result = child;
      // Apply listeners in reverse order so first listener is outermost
      for (final listener in listeners.reversed) {
        result = listener(result);
      }
      return result;
    };
  }
}

