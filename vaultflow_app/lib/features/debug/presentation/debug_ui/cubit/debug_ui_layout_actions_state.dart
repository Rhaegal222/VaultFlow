import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/common/widgets/controls/inputs/file_control.dart';

class DebugUiLayoutActionsState extends Equatable {
  final bool isLoading;
  final bool isExpanded;
  final bool isExpanded2;
  final bool isExpanded3;
  final bool isExpanded4;
  final bool swipeSelected;
  final List<FileAttachment> files;

  const DebugUiLayoutActionsState({
    this.isLoading = false,
    this.isExpanded = false,
    this.isExpanded2 = false,
    this.isExpanded3 = false,
    this.isExpanded4 = false,
    this.swipeSelected = false,
    this.files = const [],
  });

  DebugUiLayoutActionsState copyWith({
    bool? isLoading,
    bool? isExpanded,
    bool? isExpanded2,
    bool? isExpanded3,
    bool? isExpanded4,
    bool? swipeSelected,
    List<FileAttachment>? files,
  }) {
    return DebugUiLayoutActionsState(
      isLoading: isLoading ?? this.isLoading,
      isExpanded: isExpanded ?? this.isExpanded,
      isExpanded2: isExpanded2 ?? this.isExpanded2,
      isExpanded3: isExpanded3 ?? this.isExpanded3,
      isExpanded4: isExpanded4 ?? this.isExpanded4,
      swipeSelected: swipeSelected ?? this.swipeSelected,
      files: files ?? this.files,
    );
  }

  @override
  List<Object?> get props => [
        isLoading,
        isExpanded,
        isExpanded2,
        isExpanded3,
        isExpanded4,
        swipeSelected,
        files,
      ];
}

