import 'package:flutter_bloc/flutter_bloc.dart';

class DebugAccessCubit extends Cubit<bool> {
  DebugAccessCubit() : super(false);

  void unlock() => emit(true);
  void lock() => emit(false);
}
