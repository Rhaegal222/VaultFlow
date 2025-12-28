import 'package:equatable/equatable.dart';

class TimeTravelState extends Equatable {
  final DateTime deviceTime;
  final DateTime appTime;
  final Duration offset;

  const TimeTravelState({
    required this.deviceTime,
    required this.appTime,
    required this.offset,
  });

  bool get isMocking => offset.inSeconds != 0;

  TimeTravelState copyWith({
    DateTime? deviceTime,
    DateTime? appTime,
    Duration? offset,
  }) {
    return TimeTravelState(
      deviceTime: deviceTime ?? this.deviceTime,
      appTime: appTime ?? this.appTime,
      offset: offset ?? this.offset,
    );
  }

  @override
  List<Object> get props => [deviceTime, appTime, offset];
}
