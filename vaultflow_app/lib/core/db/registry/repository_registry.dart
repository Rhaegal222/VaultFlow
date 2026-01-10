// lib/core/db/registry/repository_registry.dart
import 'package:vaultflow_app/core/db/core/repository_registration.dart';
import 'package:vaultflow_app/core/db/schema_repositories.dart'; // ← AGGIUNGI!

class RepositoryRegistry {
  static final RepositoryRegistry _instance = RepositoryRegistry._();
  factory RepositoryRegistry() => _instance;
  RepositoryRegistry._();

  List<RepositoryRegistration> get all => List.from(allRepositories);

  List<Type> get registeredTypes => all.map((r) => r.interfaceType).toList();
}

