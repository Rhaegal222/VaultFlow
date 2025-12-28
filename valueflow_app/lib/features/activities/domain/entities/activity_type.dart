import 'package:equatable/equatable.dart';

class ActivityType extends Equatable {
  final int id;
  final String description;

  const ActivityType({
    required this.id,
    required this.description,
  });

  @override
  List<Object?> get props => [id, description];
}
