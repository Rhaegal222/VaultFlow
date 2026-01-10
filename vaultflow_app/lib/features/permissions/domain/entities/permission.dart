// Domain entity for permission (clean, English, pure Dart)
//
// Represents a permission request in the system
// Independent from data layer implementation

import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/features/permissions/domain/enums/permission_status_enum.dart';
import 'package:vaultflow_app/features/permissions/domain/enums/permission_type_enum.dart';

/// Permission entity - pure domain object
class Permission extends Equatable {
  final int id;
  final int activityId;
  final PermissionType type;
  final PermissionStatus status;
  final String? description;
  final int userId;
  final String? userName;
  final DateTime createdAt;
  final bool isDirectCollaborator;

  // Activity metadata
  final DateTime? activityStartDate;
  final DateTime? activityEndDate;
  final String? activityDescription;

  // Attachments
  final List<String> attachmentPaths;

  const Permission({
    required this.id,
    required this.activityId,
    required this.type,
    required this.status,
    this.description,
    required this.userId,
    this.userName,
    required this.createdAt,
    required this.isDirectCollaborator,
    this.activityStartDate,
    this.activityEndDate,
    this.activityDescription,
    this.attachmentPaths = const [],
  });

  // Computed properties for business logic
  bool get isPending => status == PermissionStatus.pending;
  bool get isApproved => status == PermissionStatus.approved;
  bool get isRejected => status == PermissionStatus.rejected;

  /// Check if permission period is currently active or in the future
  bool get isActive {
    if (activityEndDate == null) return false;
    final today = DateTime.now();
    final endDay = DateTime(
      activityEndDate!.year,
      activityEndDate!.month,
      activityEndDate!.day,
    );
    final nowDay = DateTime(today.year, today.month, today.day);
    return endDay.isAfter(nowDay) || endDay.isAtSameMomentAs(nowDay);
  }

  /// Calculate duration between start and end dates
  Duration? get duration {
    if (activityStartDate == null || activityEndDate == null) return null;
    return activityEndDate!.difference(activityStartDate!);
  }

  /// Check if user can upload a certificate for this permission
  bool get canUploadCertificate {
    return type == PermissionType.illness &&
        attachmentPaths.isEmpty &&
        isApproved;
  }

  bool get hasAttachments => attachmentPaths.isNotEmpty;

  @override
  List<Object?> get props => [
        id,
        activityId,
        type,
        status,
        description,
        userId,
        userName,
        createdAt,
        isDirectCollaborator,
        activityStartDate,
        activityEndDate,
        activityDescription,
        attachmentPaths,
      ];
}

