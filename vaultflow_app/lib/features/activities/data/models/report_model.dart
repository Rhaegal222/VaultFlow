import 'package:vaultflow_app/common/models/lookup.dart';
import 'package:vaultflow_app/features/activities/domain/entities/report.dart';

class ReportModel extends Report {
  final DateTime? date;
  final int? activityId;
  final int? userId;
  final int? serviceConfirmationId;
  final int? outcomeId;
  final bool paid;
  final DateTime? endDate;
  final String? cig;
  final String? email;
  final Lookup? outcome;

  const ReportModel({
    required super.id,
    this.date,
    this.activityId,
    this.userId,
    this.serviceConfirmationId,
    this.outcomeId,
    this.paid = false,
    super.internalNotes,
    this.endDate,
    this.cig,
    this.email,
    this.outcome,
  });

  factory ReportModel.fromJson(Map<String, dynamic> json) {
    return ReportModel(
      id: json['id'] as int,
      date: json['data'] != null ? DateTime.tryParse(json['data']) : null,
      activityId: json['fk_attivita'] as int?,
      userId: json['fk_utente'] as int?,
      serviceConfirmationId: json['fk_conferma_servizio'] as int?,
      outcomeId: json['fk_esito'] as int?,
      paid: (json['pagato'] as int?) == 1,
      internalNotes: json['note_interne'] as String?,
      endDate: json['data_fine'] != null
          ? DateTime.tryParse(json['data_fine'])
          : null,
      cig: json['cig'] as String?,
      email: json['email'] as String?,
      outcome: json['esito'] != null ? Lookup.fromJson(json['esito']) : null,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'data': date?.toIso8601String(),
      'fk_attivita': activityId,
      'fk_utente': userId,
      'fk_conferma_servizio': serviceConfirmationId,
      'fk_esito': outcomeId,
      'pagato': paid ? 1 : 0,
      'note_interne': internalNotes,
      'data_fine': endDate?.toIso8601String(),
      'cig': cig,
      'email': email,
      'esito': outcome?.toJson(),
    };
  }

  @override
  List<Object?> get props => [
        id,
        date,
        activityId,
        userId,
        serviceConfirmationId,
        outcomeId,
        paid,
        internalNotes,
        endDate,
        cig,
        email,
        outcome,
      ];
}

