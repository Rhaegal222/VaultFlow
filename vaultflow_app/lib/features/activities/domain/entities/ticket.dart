import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/activities/domain/entities/customer.dart';
import 'package:vaultflow_app/features/activities/domain/entities/job.dart';
import 'package:vaultflow_app/features/activities/domain/entities/municipality.dart';
import 'package:vaultflow_app/features/activities/domain/entities/ticket_area.dart';
import 'package:vaultflow_app/features/activities/domain/entities/ticket_product.dart';
import 'package:vaultflow_app/features/activities/domain/entities/ticket_service.dart';
import 'package:vaultflow_app/features/activities/domain/entities/ticket_status.dart';
import 'package:vaultflow_app/features/auth/domain/entities/user_entity.dart';

class Ticket extends Equatable {
  final int id;
  final int? code;
  final int? year;
  final String? formattedCode;
  final DateTime? date;
  final String? contactPerson;
  final String? internalNotes;
  final String? description;
  final bool isPriority;
  final bool isInternal;

  // Relazioni
  final Customer? customer;
  final UserEntity? user;
  final TicketService? service;
  final TicketArea? area;
  final TicketStatus? status;
  final Municipality? municipality;
  final Job? job;
  final List<TicketProduct>? products;

  const Ticket({
    required this.id,
    required this.code,
    required this.year,
    required this.formattedCode,
    this.date,
    this.contactPerson,
    this.internalNotes,
    this.description,
    this.isPriority = false,
    this.isInternal = false,
    this.customer,
    this.user,
    this.service,
    this.area,
    this.status,
    this.municipality,
    this.job,
    this.products,
  });

  @override
  List<Object?> get props => [
        id,
        code,
        year,
        date,
        contactPerson,
        internalNotes,
        description,
        isPriority,
        isInternal,
        customer,
        user,
        service,
        area,
        status,
        municipality,
        job,
        products,
      ];
}

