import 'package:equatable/equatable.dart';

class DebugUiLoadersState extends Equatable {
  final double linearProgress;
  final double circularProgress;

  const DebugUiLoadersState({
    this.linearProgress = 0.35,
    this.circularProgress = 0.65,
  });

  DebugUiLoadersState copyWith({
    double? linearProgress,
    double? circularProgress,
  }) {
    return DebugUiLoadersState(
      linearProgress: linearProgress ?? this.linearProgress,
      circularProgress: circularProgress ?? this.circularProgress,
    );
  }

  @override
  List<Object?> get props => [linearProgress, circularProgress];
}
