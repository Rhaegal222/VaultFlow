import 'package:equatable/equatable.dart';

class Planning extends Equatable {
  final int id;
  final DateTime start;
  final DateTime end;
  final bool allDay;

  const Planning({
    required this.id,
    required this.start,
    required this.end,
    required this.allDay,
  });

  @override
  List<Object?> get props => [id, start, end, allDay];
}
