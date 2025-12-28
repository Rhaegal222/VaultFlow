import 'dart:async';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow/features/sync/domain/repositories/sync_repository.dart';
import 'package:vaultflow/features/sync/presentation/cubit/sync_state.dart';

class SyncCubit extends Cubit<SyncState> {
  final SyncRepository repository;
  StreamSubscription? _statusSubscription;

  SyncCubit({required this.repository}) : super(SyncInitial()) {
    _statusSubscription = repository.statusStream.listen((status) {
      emit(SyncUpdate(status));
    });
  }

  Future<void> syncData() async {
    await repository.syncData();
  }

  Future<void> exportData(String password) async {
    await repository.exportVault(password);
  }

  @override
  Future<void> close() {
    _statusSubscription?.cancel();
    return super.close();
  }
}
