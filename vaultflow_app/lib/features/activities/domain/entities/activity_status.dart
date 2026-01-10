import 'package:equatable/equatable.dart';

class ActivityStatus extends Equatable {
  final int id;
  final String description;

  const ActivityStatus({
    required this.id,
    required this.description,
  });

  @override
  List<Object?> get props => [id, description];
}
