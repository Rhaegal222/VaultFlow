import 'package:equatable/equatable.dart';

class Municipality extends Equatable {
  final int id;
  final String? name;
  final String? province;
  final String? region;
  final int? prefix;
  final int? istat;
  final String? postalCode;
  final String? cadastralCode;
  final int? inhabitants;
  final String? link;

  const Municipality({
    required this.id,
    this.name,
    this.province,
    this.region,
    this.prefix,
    this.istat,
    this.postalCode,
    this.cadastralCode,
    this.inhabitants,
    this.link,
  });

  @override
  List<Object?> get props => [
        id,
        name,
        province,
        region,
        prefix,
        istat,
        postalCode,
        cadastralCode,
        inhabitants,
        link,
      ];
}
