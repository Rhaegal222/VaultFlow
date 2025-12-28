import 'package:equatable/equatable.dart';

class Employee extends Equatable {
  final int id;
  final String firstName;
  final String lastName;
  final String? email;
  final String? avatarUrl;
  final String? workLocation;
  final String? birthDate;
  final String? birthPlace;
  final String? hiringDate;
  final String? education;

  final String? companyName;
  final String? contractExpiry;
  final String? phoneNumber;
  final String? specialization;

  const Employee({
    required this.id,
    required this.firstName,
    required this.lastName,
    this.email,
    this.avatarUrl,
    this.workLocation,
    this.birthDate,
    this.birthPlace,
    this.hiringDate,
    this.education,
    this.companyName,
    this.contractExpiry,
    this.phoneNumber,
    this.specialization,
  });

  String get fullName => '$firstName $lastName';

  String get initials {
    final first = firstName.isNotEmpty ? firstName[0] : '';
    final last = lastName.isNotEmpty ? lastName[0] : '';
    return '$first$last'.toUpperCase();
  }

  @override
  List<Object?> get props => [
        id,
        firstName,
        lastName,
        email,
        avatarUrl,
        workLocation,
        birthDate,
        birthPlace,
        hiringDate,
        education,
        companyName,
        contractExpiry,
        phoneNumber,
        specialization,
      ];
}
