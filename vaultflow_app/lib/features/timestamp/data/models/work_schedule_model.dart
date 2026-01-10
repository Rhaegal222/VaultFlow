import 'package:equatable/equatable.dart';

class WorkScheduleModel extends Equatable {
  final String start;
  final String end;
  final int id;

  const WorkScheduleModel({
    required this.start,
    required this.end,
    required this.id,
  });

  factory WorkScheduleModel.fromJson(Map<String, dynamic> json) {
    return WorkScheduleModel(
      start: json['start'] as String,
      end: json['end'] as String,
      id: json['id'] as int,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'start': start,
      'end': end,
      'id': id,
    };
  }

  @override
  List<Object?> get props => [start, end, id];
}
