import 'package:equatable/equatable.dart';

enum LocationAccuracy { low, balanced, high, best }

class LocationParams extends Equatable {
  final LocationAccuracy accuracy;
  final int distanceFilter;
  final Duration? timeLimit;

  const LocationParams({
    this.accuracy = LocationAccuracy.high,
    this.distanceFilter = 0,
    this.timeLimit,
  });

  @override
  List<Object?> get props => [accuracy, distanceFilter, timeLimit];
}
