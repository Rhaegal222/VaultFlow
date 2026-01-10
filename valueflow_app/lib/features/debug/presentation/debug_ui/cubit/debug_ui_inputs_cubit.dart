import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:kmsmobile/common/widgets/controls/inputs/file_control.dart';
import 'package:kmsmobile/features/debug/presentation/debug_ui/cubit/debug_ui_inputs_state.dart';

class DebugUiInputsCubit extends Cubit<DebugUiInputsState> {
  DebugUiInputsCubit() : super(const DebugUiInputsState());

  void updateFiles(List<FileAttachment> files) {
    emit(state.copyWith(files: files));
  }
}
