import 'package:equatable/equatable.dart';

class Report extends Equatable {
  final int id;
  final String? internalNotes;

  const Report({
    required this.id,
    this.internalNotes,
  });

  @override
  List<Object?> get props => [id, internalNotes];
}
