import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/profile/domain/entities/navigation_bar_style.dart';

/// Base class for all navigation bar style states.
abstract class NavigationBarStyleState extends Equatable {
  const NavigationBarStyleState();

  @override
  List<Object?> get props => [];
}

/// Initial state before any data is loaded.
class NavigationBarStyleInitial extends NavigationBarStyleState {
  const NavigationBarStyleInitial();
}

/// State indicating navbar style is being loaded.
class NavigationBarStyleLoading extends NavigationBarStyleState {
  const NavigationBarStyleLoading();
}

/// State indicating navbar style was successfully loaded.
class NavigationBarStyleLoaded extends NavigationBarStyleState {
  final NavigationBarStyle style;

  const NavigationBarStyleLoaded(this.style);

  @override
  List<Object?> get props => [style];
}

/// State indicating an error occurred.
class NavigationBarStyleError extends NavigationBarStyleState {
  final String message;

  const NavigationBarStyleError(this.message);

  @override
  List<Object?> get props => [message];
}

