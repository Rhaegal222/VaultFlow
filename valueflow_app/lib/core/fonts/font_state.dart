import 'package:equatable/equatable.dart';

/// States for font management
abstract class FontState extends Equatable {
  const FontState();

  @override
  List<Object?> get props => [];
}

/// Initial state before font is loaded
class FontInitial extends FontState {
  const FontInitial();
}

/// Font has been loaded
class FontLoaded extends FontState {
  final String fontFamily;

  const FontLoaded(this.fontFamily);

  @override
  List<Object?> get props => [fontFamily];
}

/// Error loading font
class FontError extends FontState {
  final String message;

  const FontError(this.message);

  @override
  List<Object?> get props => [message];
}
