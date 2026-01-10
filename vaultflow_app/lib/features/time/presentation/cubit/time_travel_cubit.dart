import 'dart:async';

import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/features/time/domain/repositories/time_repository.dart';
import 'package:vaultflow_app/features/time/presentation/cubit/time_travel_state.dart';

class TimeTravelCubit extends Cubit<TimeTravelState> {
  final TimeRepository _timeRepository;
  Timer? _timer;

  TimeTravelCubit({
    required TimeRepository timeRepository,
  })  : _timeRepository = timeRepository,
        super(_createState(timeRepository));

  void init() {
    _refresh();
    _timer = Timer.periodic(const Duration(seconds: 1), (_) => _refresh());
  }

  @override
  Future<void> close() {
    _timer?.cancel();
    return super.close();
  }

  void _refresh() {
    emit(_createState(_timeRepository));
  }

  static TimeTravelState _createState(TimeRepository repo) {
    return TimeTravelState(
      deviceTime: DateTime.now(),
      appTime: repo.now,
      offset: repo.offset,
    );
  }

  Future<void> updateOffset(Duration delta) async {
    final newOffset = state.offset + delta;
    await _timeRepository.setTimeOffset(newOffset);
    _refresh();
  }

  Future<void> setAbsoluteTime(DateTime targetTime) async {
    final now = DateTime.now();
    final newOffset = targetTime.difference(now);
    await _timeRepository.setTimeOffset(newOffset);
    _refresh();
  }

  Future<void> resetTime() async {
    await _timeRepository.setTimeOffset(Duration.zero);
    _refresh();
  }
}

