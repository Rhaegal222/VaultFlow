import 'package:vaultflow_app/features/activities/domain/entities/municipality.dart';

class MunicipalityModel extends Municipality {
  const MunicipalityModel({
    required super.id,
    super.name,
    super.province,
    super.region,
    super.prefix,
    super.istat,
    super.postalCode,
    super.cadastralCode,
    super.inhabitants,
    super.link,
  });

  factory MunicipalityModel.fromEntity(Municipality entity) {
    return MunicipalityModel(
      id: entity.id,
      name: entity.name,
      province: entity.province,
      region: entity.region,
      prefix: entity.prefix,
      istat: entity.istat,
      postalCode: entity.postalCode,
      cadastralCode: entity.cadastralCode,
      inhabitants: entity.inhabitants,
      link: entity.link,
    );
  }

  factory MunicipalityModel.fromJson(Map<String, dynamic> json) {
    return MunicipalityModel(
      id: json['id'] as int,
      name: json['comune'] as String?, // Mappa 'comune' -> 'name'
      province: json['provincia'] as String?,
      region: json['regione'] as String?,
      prefix: json['prefisso'] as int?,
      istat: json['istat'] as int?,
      postalCode: json['cap'] as String?, // Mappa 'cap' -> 'postalCode'
      cadastralCode:
          json['cod_fisco'] as String?, // Mappa 'cod_fisco' -> 'cadastralCode'
      inhabitants: json['abitanti'] as int?,
      link: json['link'] as String?,
    );
  }

  /// Converte il modello in JSON per l'invio delle API
  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'comune': name,
      'provincia': province,
      'regione': region,
      'prefisso': prefix,
      'istat': istat,
      'cap': postalCode,
      'cod_fisco': cadastralCode,
      'abitanti': inhabitants,
      'link': link,
    };
  }
}

