import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/common/widgets/controls/inputs/file_control.dart';

class DebugUiInputsState extends Equatable {
  final List<FileAttachment> files;

  const DebugUiInputsState({
    this.files = const [],
  });

  DebugUiInputsState copyWith({
    List<FileAttachment>? files,
  }) {
    return DebugUiInputsState(
      files: files ?? this.files,
    );
  }

  @override
  List<Object?> get props => [files];
}

