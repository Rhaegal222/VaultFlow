// lib/features/debug/presentation/debug_ui/cubit/ui_loaders_state.dart

import 'package:equatable/equatable.dart';

class UiLoadersState extends Equatable {
  final double progress;
  final bool isLoading;

  const UiLoadersState({
    this.progress = 0.0,
    this.isLoading = false,
  });

  UiLoadersState copyWith({
    double? progress,
    bool? isLoading,
  }) {
    return UiLoadersState(
      progress: progress ?? this.progress,
      isLoading: isLoading ?? this.isLoading,
    );
  }

  @override
  List<Object?> get props => [progress, isLoading];
}
