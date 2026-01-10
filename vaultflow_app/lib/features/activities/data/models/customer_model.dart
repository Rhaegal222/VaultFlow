import 'package:vaultflow_app/features/activities/domain/entities/customer.dart';

class CustomerModel extends Customer {
  const CustomerModel({
    required super.id,
    required super.name,
    super.vatNumber,
  });

  factory CustomerModel.fromJson(Map<String, dynamic> json) {
    return CustomerModel(
      id: json['id'],
      name: json['denominazione'] ?? '',
      vatNumber: json['idCodice'], // P.IVA / Codice Fiscale
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'denominazione': name,
      'idCodice': vatNumber,
    };
  }
}

