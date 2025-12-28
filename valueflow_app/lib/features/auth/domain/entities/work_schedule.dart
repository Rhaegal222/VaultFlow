import 'package:equatable/equatable.dart';

class WorkSchedule extends Equatable {
  final int id;
  final String start;
  final String end;
  final bool preposto;

  const WorkSchedule({
    required this.id,
    required this.start,
    required this.end,
    this.preposto = false,
  });

  @override
  List<Object?> get props => [id, start, end, preposto];
}
