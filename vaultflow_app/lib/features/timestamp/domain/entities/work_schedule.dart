import 'package:equatable/equatable.dart';

class WorkSchedule extends Equatable {
  final String start;
  final String end;

  const WorkSchedule({
    required this.start,
    required this.end,
  });

  @override
  List<Object?> get props => [start, end];
}
