import 'package:flutter_test/flutter_test.dart';
import 'package:vaultflow_app/features/timestamp/data/models/timestamp_model.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/justification.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/timestamp.dart';

void main() {
  group('TimestampModel.fromJson', () {
    test('should parse a normal timestamp with different start and end times',
        () {
      // Arrange
      final json = {
        'id': 123,
        'start': '2025-12-02T08:00:00+01:00',
        'end': '2025-12-02T17:00:00+01:00',
        'tipo': {
          'id': 1,
          'descrizione': 'LAVORATIVO',
        },
      };

      // Act
      final result = TimestampModel.fromJson(json);

      // Assert
      expect(result.id, 123);
      expect(result.start.hour, 8);
      expect(result.end, isNotNull);
      expect(result.end!.hour, 17);
      expect(result.type, TimestampType.work);
    });

    test('should treat start == end as an open timestamp (end = null)', () {
      // Arrange
      final json = {
        'id': 38398,
        'start': '2025-12-02T15:41:00+01:00',
        'end': '2025-12-02T15:41:00+01:00',
        'tipo': {
          'id': 1,
          'descrizione': 'LAVORATIVO',
        },
      };

      // Act
      final result = TimestampModel.fromJson(json);

      // Assert
      expect(result.id, 38398);
      expect(result.start.hour, 15);
      expect(result.start.minute, 41);
      expect(result.end, isNull,
          reason:
              'When start == end, the timestamp should be treated as open/active (end = null)');
      expect(result.type, TimestampType.work);
    });

    test('should parse timestamp with null end time', () {
      // Arrange
      final json = {
        'id': 456,
        'start': '2025-12-02T09:00:00+01:00',
        'end': null,
        'tipo': {
          'id': 1,
          'descrizione': 'LAVORATIVO',
        },
      };

      // Act
      final result = TimestampModel.fromJson(json);

      // Assert
      expect(result.id, 456);
      expect(result.end, isNull);
      expect(result.type, TimestampType.work);
    });

    test('should parse justification for late entry', () {
      // Arrange
      final json = {
        'id': 789,
        'start': '2025-12-02T09:30:00+01:00',
        'end': '2025-12-02T18:00:00+01:00',
        'tipo': {
          'id': 1,
          'descrizione': 'LAVORATIVO',
        },
        'giustificazione': 'ritardo',
      };

      // Act
      final result = TimestampModel.fromJson(json);

      // Assert
      expect(result.requiredJustification, JustificationType.lateEntry);
    });

    test('should parse justification for early exit', () {
      // Arrange
      final json = {
        'id': 890,
        'start': '2025-12-02T08:00:00+01:00',
        'end': '2025-12-02T16:30:00+01:00',
        'tipo': {
          'id': 1,
          'descrizione': 'LAVORATIVO',
        },
        'giustificazione': 'anticipo',
      };

      // Act
      final result = TimestampModel.fromJson(json);

      // Assert
      expect(result.requiredJustification, JustificationType.earlyExit);
    });
  });
}

