import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/activities/domain/entities/customer.dart';

class Job extends Equatable {
  final int id;
  final String code;
  final int year;
  final String formattedCode;
  final String description;
  final Customer? customer;

  const Job({
    required this.id,
    required this.code,
    required this.year,
    required this.formattedCode,
    required this.description,
    this.customer,
  });

  @override
  List<Object?> get props =>
      [id, code, year, formattedCode, description, customer];
}

