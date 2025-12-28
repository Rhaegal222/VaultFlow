import 'package:equatable/equatable.dart';

class MunicipalityModel extends Equatable {
  final int id;
  final int? istat;
  final String? name;
  final String? province;
  final String? region;
  final int? prefix;
  final String? zipCode;
  final String? fiscalCode;
  final int? inhabitants;
  final String? link;

  const MunicipalityModel({
    required this.id,
    this.istat,
    this.name,
    this.province,
    this.region,
    this.prefix,
    this.zipCode,
    this.fiscalCode,
    this.inhabitants,
    this.link,
  });

  factory MunicipalityModel.fromJson(Map<String, dynamic> json) {
    return MunicipalityModel(
      id: json['id'] as int,
      istat: json['istat'] as int?,
      name: json['comune'] as String?,
      province: json['provincia'] as String?,
      region: json['regione'] as String?,
      prefix: json['prefisso'] as int?,
      zipCode: json['cap'] as String?,
      fiscalCode: json['cod_fisco'] as String?,
      inhabitants: json['abitanti'] as int?,
      link: json['link'] as String?,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'istat': istat,
      'comune': name,
      'provincia': province,
      'regione': region,
      'prefisso': prefix,
      'cap': zipCode,
      'cod_fisco': fiscalCode,
      'abitanti': inhabitants,
      'link': link,
    };
  }

  @override
  List<Object?> get props => [
        id,
        istat,
        name,
        province,
        region,
        prefix,
        zipCode,
        fiscalCode,
        inhabitants,
        link,
      ];
}
