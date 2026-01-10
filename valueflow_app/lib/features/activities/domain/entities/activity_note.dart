import 'package:equatable/equatable.dart';

class ActivityNote extends Equatable {
  final int? id;
  final String description;
  final String date;

  const ActivityNote({
    this.id,
    required this.description,
    required this.date,
  });

  @override
  List<Object?> get props => [id, description, date];
}
