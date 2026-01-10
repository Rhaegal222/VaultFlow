// lib/features/system_health/domain/enums/check_id.dart

/// Unique identifier for each system check
enum CheckId {
  connectivity,
  serverReachability,
  timeSync,
  location, // Location services enabled/disabled
  locationPermission, // Location permission granted/denied
}
