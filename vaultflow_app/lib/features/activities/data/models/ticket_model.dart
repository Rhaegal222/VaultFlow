import 'package:vaultflow_app/features/activities/data/models/customer_model.dart';
import 'package:vaultflow_app/features/activities/data/models/job_model.dart';
import 'package:vaultflow_app/features/activities/data/models/municipality_model.dart';
import 'package:vaultflow_app/features/activities/data/models/ticket_area_model.dart';
import 'package:vaultflow_app/features/activities/data/models/ticket_product_model.dart';
import 'package:vaultflow_app/features/activities/data/models/ticket_service_model.dart';
import 'package:vaultflow_app/features/activities/data/models/ticket_status_model.dart';
import 'package:vaultflow_app/features/activities/domain/entities/ticket.dart';
import 'package:vaultflow_app/features/auth/data/models/user_model.dart';

class TicketModel extends Ticket {
  const TicketModel({
    required super.id,
    super.code,
    super.year,
    super.formattedCode,
    super.date,
    super.contactPerson,
    super.internalNotes,
    super.description,
    super.isPriority,
    super.isInternal,
    super.customer,
    super.user,
    super.service,
    super.area,
    super.status,
    super.municipality,
    super.job,
    super.products,
  });

  factory TicketModel.fromJson(Map<String, dynamic> json) {
    return TicketModel(
      id: json['id'],
      code: json['codice'],
      year: json['anno'],
      formattedCode: json['codice_ticket_formattato']?.toString() ?? '',
      date: json['data'] != null ? DateTime.tryParse(json['data']) : null,
      contactPerson: json['referente'],
      internalNotes: json['note_interne'],
      description: json['descrizione'],
      isPriority: json['prioritario'] == 1 || json['prioritario'] == true,
      isInternal: json['interno'] == 1 || json['interno'] == true,
      // Mapping delle relazioni basato su TicketAssistenza.php
      customer: json['cliente'] != null
          ? CustomerModel.fromJson(json['cliente'])
          : null,
      user: json['utente'] != null ? UserModel.fromJson(json['utente']) : null,
      service: json['servizio'] != null
          ? TicketServiceModel.fromJson(json['servizio'])
          : null,
      area:
          json['area'] != null ? TicketAreaModel.fromJson(json['area']) : null,
      status: json['stato'] != null
          ? TicketStatusModel.fromJson(json['stato'])
          : null,
      municipality: json['comune'] != null
          ? MunicipalityModel.fromJson(json['comune'])
          : null,
      job:
          json['commessa'] != null ? JobModel.fromJson(json['commessa']) : null,
      products: json['prodotti'] != null
          ? (json['prodotti'] as List)
              .map((e) => TicketProductModel.fromJson(e))
              .toList()
          : [],
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'codice': code,
      'anno': year,
      'data': date?.toIso8601String(),
      'referente': contactPerson,
      'note_interne': internalNotes,
      'descrizione': description,
      'prioritario': isPriority ? 1 : 0,
      'interno': isInternal ? 1 : 0,
      'cliente': customer != null ? (customer as CustomerModel).toJson() : null,
      'utente': user != null ? (user as UserModel).toJson() : null,
      'servizio':
          service != null ? (service as TicketServiceModel).toJson() : null,
      'area': area != null ? (area as TicketAreaModel).toJson() : null,
      'stato': status != null ? (status as TicketStatusModel).toJson() : null,
      'comune': municipality != null
          ? (municipality as MunicipalityModel).toJson()
          : null,
      'commessa': job != null ? (job as JobModel).toJson() : null,
      'prodotti':
          products?.map((e) => (e as TicketProductModel).toJson()).toList(),
    };
  }
}

