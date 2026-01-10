// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'app_database.dart';

// ignore_for_file: type=lint
class $SyncQueueTable extends SyncQueue
    with TableInfo<$SyncQueueTable, SyncQueueData> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $SyncQueueTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _idMeta = const VerificationMeta('id');
  @override
  late final GeneratedColumn<int> id = GeneratedColumn<int>(
      'id', aliasedName, false,
      hasAutoIncrement: true,
      type: DriftSqlType.int,
      requiredDuringInsert: false,
      defaultConstraints:
          GeneratedColumn.constraintIsAlways('PRIMARY KEY AUTOINCREMENT'));
  static const VerificationMeta _urlMeta = const VerificationMeta('url');
  @override
  late final GeneratedColumn<String> url = GeneratedColumn<String>(
      'url', aliasedName, false,
      type: DriftSqlType.string, requiredDuringInsert: true);
  static const VerificationMeta _methodMeta = const VerificationMeta('method');
  @override
  late final GeneratedColumn<String> method = GeneratedColumn<String>(
      'method', aliasedName, false,
      type: DriftSqlType.string, requiredDuringInsert: true);
  static const VerificationMeta _bodyMeta = const VerificationMeta('body');
  @override
  late final GeneratedColumn<String> body = GeneratedColumn<String>(
      'body', aliasedName, true,
      type: DriftSqlType.string, requiredDuringInsert: false);
  static const VerificationMeta _headersMeta =
      const VerificationMeta('headers');
  @override
  late final GeneratedColumn<String> headers = GeneratedColumn<String>(
      'headers', aliasedName, true,
      type: DriftSqlType.string, requiredDuringInsert: false);
  static const VerificationMeta _statusMeta = const VerificationMeta('status');
  @override
  late final GeneratedColumn<String> status = GeneratedColumn<String>(
      'status', aliasedName, false,
      type: DriftSqlType.string,
      requiredDuringInsert: false,
      defaultValue: const Constant('pending'));
  static const VerificationMeta _retryCountMeta =
      const VerificationMeta('retryCount');
  @override
  late final GeneratedColumn<int> retryCount = GeneratedColumn<int>(
      'retry_count', aliasedName, false,
      type: DriftSqlType.int,
      requiredDuringInsert: false,
      defaultValue: const Constant(0));
  static const VerificationMeta _createdAtMeta =
      const VerificationMeta('createdAt');
  @override
  late final GeneratedColumn<DateTime> createdAt = GeneratedColumn<DateTime>(
      'created_at', aliasedName, false,
      type: DriftSqlType.dateTime,
      requiredDuringInsert: false,
      defaultValue: currentDateAndTime);
  static const VerificationMeta _featureMeta =
      const VerificationMeta('feature');
  @override
  late final GeneratedColumn<String> feature = GeneratedColumn<String>(
      'feature', aliasedName, false,
      type: DriftSqlType.string, requiredDuringInsert: true);
  static const VerificationMeta _errorMeta = const VerificationMeta('error');
  @override
  late final GeneratedColumn<String> error = GeneratedColumn<String>(
      'error', aliasedName, true,
      type: DriftSqlType.string, requiredDuringInsert: false);
  @override
  List<GeneratedColumn> get $columns => [
        id,
        url,
        method,
        body,
        headers,
        status,
        retryCount,
        createdAt,
        feature,
        error
      ];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'sync_queue';
  @override
  VerificationContext validateIntegrity(Insertable<SyncQueueData> instance,
      {bool isInserting = false}) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('id')) {
      context.handle(_idMeta, id.isAcceptableOrUnknown(data['id']!, _idMeta));
    }
    if (data.containsKey('url')) {
      context.handle(
          _urlMeta, url.isAcceptableOrUnknown(data['url']!, _urlMeta));
    } else if (isInserting) {
      context.missing(_urlMeta);
    }
    if (data.containsKey('method')) {
      context.handle(_methodMeta,
          method.isAcceptableOrUnknown(data['method']!, _methodMeta));
    } else if (isInserting) {
      context.missing(_methodMeta);
    }
    if (data.containsKey('body')) {
      context.handle(
          _bodyMeta, body.isAcceptableOrUnknown(data['body']!, _bodyMeta));
    }
    if (data.containsKey('headers')) {
      context.handle(_headersMeta,
          headers.isAcceptableOrUnknown(data['headers']!, _headersMeta));
    }
    if (data.containsKey('status')) {
      context.handle(_statusMeta,
          status.isAcceptableOrUnknown(data['status']!, _statusMeta));
    }
    if (data.containsKey('retry_count')) {
      context.handle(
          _retryCountMeta,
          retryCount.isAcceptableOrUnknown(
              data['retry_count']!, _retryCountMeta));
    }
    if (data.containsKey('created_at')) {
      context.handle(_createdAtMeta,
          createdAt.isAcceptableOrUnknown(data['created_at']!, _createdAtMeta));
    }
    if (data.containsKey('feature')) {
      context.handle(_featureMeta,
          feature.isAcceptableOrUnknown(data['feature']!, _featureMeta));
    } else if (isInserting) {
      context.missing(_featureMeta);
    }
    if (data.containsKey('error')) {
      context.handle(
          _errorMeta, error.isAcceptableOrUnknown(data['error']!, _errorMeta));
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {id};
  @override
  SyncQueueData map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return SyncQueueData(
      id: attachedDatabase.typeMapping
          .read(DriftSqlType.int, data['${effectivePrefix}id'])!,
      url: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}url'])!,
      method: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}method'])!,
      body: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}body']),
      headers: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}headers']),
      status: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}status'])!,
      retryCount: attachedDatabase.typeMapping
          .read(DriftSqlType.int, data['${effectivePrefix}retry_count'])!,
      createdAt: attachedDatabase.typeMapping
          .read(DriftSqlType.dateTime, data['${effectivePrefix}created_at'])!,
      feature: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}feature'])!,
      error: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}error']),
    );
  }

  @override
  $SyncQueueTable createAlias(String alias) {
    return $SyncQueueTable(attachedDatabase, alias);
  }
}

class SyncQueueData extends DataClass implements Insertable<SyncQueueData> {
  final int id;
  final String url;
  final String method;
  final String? body;
  final String? headers;
  final String status;
  final int retryCount;
  final DateTime createdAt;
  final String feature;
  final String? error;
  const SyncQueueData(
      {required this.id,
      required this.url,
      required this.method,
      this.body,
      this.headers,
      required this.status,
      required this.retryCount,
      required this.createdAt,
      required this.feature,
      this.error});
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['id'] = Variable<int>(id);
    map['url'] = Variable<String>(url);
    map['method'] = Variable<String>(method);
    if (!nullToAbsent || body != null) {
      map['body'] = Variable<String>(body);
    }
    if (!nullToAbsent || headers != null) {
      map['headers'] = Variable<String>(headers);
    }
    map['status'] = Variable<String>(status);
    map['retry_count'] = Variable<int>(retryCount);
    map['created_at'] = Variable<DateTime>(createdAt);
    map['feature'] = Variable<String>(feature);
    if (!nullToAbsent || error != null) {
      map['error'] = Variable<String>(error);
    }
    return map;
  }

  SyncQueueCompanion toCompanion(bool nullToAbsent) {
    return SyncQueueCompanion(
      id: Value(id),
      url: Value(url),
      method: Value(method),
      body: body == null && nullToAbsent ? const Value.absent() : Value(body),
      headers: headers == null && nullToAbsent
          ? const Value.absent()
          : Value(headers),
      status: Value(status),
      retryCount: Value(retryCount),
      createdAt: Value(createdAt),
      feature: Value(feature),
      error:
          error == null && nullToAbsent ? const Value.absent() : Value(error),
    );
  }

  factory SyncQueueData.fromJson(Map<String, dynamic> json,
      {ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return SyncQueueData(
      id: serializer.fromJson<int>(json['id']),
      url: serializer.fromJson<String>(json['url']),
      method: serializer.fromJson<String>(json['method']),
      body: serializer.fromJson<String?>(json['body']),
      headers: serializer.fromJson<String?>(json['headers']),
      status: serializer.fromJson<String>(json['status']),
      retryCount: serializer.fromJson<int>(json['retryCount']),
      createdAt: serializer.fromJson<DateTime>(json['createdAt']),
      feature: serializer.fromJson<String>(json['feature']),
      error: serializer.fromJson<String?>(json['error']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'id': serializer.toJson<int>(id),
      'url': serializer.toJson<String>(url),
      'method': serializer.toJson<String>(method),
      'body': serializer.toJson<String?>(body),
      'headers': serializer.toJson<String?>(headers),
      'status': serializer.toJson<String>(status),
      'retryCount': serializer.toJson<int>(retryCount),
      'createdAt': serializer.toJson<DateTime>(createdAt),
      'feature': serializer.toJson<String>(feature),
      'error': serializer.toJson<String?>(error),
    };
  }

  SyncQueueData copyWith(
          {int? id,
          String? url,
          String? method,
          Value<String?> body = const Value.absent(),
          Value<String?> headers = const Value.absent(),
          String? status,
          int? retryCount,
          DateTime? createdAt,
          String? feature,
          Value<String?> error = const Value.absent()}) =>
      SyncQueueData(
        id: id ?? this.id,
        url: url ?? this.url,
        method: method ?? this.method,
        body: body.present ? body.value : this.body,
        headers: headers.present ? headers.value : this.headers,
        status: status ?? this.status,
        retryCount: retryCount ?? this.retryCount,
        createdAt: createdAt ?? this.createdAt,
        feature: feature ?? this.feature,
        error: error.present ? error.value : this.error,
      );
  SyncQueueData copyWithCompanion(SyncQueueCompanion data) {
    return SyncQueueData(
      id: data.id.present ? data.id.value : this.id,
      url: data.url.present ? data.url.value : this.url,
      method: data.method.present ? data.method.value : this.method,
      body: data.body.present ? data.body.value : this.body,
      headers: data.headers.present ? data.headers.value : this.headers,
      status: data.status.present ? data.status.value : this.status,
      retryCount:
          data.retryCount.present ? data.retryCount.value : this.retryCount,
      createdAt: data.createdAt.present ? data.createdAt.value : this.createdAt,
      feature: data.feature.present ? data.feature.value : this.feature,
      error: data.error.present ? data.error.value : this.error,
    );
  }

  @override
  String toString() {
    return (StringBuffer('SyncQueueData(')
          ..write('id: $id, ')
          ..write('url: $url, ')
          ..write('method: $method, ')
          ..write('body: $body, ')
          ..write('headers: $headers, ')
          ..write('status: $status, ')
          ..write('retryCount: $retryCount, ')
          ..write('createdAt: $createdAt, ')
          ..write('feature: $feature, ')
          ..write('error: $error')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(id, url, method, body, headers, status,
      retryCount, createdAt, feature, error);
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is SyncQueueData &&
          other.id == this.id &&
          other.url == this.url &&
          other.method == this.method &&
          other.body == this.body &&
          other.headers == this.headers &&
          other.status == this.status &&
          other.retryCount == this.retryCount &&
          other.createdAt == this.createdAt &&
          other.feature == this.feature &&
          other.error == this.error);
}

class SyncQueueCompanion extends UpdateCompanion<SyncQueueData> {
  final Value<int> id;
  final Value<String> url;
  final Value<String> method;
  final Value<String?> body;
  final Value<String?> headers;
  final Value<String> status;
  final Value<int> retryCount;
  final Value<DateTime> createdAt;
  final Value<String> feature;
  final Value<String?> error;
  const SyncQueueCompanion({
    this.id = const Value.absent(),
    this.url = const Value.absent(),
    this.method = const Value.absent(),
    this.body = const Value.absent(),
    this.headers = const Value.absent(),
    this.status = const Value.absent(),
    this.retryCount = const Value.absent(),
    this.createdAt = const Value.absent(),
    this.feature = const Value.absent(),
    this.error = const Value.absent(),
  });
  SyncQueueCompanion.insert({
    this.id = const Value.absent(),
    required String url,
    required String method,
    this.body = const Value.absent(),
    this.headers = const Value.absent(),
    this.status = const Value.absent(),
    this.retryCount = const Value.absent(),
    this.createdAt = const Value.absent(),
    required String feature,
    this.error = const Value.absent(),
  })  : url = Value(url),
        method = Value(method),
        feature = Value(feature);
  static Insertable<SyncQueueData> custom({
    Expression<int>? id,
    Expression<String>? url,
    Expression<String>? method,
    Expression<String>? body,
    Expression<String>? headers,
    Expression<String>? status,
    Expression<int>? retryCount,
    Expression<DateTime>? createdAt,
    Expression<String>? feature,
    Expression<String>? error,
  }) {
    return RawValuesInsertable({
      if (id != null) 'id': id,
      if (url != null) 'url': url,
      if (method != null) 'method': method,
      if (body != null) 'body': body,
      if (headers != null) 'headers': headers,
      if (status != null) 'status': status,
      if (retryCount != null) 'retry_count': retryCount,
      if (createdAt != null) 'created_at': createdAt,
      if (feature != null) 'feature': feature,
      if (error != null) 'error': error,
    });
  }

  SyncQueueCompanion copyWith(
      {Value<int>? id,
      Value<String>? url,
      Value<String>? method,
      Value<String?>? body,
      Value<String?>? headers,
      Value<String>? status,
      Value<int>? retryCount,
      Value<DateTime>? createdAt,
      Value<String>? feature,
      Value<String?>? error}) {
    return SyncQueueCompanion(
      id: id ?? this.id,
      url: url ?? this.url,
      method: method ?? this.method,
      body: body ?? this.body,
      headers: headers ?? this.headers,
      status: status ?? this.status,
      retryCount: retryCount ?? this.retryCount,
      createdAt: createdAt ?? this.createdAt,
      feature: feature ?? this.feature,
      error: error ?? this.error,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (id.present) {
      map['id'] = Variable<int>(id.value);
    }
    if (url.present) {
      map['url'] = Variable<String>(url.value);
    }
    if (method.present) {
      map['method'] = Variable<String>(method.value);
    }
    if (body.present) {
      map['body'] = Variable<String>(body.value);
    }
    if (headers.present) {
      map['headers'] = Variable<String>(headers.value);
    }
    if (status.present) {
      map['status'] = Variable<String>(status.value);
    }
    if (retryCount.present) {
      map['retry_count'] = Variable<int>(retryCount.value);
    }
    if (createdAt.present) {
      map['created_at'] = Variable<DateTime>(createdAt.value);
    }
    if (feature.present) {
      map['feature'] = Variable<String>(feature.value);
    }
    if (error.present) {
      map['error'] = Variable<String>(error.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('SyncQueueCompanion(')
          ..write('id: $id, ')
          ..write('url: $url, ')
          ..write('method: $method, ')
          ..write('body: $body, ')
          ..write('headers: $headers, ')
          ..write('status: $status, ')
          ..write('retryCount: $retryCount, ')
          ..write('createdAt: $createdAt, ')
          ..write('feature: $feature, ')
          ..write('error: $error')
          ..write(')'))
        .toString();
  }
}

class $TimestampTypeTable extends TimestampType
    with TableInfo<$TimestampTypeTable, TimestampTypeData> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $TimestampTypeTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _idMeta = const VerificationMeta('id');
  @override
  late final GeneratedColumn<int> id = GeneratedColumn<int>(
      'id', aliasedName, false,
      type: DriftSqlType.int, requiredDuringInsert: false);
  static const VerificationMeta _descrizioneMeta =
      const VerificationMeta('descrizione');
  @override
  late final GeneratedColumn<String> descrizione = GeneratedColumn<String>(
      'descrizione', aliasedName, false,
      type: DriftSqlType.string,
      requiredDuringInsert: true,
      defaultConstraints: GeneratedColumn.constraintIsAlways('UNIQUE'));
  @override
  List<GeneratedColumn> get $columns => [id, descrizione];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'timestamp_type';
  @override
  VerificationContext validateIntegrity(Insertable<TimestampTypeData> instance,
      {bool isInserting = false}) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('id')) {
      context.handle(_idMeta, id.isAcceptableOrUnknown(data['id']!, _idMeta));
    }
    if (data.containsKey('descrizione')) {
      context.handle(
          _descrizioneMeta,
          descrizione.isAcceptableOrUnknown(
              data['descrizione']!, _descrizioneMeta));
    } else if (isInserting) {
      context.missing(_descrizioneMeta);
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {id};
  @override
  TimestampTypeData map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return TimestampTypeData(
      id: attachedDatabase.typeMapping
          .read(DriftSqlType.int, data['${effectivePrefix}id'])!,
      descrizione: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}descrizione'])!,
    );
  }

  @override
  $TimestampTypeTable createAlias(String alias) {
    return $TimestampTypeTable(attachedDatabase, alias);
  }
}

class TimestampTypeData extends DataClass
    implements Insertable<TimestampTypeData> {
  final int id;
  final String descrizione;
  const TimestampTypeData({required this.id, required this.descrizione});
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['id'] = Variable<int>(id);
    map['descrizione'] = Variable<String>(descrizione);
    return map;
  }

  TimestampTypeCompanion toCompanion(bool nullToAbsent) {
    return TimestampTypeCompanion(
      id: Value(id),
      descrizione: Value(descrizione),
    );
  }

  factory TimestampTypeData.fromJson(Map<String, dynamic> json,
      {ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return TimestampTypeData(
      id: serializer.fromJson<int>(json['id']),
      descrizione: serializer.fromJson<String>(json['descrizione']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'id': serializer.toJson<int>(id),
      'descrizione': serializer.toJson<String>(descrizione),
    };
  }

  TimestampTypeData copyWith({int? id, String? descrizione}) =>
      TimestampTypeData(
        id: id ?? this.id,
        descrizione: descrizione ?? this.descrizione,
      );
  TimestampTypeData copyWithCompanion(TimestampTypeCompanion data) {
    return TimestampTypeData(
      id: data.id.present ? data.id.value : this.id,
      descrizione:
          data.descrizione.present ? data.descrizione.value : this.descrizione,
    );
  }

  @override
  String toString() {
    return (StringBuffer('TimestampTypeData(')
          ..write('id: $id, ')
          ..write('descrizione: $descrizione')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(id, descrizione);
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is TimestampTypeData &&
          other.id == this.id &&
          other.descrizione == this.descrizione);
}

class TimestampTypeCompanion extends UpdateCompanion<TimestampTypeData> {
  final Value<int> id;
  final Value<String> descrizione;
  const TimestampTypeCompanion({
    this.id = const Value.absent(),
    this.descrizione = const Value.absent(),
  });
  TimestampTypeCompanion.insert({
    this.id = const Value.absent(),
    required String descrizione,
  }) : descrizione = Value(descrizione);
  static Insertable<TimestampTypeData> custom({
    Expression<int>? id,
    Expression<String>? descrizione,
  }) {
    return RawValuesInsertable({
      if (id != null) 'id': id,
      if (descrizione != null) 'descrizione': descrizione,
    });
  }

  TimestampTypeCompanion copyWith(
      {Value<int>? id, Value<String>? descrizione}) {
    return TimestampTypeCompanion(
      id: id ?? this.id,
      descrizione: descrizione ?? this.descrizione,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (id.present) {
      map['id'] = Variable<int>(id.value);
    }
    if (descrizione.present) {
      map['descrizione'] = Variable<String>(descrizione.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('TimestampTypeCompanion(')
          ..write('id: $id, ')
          ..write('descrizione: $descrizione')
          ..write(')'))
        .toString();
  }
}

class $TimestampStatusTable extends TimestampStatus
    with TableInfo<$TimestampStatusTable, TimestampStatusData> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $TimestampStatusTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _idMeta = const VerificationMeta('id');
  @override
  late final GeneratedColumn<int> id = GeneratedColumn<int>(
      'id', aliasedName, false,
      type: DriftSqlType.int, requiredDuringInsert: false);
  static const VerificationMeta _descrizioneMeta =
      const VerificationMeta('descrizione');
  @override
  late final GeneratedColumn<String> descrizione = GeneratedColumn<String>(
      'descrizione', aliasedName, false,
      type: DriftSqlType.string,
      requiredDuringInsert: true,
      defaultConstraints: GeneratedColumn.constraintIsAlways('UNIQUE'));
  @override
  List<GeneratedColumn> get $columns => [id, descrizione];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'timestamp_status';
  @override
  VerificationContext validateIntegrity(
      Insertable<TimestampStatusData> instance,
      {bool isInserting = false}) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('id')) {
      context.handle(_idMeta, id.isAcceptableOrUnknown(data['id']!, _idMeta));
    }
    if (data.containsKey('descrizione')) {
      context.handle(
          _descrizioneMeta,
          descrizione.isAcceptableOrUnknown(
              data['descrizione']!, _descrizioneMeta));
    } else if (isInserting) {
      context.missing(_descrizioneMeta);
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {id};
  @override
  TimestampStatusData map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return TimestampStatusData(
      id: attachedDatabase.typeMapping
          .read(DriftSqlType.int, data['${effectivePrefix}id'])!,
      descrizione: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}descrizione'])!,
    );
  }

  @override
  $TimestampStatusTable createAlias(String alias) {
    return $TimestampStatusTable(attachedDatabase, alias);
  }
}

class TimestampStatusData extends DataClass
    implements Insertable<TimestampStatusData> {
  final int id;
  final String descrizione;
  const TimestampStatusData({required this.id, required this.descrizione});
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['id'] = Variable<int>(id);
    map['descrizione'] = Variable<String>(descrizione);
    return map;
  }

  TimestampStatusCompanion toCompanion(bool nullToAbsent) {
    return TimestampStatusCompanion(
      id: Value(id),
      descrizione: Value(descrizione),
    );
  }

  factory TimestampStatusData.fromJson(Map<String, dynamic> json,
      {ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return TimestampStatusData(
      id: serializer.fromJson<int>(json['id']),
      descrizione: serializer.fromJson<String>(json['descrizione']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'id': serializer.toJson<int>(id),
      'descrizione': serializer.toJson<String>(descrizione),
    };
  }

  TimestampStatusData copyWith({int? id, String? descrizione}) =>
      TimestampStatusData(
        id: id ?? this.id,
        descrizione: descrizione ?? this.descrizione,
      );
  TimestampStatusData copyWithCompanion(TimestampStatusCompanion data) {
    return TimestampStatusData(
      id: data.id.present ? data.id.value : this.id,
      descrizione:
          data.descrizione.present ? data.descrizione.value : this.descrizione,
    );
  }

  @override
  String toString() {
    return (StringBuffer('TimestampStatusData(')
          ..write('id: $id, ')
          ..write('descrizione: $descrizione')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(id, descrizione);
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is TimestampStatusData &&
          other.id == this.id &&
          other.descrizione == this.descrizione);
}

class TimestampStatusCompanion extends UpdateCompanion<TimestampStatusData> {
  final Value<int> id;
  final Value<String> descrizione;
  const TimestampStatusCompanion({
    this.id = const Value.absent(),
    this.descrizione = const Value.absent(),
  });
  TimestampStatusCompanion.insert({
    this.id = const Value.absent(),
    required String descrizione,
  }) : descrizione = Value(descrizione);
  static Insertable<TimestampStatusData> custom({
    Expression<int>? id,
    Expression<String>? descrizione,
  }) {
    return RawValuesInsertable({
      if (id != null) 'id': id,
      if (descrizione != null) 'descrizione': descrizione,
    });
  }

  TimestampStatusCompanion copyWith(
      {Value<int>? id, Value<String>? descrizione}) {
    return TimestampStatusCompanion(
      id: id ?? this.id,
      descrizione: descrizione ?? this.descrizione,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (id.present) {
      map['id'] = Variable<int>(id.value);
    }
    if (descrizione.present) {
      map['descrizione'] = Variable<String>(descrizione.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('TimestampStatusCompanion(')
          ..write('id: $id, ')
          ..write('descrizione: $descrizione')
          ..write(')'))
        .toString();
  }
}

class $TimestampSyncTable extends TimestampSync
    with TableInfo<$TimestampSyncTable, TimestampData> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $TimestampSyncTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _idMeta = const VerificationMeta('id');
  @override
  late final GeneratedColumn<int> id = GeneratedColumn<int>(
      'id', aliasedName, false,
      hasAutoIncrement: true,
      type: DriftSqlType.int,
      requiredDuringInsert: false,
      defaultConstraints:
          GeneratedColumn.constraintIsAlways('PRIMARY KEY AUTOINCREMENT'));
  static const VerificationMeta _serverIdMeta =
      const VerificationMeta('serverId');
  @override
  late final GeneratedColumn<int> serverId = GeneratedColumn<int>(
      'server_id', aliasedName, true,
      type: DriftSqlType.int,
      requiredDuringInsert: false,
      defaultConstraints: GeneratedColumn.constraintIsAlways('UNIQUE'));
  static const VerificationMeta _fkUtenteMeta =
      const VerificationMeta('fkUtente');
  @override
  late final GeneratedColumn<int> fkUtente = GeneratedColumn<int>(
      'fk_utente', aliasedName, false,
      type: DriftSqlType.int, requiredDuringInsert: true);
  static const VerificationMeta _startMeta = const VerificationMeta('start');
  @override
  late final GeneratedColumn<DateTime> start = GeneratedColumn<DateTime>(
      'start', aliasedName, false,
      type: DriftSqlType.dateTime, requiredDuringInsert: true);
  static const VerificationMeta _endMeta = const VerificationMeta('end');
  @override
  late final GeneratedColumn<DateTime> end = GeneratedColumn<DateTime>(
      'end', aliasedName, true,
      type: DriftSqlType.dateTime, requiredDuringInsert: false);
  static const VerificationMeta _tipoIdMeta = const VerificationMeta('tipoId');
  @override
  late final GeneratedColumn<int> tipoId = GeneratedColumn<int>(
      'tipo_id', aliasedName, false,
      type: DriftSqlType.int,
      requiredDuringInsert: false,
      defaultValue: const Constant(1));
  static const VerificationMeta _statoIdMeta =
      const VerificationMeta('statoId');
  @override
  late final GeneratedColumn<int> statoId = GeneratedColumn<int>(
      'stato_id', aliasedName, false,
      type: DriftSqlType.int,
      requiredDuringInsert: false,
      defaultValue: const Constant(1));
  static const VerificationMeta _minutiConfermatiMeta =
      const VerificationMeta('minutiConfermati');
  @override
  late final GeneratedColumn<int> minutiConfermati = GeneratedColumn<int>(
      'minuti_confermati', aliasedName, false,
      type: DriftSqlType.int,
      requiredDuringInsert: false,
      defaultValue: const Constant(0));
  static const VerificationMeta _indirizzoStartMeta =
      const VerificationMeta('indirizzoStart');
  @override
  late final GeneratedColumn<String> indirizzoStart = GeneratedColumn<String>(
      'indirizzo_start', aliasedName, true,
      type: DriftSqlType.string, requiredDuringInsert: false);
  static const VerificationMeta _indirizzoStopMeta =
      const VerificationMeta('indirizzoStop');
  @override
  late final GeneratedColumn<String> indirizzoStop = GeneratedColumn<String>(
      'indirizzo_stop', aliasedName, true,
      type: DriftSqlType.string, requiredDuringInsert: false);
  static const VerificationMeta _stopAutomaticoMeta =
      const VerificationMeta('stopAutomatico');
  @override
  late final GeneratedColumn<bool> stopAutomatico = GeneratedColumn<bool>(
      'stop_automatico', aliasedName, false,
      type: DriftSqlType.bool,
      requiredDuringInsert: false,
      defaultConstraints: GeneratedColumn.constraintIsAlways(
          'CHECK ("stop_automatico" IN (0, 1))'),
      defaultValue: const Constant(false));
  static const VerificationMeta _justificationStartMeta =
      const VerificationMeta('justificationStart');
  @override
  late final GeneratedColumn<bool> justificationStart = GeneratedColumn<bool>(
      'justification_start', aliasedName, false,
      type: DriftSqlType.bool,
      requiredDuringInsert: false,
      defaultConstraints: GeneratedColumn.constraintIsAlways(
          'CHECK ("justification_start" IN (0, 1))'),
      defaultValue: const Constant(false));
  static const VerificationMeta _justificationEndMeta =
      const VerificationMeta('justificationEnd');
  @override
  late final GeneratedColumn<bool> justificationEnd = GeneratedColumn<bool>(
      'justification_end', aliasedName, false,
      type: DriftSqlType.bool,
      requiredDuringInsert: false,
      defaultConstraints: GeneratedColumn.constraintIsAlways(
          'CHECK ("justification_end" IN (0, 1))'),
      defaultValue: const Constant(false));
  static const VerificationMeta _syncStatusMeta =
      const VerificationMeta('syncStatus');
  @override
  late final GeneratedColumn<String> syncStatus = GeneratedColumn<String>(
      'sync_status', aliasedName, false,
      type: DriftSqlType.string,
      requiredDuringInsert: false,
      defaultValue: const Constant('pending'));
  static const VerificationMeta _createdAtMeta =
      const VerificationMeta('createdAt');
  @override
  late final GeneratedColumn<DateTime> createdAt = GeneratedColumn<DateTime>(
      'created_at', aliasedName, false,
      type: DriftSqlType.dateTime,
      requiredDuringInsert: false,
      defaultValue: currentDateAndTime);
  static const VerificationMeta _syncedAtMeta =
      const VerificationMeta('syncedAt');
  @override
  late final GeneratedColumn<DateTime> syncedAt = GeneratedColumn<DateTime>(
      'synced_at', aliasedName, true,
      type: DriftSqlType.dateTime, requiredDuringInsert: false);
  @override
  List<GeneratedColumn> get $columns => [
        id,
        serverId,
        fkUtente,
        start,
        end,
        tipoId,
        statoId,
        minutiConfermati,
        indirizzoStart,
        indirizzoStop,
        stopAutomatico,
        justificationStart,
        justificationEnd,
        syncStatus,
        createdAt,
        syncedAt
      ];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'timestamp_sync';
  @override
  VerificationContext validateIntegrity(Insertable<TimestampData> instance,
      {bool isInserting = false}) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('id')) {
      context.handle(_idMeta, id.isAcceptableOrUnknown(data['id']!, _idMeta));
    }
    if (data.containsKey('server_id')) {
      context.handle(_serverIdMeta,
          serverId.isAcceptableOrUnknown(data['server_id']!, _serverIdMeta));
    }
    if (data.containsKey('fk_utente')) {
      context.handle(_fkUtenteMeta,
          fkUtente.isAcceptableOrUnknown(data['fk_utente']!, _fkUtenteMeta));
    } else if (isInserting) {
      context.missing(_fkUtenteMeta);
    }
    if (data.containsKey('start')) {
      context.handle(
          _startMeta, start.isAcceptableOrUnknown(data['start']!, _startMeta));
    } else if (isInserting) {
      context.missing(_startMeta);
    }
    if (data.containsKey('end')) {
      context.handle(
          _endMeta, end.isAcceptableOrUnknown(data['end']!, _endMeta));
    }
    if (data.containsKey('tipo_id')) {
      context.handle(_tipoIdMeta,
          tipoId.isAcceptableOrUnknown(data['tipo_id']!, _tipoIdMeta));
    }
    if (data.containsKey('stato_id')) {
      context.handle(_statoIdMeta,
          statoId.isAcceptableOrUnknown(data['stato_id']!, _statoIdMeta));
    }
    if (data.containsKey('minuti_confermati')) {
      context.handle(
          _minutiConfermatiMeta,
          minutiConfermati.isAcceptableOrUnknown(
              data['minuti_confermati']!, _minutiConfermatiMeta));
    }
    if (data.containsKey('indirizzo_start')) {
      context.handle(
          _indirizzoStartMeta,
          indirizzoStart.isAcceptableOrUnknown(
              data['indirizzo_start']!, _indirizzoStartMeta));
    }
    if (data.containsKey('indirizzo_stop')) {
      context.handle(
          _indirizzoStopMeta,
          indirizzoStop.isAcceptableOrUnknown(
              data['indirizzo_stop']!, _indirizzoStopMeta));
    }
    if (data.containsKey('stop_automatico')) {
      context.handle(
          _stopAutomaticoMeta,
          stopAutomatico.isAcceptableOrUnknown(
              data['stop_automatico']!, _stopAutomaticoMeta));
    }
    if (data.containsKey('justification_start')) {
      context.handle(
          _justificationStartMeta,
          justificationStart.isAcceptableOrUnknown(
              data['justification_start']!, _justificationStartMeta));
    }
    if (data.containsKey('justification_end')) {
      context.handle(
          _justificationEndMeta,
          justificationEnd.isAcceptableOrUnknown(
              data['justification_end']!, _justificationEndMeta));
    }
    if (data.containsKey('sync_status')) {
      context.handle(
          _syncStatusMeta,
          syncStatus.isAcceptableOrUnknown(
              data['sync_status']!, _syncStatusMeta));
    }
    if (data.containsKey('created_at')) {
      context.handle(_createdAtMeta,
          createdAt.isAcceptableOrUnknown(data['created_at']!, _createdAtMeta));
    }
    if (data.containsKey('synced_at')) {
      context.handle(_syncedAtMeta,
          syncedAt.isAcceptableOrUnknown(data['synced_at']!, _syncedAtMeta));
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {id};
  @override
  TimestampData map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return TimestampData(
      id: attachedDatabase.typeMapping
          .read(DriftSqlType.int, data['${effectivePrefix}id'])!,
      serverId: attachedDatabase.typeMapping
          .read(DriftSqlType.int, data['${effectivePrefix}server_id']),
      fkUtente: attachedDatabase.typeMapping
          .read(DriftSqlType.int, data['${effectivePrefix}fk_utente'])!,
      start: attachedDatabase.typeMapping
          .read(DriftSqlType.dateTime, data['${effectivePrefix}start'])!,
      end: attachedDatabase.typeMapping
          .read(DriftSqlType.dateTime, data['${effectivePrefix}end']),
      tipoId: attachedDatabase.typeMapping
          .read(DriftSqlType.int, data['${effectivePrefix}tipo_id'])!,
      statoId: attachedDatabase.typeMapping
          .read(DriftSqlType.int, data['${effectivePrefix}stato_id'])!,
      minutiConfermati: attachedDatabase.typeMapping
          .read(DriftSqlType.int, data['${effectivePrefix}minuti_confermati'])!,
      indirizzoStart: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}indirizzo_start']),
      indirizzoStop: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}indirizzo_stop']),
      stopAutomatico: attachedDatabase.typeMapping
          .read(DriftSqlType.bool, data['${effectivePrefix}stop_automatico'])!,
      justificationStart: attachedDatabase.typeMapping.read(
          DriftSqlType.bool, data['${effectivePrefix}justification_start'])!,
      justificationEnd: attachedDatabase.typeMapping.read(
          DriftSqlType.bool, data['${effectivePrefix}justification_end'])!,
      syncStatus: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}sync_status'])!,
      createdAt: attachedDatabase.typeMapping
          .read(DriftSqlType.dateTime, data['${effectivePrefix}created_at'])!,
      syncedAt: attachedDatabase.typeMapping
          .read(DriftSqlType.dateTime, data['${effectivePrefix}synced_at']),
    );
  }

  @override
  $TimestampSyncTable createAlias(String alias) {
    return $TimestampSyncTable(attachedDatabase, alias);
  }
}

class TimestampData extends DataClass implements Insertable<TimestampData> {
  final int id;
  final int? serverId;
  final int fkUtente;
  final DateTime start;
  final DateTime? end;
  final int tipoId;
  final int statoId;
  final int minutiConfermati;
  final String? indirizzoStart;
  final String? indirizzoStop;
  final bool stopAutomatico;
  final bool justificationStart;
  final bool justificationEnd;
  final String syncStatus;
  final DateTime createdAt;
  final DateTime? syncedAt;
  const TimestampData(
      {required this.id,
      this.serverId,
      required this.fkUtente,
      required this.start,
      this.end,
      required this.tipoId,
      required this.statoId,
      required this.minutiConfermati,
      this.indirizzoStart,
      this.indirizzoStop,
      required this.stopAutomatico,
      required this.justificationStart,
      required this.justificationEnd,
      required this.syncStatus,
      required this.createdAt,
      this.syncedAt});
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['id'] = Variable<int>(id);
    if (!nullToAbsent || serverId != null) {
      map['server_id'] = Variable<int>(serverId);
    }
    map['fk_utente'] = Variable<int>(fkUtente);
    map['start'] = Variable<DateTime>(start);
    if (!nullToAbsent || end != null) {
      map['end'] = Variable<DateTime>(end);
    }
    map['tipo_id'] = Variable<int>(tipoId);
    map['stato_id'] = Variable<int>(statoId);
    map['minuti_confermati'] = Variable<int>(minutiConfermati);
    if (!nullToAbsent || indirizzoStart != null) {
      map['indirizzo_start'] = Variable<String>(indirizzoStart);
    }
    if (!nullToAbsent || indirizzoStop != null) {
      map['indirizzo_stop'] = Variable<String>(indirizzoStop);
    }
    map['stop_automatico'] = Variable<bool>(stopAutomatico);
    map['justification_start'] = Variable<bool>(justificationStart);
    map['justification_end'] = Variable<bool>(justificationEnd);
    map['sync_status'] = Variable<String>(syncStatus);
    map['created_at'] = Variable<DateTime>(createdAt);
    if (!nullToAbsent || syncedAt != null) {
      map['synced_at'] = Variable<DateTime>(syncedAt);
    }
    return map;
  }

  TimestampSyncCompanion toCompanion(bool nullToAbsent) {
    return TimestampSyncCompanion(
      id: Value(id),
      serverId: serverId == null && nullToAbsent
          ? const Value.absent()
          : Value(serverId),
      fkUtente: Value(fkUtente),
      start: Value(start),
      end: end == null && nullToAbsent ? const Value.absent() : Value(end),
      tipoId: Value(tipoId),
      statoId: Value(statoId),
      minutiConfermati: Value(minutiConfermati),
      indirizzoStart: indirizzoStart == null && nullToAbsent
          ? const Value.absent()
          : Value(indirizzoStart),
      indirizzoStop: indirizzoStop == null && nullToAbsent
          ? const Value.absent()
          : Value(indirizzoStop),
      stopAutomatico: Value(stopAutomatico),
      justificationStart: Value(justificationStart),
      justificationEnd: Value(justificationEnd),
      syncStatus: Value(syncStatus),
      createdAt: Value(createdAt),
      syncedAt: syncedAt == null && nullToAbsent
          ? const Value.absent()
          : Value(syncedAt),
    );
  }

  factory TimestampData.fromJson(Map<String, dynamic> json,
      {ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return TimestampData(
      id: serializer.fromJson<int>(json['id']),
      serverId: serializer.fromJson<int?>(json['serverId']),
      fkUtente: serializer.fromJson<int>(json['fkUtente']),
      start: serializer.fromJson<DateTime>(json['start']),
      end: serializer.fromJson<DateTime?>(json['end']),
      tipoId: serializer.fromJson<int>(json['tipoId']),
      statoId: serializer.fromJson<int>(json['statoId']),
      minutiConfermati: serializer.fromJson<int>(json['minutiConfermati']),
      indirizzoStart: serializer.fromJson<String?>(json['indirizzoStart']),
      indirizzoStop: serializer.fromJson<String?>(json['indirizzoStop']),
      stopAutomatico: serializer.fromJson<bool>(json['stopAutomatico']),
      justificationStart: serializer.fromJson<bool>(json['justificationStart']),
      justificationEnd: serializer.fromJson<bool>(json['justificationEnd']),
      syncStatus: serializer.fromJson<String>(json['syncStatus']),
      createdAt: serializer.fromJson<DateTime>(json['createdAt']),
      syncedAt: serializer.fromJson<DateTime?>(json['syncedAt']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'id': serializer.toJson<int>(id),
      'serverId': serializer.toJson<int?>(serverId),
      'fkUtente': serializer.toJson<int>(fkUtente),
      'start': serializer.toJson<DateTime>(start),
      'end': serializer.toJson<DateTime?>(end),
      'tipoId': serializer.toJson<int>(tipoId),
      'statoId': serializer.toJson<int>(statoId),
      'minutiConfermati': serializer.toJson<int>(minutiConfermati),
      'indirizzoStart': serializer.toJson<String?>(indirizzoStart),
      'indirizzoStop': serializer.toJson<String?>(indirizzoStop),
      'stopAutomatico': serializer.toJson<bool>(stopAutomatico),
      'justificationStart': serializer.toJson<bool>(justificationStart),
      'justificationEnd': serializer.toJson<bool>(justificationEnd),
      'syncStatus': serializer.toJson<String>(syncStatus),
      'createdAt': serializer.toJson<DateTime>(createdAt),
      'syncedAt': serializer.toJson<DateTime?>(syncedAt),
    };
  }

  TimestampData copyWith(
          {int? id,
          Value<int?> serverId = const Value.absent(),
          int? fkUtente,
          DateTime? start,
          Value<DateTime?> end = const Value.absent(),
          int? tipoId,
          int? statoId,
          int? minutiConfermati,
          Value<String?> indirizzoStart = const Value.absent(),
          Value<String?> indirizzoStop = const Value.absent(),
          bool? stopAutomatico,
          bool? justificationStart,
          bool? justificationEnd,
          String? syncStatus,
          DateTime? createdAt,
          Value<DateTime?> syncedAt = const Value.absent()}) =>
      TimestampData(
        id: id ?? this.id,
        serverId: serverId.present ? serverId.value : this.serverId,
        fkUtente: fkUtente ?? this.fkUtente,
        start: start ?? this.start,
        end: end.present ? end.value : this.end,
        tipoId: tipoId ?? this.tipoId,
        statoId: statoId ?? this.statoId,
        minutiConfermati: minutiConfermati ?? this.minutiConfermati,
        indirizzoStart:
            indirizzoStart.present ? indirizzoStart.value : this.indirizzoStart,
        indirizzoStop:
            indirizzoStop.present ? indirizzoStop.value : this.indirizzoStop,
        stopAutomatico: stopAutomatico ?? this.stopAutomatico,
        justificationStart: justificationStart ?? this.justificationStart,
        justificationEnd: justificationEnd ?? this.justificationEnd,
        syncStatus: syncStatus ?? this.syncStatus,
        createdAt: createdAt ?? this.createdAt,
        syncedAt: syncedAt.present ? syncedAt.value : this.syncedAt,
      );
  TimestampData copyWithCompanion(TimestampSyncCompanion data) {
    return TimestampData(
      id: data.id.present ? data.id.value : this.id,
      serverId: data.serverId.present ? data.serverId.value : this.serverId,
      fkUtente: data.fkUtente.present ? data.fkUtente.value : this.fkUtente,
      start: data.start.present ? data.start.value : this.start,
      end: data.end.present ? data.end.value : this.end,
      tipoId: data.tipoId.present ? data.tipoId.value : this.tipoId,
      statoId: data.statoId.present ? data.statoId.value : this.statoId,
      minutiConfermati: data.minutiConfermati.present
          ? data.minutiConfermati.value
          : this.minutiConfermati,
      indirizzoStart: data.indirizzoStart.present
          ? data.indirizzoStart.value
          : this.indirizzoStart,
      indirizzoStop: data.indirizzoStop.present
          ? data.indirizzoStop.value
          : this.indirizzoStop,
      stopAutomatico: data.stopAutomatico.present
          ? data.stopAutomatico.value
          : this.stopAutomatico,
      justificationStart: data.justificationStart.present
          ? data.justificationStart.value
          : this.justificationStart,
      justificationEnd: data.justificationEnd.present
          ? data.justificationEnd.value
          : this.justificationEnd,
      syncStatus:
          data.syncStatus.present ? data.syncStatus.value : this.syncStatus,
      createdAt: data.createdAt.present ? data.createdAt.value : this.createdAt,
      syncedAt: data.syncedAt.present ? data.syncedAt.value : this.syncedAt,
    );
  }

  @override
  String toString() {
    return (StringBuffer('TimestampData(')
          ..write('id: $id, ')
          ..write('serverId: $serverId, ')
          ..write('fkUtente: $fkUtente, ')
          ..write('start: $start, ')
          ..write('end: $end, ')
          ..write('tipoId: $tipoId, ')
          ..write('statoId: $statoId, ')
          ..write('minutiConfermati: $minutiConfermati, ')
          ..write('indirizzoStart: $indirizzoStart, ')
          ..write('indirizzoStop: $indirizzoStop, ')
          ..write('stopAutomatico: $stopAutomatico, ')
          ..write('justificationStart: $justificationStart, ')
          ..write('justificationEnd: $justificationEnd, ')
          ..write('syncStatus: $syncStatus, ')
          ..write('createdAt: $createdAt, ')
          ..write('syncedAt: $syncedAt')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(
      id,
      serverId,
      fkUtente,
      start,
      end,
      tipoId,
      statoId,
      minutiConfermati,
      indirizzoStart,
      indirizzoStop,
      stopAutomatico,
      justificationStart,
      justificationEnd,
      syncStatus,
      createdAt,
      syncedAt);
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is TimestampData &&
          other.id == this.id &&
          other.serverId == this.serverId &&
          other.fkUtente == this.fkUtente &&
          other.start == this.start &&
          other.end == this.end &&
          other.tipoId == this.tipoId &&
          other.statoId == this.statoId &&
          other.minutiConfermati == this.minutiConfermati &&
          other.indirizzoStart == this.indirizzoStart &&
          other.indirizzoStop == this.indirizzoStop &&
          other.stopAutomatico == this.stopAutomatico &&
          other.justificationStart == this.justificationStart &&
          other.justificationEnd == this.justificationEnd &&
          other.syncStatus == this.syncStatus &&
          other.createdAt == this.createdAt &&
          other.syncedAt == this.syncedAt);
}

class TimestampSyncCompanion extends UpdateCompanion<TimestampData> {
  final Value<int> id;
  final Value<int?> serverId;
  final Value<int> fkUtente;
  final Value<DateTime> start;
  final Value<DateTime?> end;
  final Value<int> tipoId;
  final Value<int> statoId;
  final Value<int> minutiConfermati;
  final Value<String?> indirizzoStart;
  final Value<String?> indirizzoStop;
  final Value<bool> stopAutomatico;
  final Value<bool> justificationStart;
  final Value<bool> justificationEnd;
  final Value<String> syncStatus;
  final Value<DateTime> createdAt;
  final Value<DateTime?> syncedAt;
  const TimestampSyncCompanion({
    this.id = const Value.absent(),
    this.serverId = const Value.absent(),
    this.fkUtente = const Value.absent(),
    this.start = const Value.absent(),
    this.end = const Value.absent(),
    this.tipoId = const Value.absent(),
    this.statoId = const Value.absent(),
    this.minutiConfermati = const Value.absent(),
    this.indirizzoStart = const Value.absent(),
    this.indirizzoStop = const Value.absent(),
    this.stopAutomatico = const Value.absent(),
    this.justificationStart = const Value.absent(),
    this.justificationEnd = const Value.absent(),
    this.syncStatus = const Value.absent(),
    this.createdAt = const Value.absent(),
    this.syncedAt = const Value.absent(),
  });
  TimestampSyncCompanion.insert({
    this.id = const Value.absent(),
    this.serverId = const Value.absent(),
    required int fkUtente,
    required DateTime start,
    this.end = const Value.absent(),
    this.tipoId = const Value.absent(),
    this.statoId = const Value.absent(),
    this.minutiConfermati = const Value.absent(),
    this.indirizzoStart = const Value.absent(),
    this.indirizzoStop = const Value.absent(),
    this.stopAutomatico = const Value.absent(),
    this.justificationStart = const Value.absent(),
    this.justificationEnd = const Value.absent(),
    this.syncStatus = const Value.absent(),
    this.createdAt = const Value.absent(),
    this.syncedAt = const Value.absent(),
  })  : fkUtente = Value(fkUtente),
        start = Value(start);
  static Insertable<TimestampData> custom({
    Expression<int>? id,
    Expression<int>? serverId,
    Expression<int>? fkUtente,
    Expression<DateTime>? start,
    Expression<DateTime>? end,
    Expression<int>? tipoId,
    Expression<int>? statoId,
    Expression<int>? minutiConfermati,
    Expression<String>? indirizzoStart,
    Expression<String>? indirizzoStop,
    Expression<bool>? stopAutomatico,
    Expression<bool>? justificationStart,
    Expression<bool>? justificationEnd,
    Expression<String>? syncStatus,
    Expression<DateTime>? createdAt,
    Expression<DateTime>? syncedAt,
  }) {
    return RawValuesInsertable({
      if (id != null) 'id': id,
      if (serverId != null) 'server_id': serverId,
      if (fkUtente != null) 'fk_utente': fkUtente,
      if (start != null) 'start': start,
      if (end != null) 'end': end,
      if (tipoId != null) 'tipo_id': tipoId,
      if (statoId != null) 'stato_id': statoId,
      if (minutiConfermati != null) 'minuti_confermati': minutiConfermati,
      if (indirizzoStart != null) 'indirizzo_start': indirizzoStart,
      if (indirizzoStop != null) 'indirizzo_stop': indirizzoStop,
      if (stopAutomatico != null) 'stop_automatico': stopAutomatico,
      if (justificationStart != null) 'justification_start': justificationStart,
      if (justificationEnd != null) 'justification_end': justificationEnd,
      if (syncStatus != null) 'sync_status': syncStatus,
      if (createdAt != null) 'created_at': createdAt,
      if (syncedAt != null) 'synced_at': syncedAt,
    });
  }

  TimestampSyncCompanion copyWith(
      {Value<int>? id,
      Value<int?>? serverId,
      Value<int>? fkUtente,
      Value<DateTime>? start,
      Value<DateTime?>? end,
      Value<int>? tipoId,
      Value<int>? statoId,
      Value<int>? minutiConfermati,
      Value<String?>? indirizzoStart,
      Value<String?>? indirizzoStop,
      Value<bool>? stopAutomatico,
      Value<bool>? justificationStart,
      Value<bool>? justificationEnd,
      Value<String>? syncStatus,
      Value<DateTime>? createdAt,
      Value<DateTime?>? syncedAt}) {
    return TimestampSyncCompanion(
      id: id ?? this.id,
      serverId: serverId ?? this.serverId,
      fkUtente: fkUtente ?? this.fkUtente,
      start: start ?? this.start,
      end: end ?? this.end,
      tipoId: tipoId ?? this.tipoId,
      statoId: statoId ?? this.statoId,
      minutiConfermati: minutiConfermati ?? this.minutiConfermati,
      indirizzoStart: indirizzoStart ?? this.indirizzoStart,
      indirizzoStop: indirizzoStop ?? this.indirizzoStop,
      stopAutomatico: stopAutomatico ?? this.stopAutomatico,
      justificationStart: justificationStart ?? this.justificationStart,
      justificationEnd: justificationEnd ?? this.justificationEnd,
      syncStatus: syncStatus ?? this.syncStatus,
      createdAt: createdAt ?? this.createdAt,
      syncedAt: syncedAt ?? this.syncedAt,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (id.present) {
      map['id'] = Variable<int>(id.value);
    }
    if (serverId.present) {
      map['server_id'] = Variable<int>(serverId.value);
    }
    if (fkUtente.present) {
      map['fk_utente'] = Variable<int>(fkUtente.value);
    }
    if (start.present) {
      map['start'] = Variable<DateTime>(start.value);
    }
    if (end.present) {
      map['end'] = Variable<DateTime>(end.value);
    }
    if (tipoId.present) {
      map['tipo_id'] = Variable<int>(tipoId.value);
    }
    if (statoId.present) {
      map['stato_id'] = Variable<int>(statoId.value);
    }
    if (minutiConfermati.present) {
      map['minuti_confermati'] = Variable<int>(minutiConfermati.value);
    }
    if (indirizzoStart.present) {
      map['indirizzo_start'] = Variable<String>(indirizzoStart.value);
    }
    if (indirizzoStop.present) {
      map['indirizzo_stop'] = Variable<String>(indirizzoStop.value);
    }
    if (stopAutomatico.present) {
      map['stop_automatico'] = Variable<bool>(stopAutomatico.value);
    }
    if (justificationStart.present) {
      map['justification_start'] = Variable<bool>(justificationStart.value);
    }
    if (justificationEnd.present) {
      map['justification_end'] = Variable<bool>(justificationEnd.value);
    }
    if (syncStatus.present) {
      map['sync_status'] = Variable<String>(syncStatus.value);
    }
    if (createdAt.present) {
      map['created_at'] = Variable<DateTime>(createdAt.value);
    }
    if (syncedAt.present) {
      map['synced_at'] = Variable<DateTime>(syncedAt.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('TimestampSyncCompanion(')
          ..write('id: $id, ')
          ..write('serverId: $serverId, ')
          ..write('fkUtente: $fkUtente, ')
          ..write('start: $start, ')
          ..write('end: $end, ')
          ..write('tipoId: $tipoId, ')
          ..write('statoId: $statoId, ')
          ..write('minutiConfermati: $minutiConfermati, ')
          ..write('indirizzoStart: $indirizzoStart, ')
          ..write('indirizzoStop: $indirizzoStop, ')
          ..write('stopAutomatico: $stopAutomatico, ')
          ..write('justificationStart: $justificationStart, ')
          ..write('justificationEnd: $justificationEnd, ')
          ..write('syncStatus: $syncStatus, ')
          ..write('createdAt: $createdAt, ')
          ..write('syncedAt: $syncedAt')
          ..write(')'))
        .toString();
  }
}

class $TimestampJustificationTable extends TimestampJustification
    with TableInfo<$TimestampJustificationTable, TimestampJustificationData> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $TimestampJustificationTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _idMeta = const VerificationMeta('id');
  @override
  late final GeneratedColumn<int> id = GeneratedColumn<int>(
      'id', aliasedName, false,
      hasAutoIncrement: true,
      type: DriftSqlType.int,
      requiredDuringInsert: false,
      defaultConstraints:
          GeneratedColumn.constraintIsAlways('PRIMARY KEY AUTOINCREMENT'));
  static const VerificationMeta _fkTimestampMeta =
      const VerificationMeta('fkTimestamp');
  @override
  late final GeneratedColumn<int> fkTimestamp = GeneratedColumn<int>(
      'fk_timestamp', aliasedName, false,
      type: DriftSqlType.int,
      requiredDuringInsert: true,
      defaultConstraints: GeneratedColumn.constraintIsAlways(
          'REFERENCES timestamp_sync (id) ON DELETE CASCADE'));
  static const VerificationMeta _serverTimestampIdMeta =
      const VerificationMeta('serverTimestampId');
  @override
  late final GeneratedColumn<int> serverTimestampId = GeneratedColumn<int>(
      'server_timestamp_id', aliasedName, true,
      type: DriftSqlType.int, requiredDuringInsert: false);
  static const VerificationMeta _descrizioneMeta =
      const VerificationMeta('descrizione');
  @override
  late final GeneratedColumn<String> descrizione = GeneratedColumn<String>(
      'descrizione', aliasedName, false,
      type: DriftSqlType.string, requiredDuringInsert: true);
  static const VerificationMeta _tipoMeta = const VerificationMeta('tipo');
  @override
  late final GeneratedColumn<String> tipo = GeneratedColumn<String>(
      'tipo', aliasedName, false,
      type: DriftSqlType.string, requiredDuringInsert: true);
  static const VerificationMeta _createdAtMeta =
      const VerificationMeta('createdAt');
  @override
  late final GeneratedColumn<DateTime> createdAt = GeneratedColumn<DateTime>(
      'created_at', aliasedName, false,
      type: DriftSqlType.dateTime,
      requiredDuringInsert: false,
      defaultValue: currentDateAndTime);
  static const VerificationMeta _syncStatusMeta =
      const VerificationMeta('syncStatus');
  @override
  late final GeneratedColumn<String> syncStatus = GeneratedColumn<String>(
      'sync_status', aliasedName, false,
      type: DriftSqlType.string,
      requiredDuringInsert: false,
      defaultValue: const Constant('pending'));
  static const VerificationMeta _syncedAtMeta =
      const VerificationMeta('syncedAt');
  @override
  late final GeneratedColumn<DateTime> syncedAt = GeneratedColumn<DateTime>(
      'synced_at', aliasedName, true,
      type: DriftSqlType.dateTime, requiredDuringInsert: false);
  @override
  List<GeneratedColumn> get $columns => [
        id,
        fkTimestamp,
        serverTimestampId,
        descrizione,
        tipo,
        createdAt,
        syncStatus,
        syncedAt
      ];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'timestamp_justification_sync';
  @override
  VerificationContext validateIntegrity(
      Insertable<TimestampJustificationData> instance,
      {bool isInserting = false}) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('id')) {
      context.handle(_idMeta, id.isAcceptableOrUnknown(data['id']!, _idMeta));
    }
    if (data.containsKey('fk_timestamp')) {
      context.handle(
          _fkTimestampMeta,
          fkTimestamp.isAcceptableOrUnknown(
              data['fk_timestamp']!, _fkTimestampMeta));
    } else if (isInserting) {
      context.missing(_fkTimestampMeta);
    }
    if (data.containsKey('server_timestamp_id')) {
      context.handle(
          _serverTimestampIdMeta,
          serverTimestampId.isAcceptableOrUnknown(
              data['server_timestamp_id']!, _serverTimestampIdMeta));
    }
    if (data.containsKey('descrizione')) {
      context.handle(
          _descrizioneMeta,
          descrizione.isAcceptableOrUnknown(
              data['descrizione']!, _descrizioneMeta));
    } else if (isInserting) {
      context.missing(_descrizioneMeta);
    }
    if (data.containsKey('tipo')) {
      context.handle(
          _tipoMeta, tipo.isAcceptableOrUnknown(data['tipo']!, _tipoMeta));
    } else if (isInserting) {
      context.missing(_tipoMeta);
    }
    if (data.containsKey('created_at')) {
      context.handle(_createdAtMeta,
          createdAt.isAcceptableOrUnknown(data['created_at']!, _createdAtMeta));
    }
    if (data.containsKey('sync_status')) {
      context.handle(
          _syncStatusMeta,
          syncStatus.isAcceptableOrUnknown(
              data['sync_status']!, _syncStatusMeta));
    }
    if (data.containsKey('synced_at')) {
      context.handle(_syncedAtMeta,
          syncedAt.isAcceptableOrUnknown(data['synced_at']!, _syncedAtMeta));
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {id};
  @override
  TimestampJustificationData map(Map<String, dynamic> data,
      {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return TimestampJustificationData(
      id: attachedDatabase.typeMapping
          .read(DriftSqlType.int, data['${effectivePrefix}id'])!,
      fkTimestamp: attachedDatabase.typeMapping
          .read(DriftSqlType.int, data['${effectivePrefix}fk_timestamp'])!,
      serverTimestampId: attachedDatabase.typeMapping.read(
          DriftSqlType.int, data['${effectivePrefix}server_timestamp_id']),
      descrizione: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}descrizione'])!,
      tipo: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}tipo'])!,
      createdAt: attachedDatabase.typeMapping
          .read(DriftSqlType.dateTime, data['${effectivePrefix}created_at'])!,
      syncStatus: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}sync_status'])!,
      syncedAt: attachedDatabase.typeMapping
          .read(DriftSqlType.dateTime, data['${effectivePrefix}synced_at']),
    );
  }

  @override
  $TimestampJustificationTable createAlias(String alias) {
    return $TimestampJustificationTable(attachedDatabase, alias);
  }
}

class TimestampJustificationData extends DataClass
    implements Insertable<TimestampJustificationData> {
  final int id;

  /// ID del Timestamp associato (locale)
  final int fkTimestamp;

  /// ID del Timestamp associato sul server (nullable per offline)
  final int? serverTimestampId;
  final String descrizione;

  /// Tipo: 'ritardo' o 'uscita_anticipata'
  final String tipo;
  final DateTime createdAt;

  /// Stato sincronizzazione: 'pending' | 'synced' | 'failed'
  final String syncStatus;
  final DateTime? syncedAt;
  const TimestampJustificationData(
      {required this.id,
      required this.fkTimestamp,
      this.serverTimestampId,
      required this.descrizione,
      required this.tipo,
      required this.createdAt,
      required this.syncStatus,
      this.syncedAt});
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['id'] = Variable<int>(id);
    map['fk_timestamp'] = Variable<int>(fkTimestamp);
    if (!nullToAbsent || serverTimestampId != null) {
      map['server_timestamp_id'] = Variable<int>(serverTimestampId);
    }
    map['descrizione'] = Variable<String>(descrizione);
    map['tipo'] = Variable<String>(tipo);
    map['created_at'] = Variable<DateTime>(createdAt);
    map['sync_status'] = Variable<String>(syncStatus);
    if (!nullToAbsent || syncedAt != null) {
      map['synced_at'] = Variable<DateTime>(syncedAt);
    }
    return map;
  }

  TimestampJustificationCompanion toCompanion(bool nullToAbsent) {
    return TimestampJustificationCompanion(
      id: Value(id),
      fkTimestamp: Value(fkTimestamp),
      serverTimestampId: serverTimestampId == null && nullToAbsent
          ? const Value.absent()
          : Value(serverTimestampId),
      descrizione: Value(descrizione),
      tipo: Value(tipo),
      createdAt: Value(createdAt),
      syncStatus: Value(syncStatus),
      syncedAt: syncedAt == null && nullToAbsent
          ? const Value.absent()
          : Value(syncedAt),
    );
  }

  factory TimestampJustificationData.fromJson(Map<String, dynamic> json,
      {ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return TimestampJustificationData(
      id: serializer.fromJson<int>(json['id']),
      fkTimestamp: serializer.fromJson<int>(json['fkTimestamp']),
      serverTimestampId: serializer.fromJson<int?>(json['serverTimestampId']),
      descrizione: serializer.fromJson<String>(json['descrizione']),
      tipo: serializer.fromJson<String>(json['tipo']),
      createdAt: serializer.fromJson<DateTime>(json['createdAt']),
      syncStatus: serializer.fromJson<String>(json['syncStatus']),
      syncedAt: serializer.fromJson<DateTime?>(json['syncedAt']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'id': serializer.toJson<int>(id),
      'fkTimestamp': serializer.toJson<int>(fkTimestamp),
      'serverTimestampId': serializer.toJson<int?>(serverTimestampId),
      'descrizione': serializer.toJson<String>(descrizione),
      'tipo': serializer.toJson<String>(tipo),
      'createdAt': serializer.toJson<DateTime>(createdAt),
      'syncStatus': serializer.toJson<String>(syncStatus),
      'syncedAt': serializer.toJson<DateTime?>(syncedAt),
    };
  }

  TimestampJustificationData copyWith(
          {int? id,
          int? fkTimestamp,
          Value<int?> serverTimestampId = const Value.absent(),
          String? descrizione,
          String? tipo,
          DateTime? createdAt,
          String? syncStatus,
          Value<DateTime?> syncedAt = const Value.absent()}) =>
      TimestampJustificationData(
        id: id ?? this.id,
        fkTimestamp: fkTimestamp ?? this.fkTimestamp,
        serverTimestampId: serverTimestampId.present
            ? serverTimestampId.value
            : this.serverTimestampId,
        descrizione: descrizione ?? this.descrizione,
        tipo: tipo ?? this.tipo,
        createdAt: createdAt ?? this.createdAt,
        syncStatus: syncStatus ?? this.syncStatus,
        syncedAt: syncedAt.present ? syncedAt.value : this.syncedAt,
      );
  TimestampJustificationData copyWithCompanion(
      TimestampJustificationCompanion data) {
    return TimestampJustificationData(
      id: data.id.present ? data.id.value : this.id,
      fkTimestamp:
          data.fkTimestamp.present ? data.fkTimestamp.value : this.fkTimestamp,
      serverTimestampId: data.serverTimestampId.present
          ? data.serverTimestampId.value
          : this.serverTimestampId,
      descrizione:
          data.descrizione.present ? data.descrizione.value : this.descrizione,
      tipo: data.tipo.present ? data.tipo.value : this.tipo,
      createdAt: data.createdAt.present ? data.createdAt.value : this.createdAt,
      syncStatus:
          data.syncStatus.present ? data.syncStatus.value : this.syncStatus,
      syncedAt: data.syncedAt.present ? data.syncedAt.value : this.syncedAt,
    );
  }

  @override
  String toString() {
    return (StringBuffer('TimestampJustificationData(')
          ..write('id: $id, ')
          ..write('fkTimestamp: $fkTimestamp, ')
          ..write('serverTimestampId: $serverTimestampId, ')
          ..write('descrizione: $descrizione, ')
          ..write('tipo: $tipo, ')
          ..write('createdAt: $createdAt, ')
          ..write('syncStatus: $syncStatus, ')
          ..write('syncedAt: $syncedAt')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(id, fkTimestamp, serverTimestampId,
      descrizione, tipo, createdAt, syncStatus, syncedAt);
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is TimestampJustificationData &&
          other.id == this.id &&
          other.fkTimestamp == this.fkTimestamp &&
          other.serverTimestampId == this.serverTimestampId &&
          other.descrizione == this.descrizione &&
          other.tipo == this.tipo &&
          other.createdAt == this.createdAt &&
          other.syncStatus == this.syncStatus &&
          other.syncedAt == this.syncedAt);
}

class TimestampJustificationCompanion
    extends UpdateCompanion<TimestampJustificationData> {
  final Value<int> id;
  final Value<int> fkTimestamp;
  final Value<int?> serverTimestampId;
  final Value<String> descrizione;
  final Value<String> tipo;
  final Value<DateTime> createdAt;
  final Value<String> syncStatus;
  final Value<DateTime?> syncedAt;
  const TimestampJustificationCompanion({
    this.id = const Value.absent(),
    this.fkTimestamp = const Value.absent(),
    this.serverTimestampId = const Value.absent(),
    this.descrizione = const Value.absent(),
    this.tipo = const Value.absent(),
    this.createdAt = const Value.absent(),
    this.syncStatus = const Value.absent(),
    this.syncedAt = const Value.absent(),
  });
  TimestampJustificationCompanion.insert({
    this.id = const Value.absent(),
    required int fkTimestamp,
    this.serverTimestampId = const Value.absent(),
    required String descrizione,
    required String tipo,
    this.createdAt = const Value.absent(),
    this.syncStatus = const Value.absent(),
    this.syncedAt = const Value.absent(),
  })  : fkTimestamp = Value(fkTimestamp),
        descrizione = Value(descrizione),
        tipo = Value(tipo);
  static Insertable<TimestampJustificationData> custom({
    Expression<int>? id,
    Expression<int>? fkTimestamp,
    Expression<int>? serverTimestampId,
    Expression<String>? descrizione,
    Expression<String>? tipo,
    Expression<DateTime>? createdAt,
    Expression<String>? syncStatus,
    Expression<DateTime>? syncedAt,
  }) {
    return RawValuesInsertable({
      if (id != null) 'id': id,
      if (fkTimestamp != null) 'fk_timestamp': fkTimestamp,
      if (serverTimestampId != null) 'server_timestamp_id': serverTimestampId,
      if (descrizione != null) 'descrizione': descrizione,
      if (tipo != null) 'tipo': tipo,
      if (createdAt != null) 'created_at': createdAt,
      if (syncStatus != null) 'sync_status': syncStatus,
      if (syncedAt != null) 'synced_at': syncedAt,
    });
  }

  TimestampJustificationCompanion copyWith(
      {Value<int>? id,
      Value<int>? fkTimestamp,
      Value<int?>? serverTimestampId,
      Value<String>? descrizione,
      Value<String>? tipo,
      Value<DateTime>? createdAt,
      Value<String>? syncStatus,
      Value<DateTime?>? syncedAt}) {
    return TimestampJustificationCompanion(
      id: id ?? this.id,
      fkTimestamp: fkTimestamp ?? this.fkTimestamp,
      serverTimestampId: serverTimestampId ?? this.serverTimestampId,
      descrizione: descrizione ?? this.descrizione,
      tipo: tipo ?? this.tipo,
      createdAt: createdAt ?? this.createdAt,
      syncStatus: syncStatus ?? this.syncStatus,
      syncedAt: syncedAt ?? this.syncedAt,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (id.present) {
      map['id'] = Variable<int>(id.value);
    }
    if (fkTimestamp.present) {
      map['fk_timestamp'] = Variable<int>(fkTimestamp.value);
    }
    if (serverTimestampId.present) {
      map['server_timestamp_id'] = Variable<int>(serverTimestampId.value);
    }
    if (descrizione.present) {
      map['descrizione'] = Variable<String>(descrizione.value);
    }
    if (tipo.present) {
      map['tipo'] = Variable<String>(tipo.value);
    }
    if (createdAt.present) {
      map['created_at'] = Variable<DateTime>(createdAt.value);
    }
    if (syncStatus.present) {
      map['sync_status'] = Variable<String>(syncStatus.value);
    }
    if (syncedAt.present) {
      map['synced_at'] = Variable<DateTime>(syncedAt.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('TimestampJustificationCompanion(')
          ..write('id: $id, ')
          ..write('fkTimestamp: $fkTimestamp, ')
          ..write('serverTimestampId: $serverTimestampId, ')
          ..write('descrizione: $descrizione, ')
          ..write('tipo: $tipo, ')
          ..write('createdAt: $createdAt, ')
          ..write('syncStatus: $syncStatus, ')
          ..write('syncedAt: $syncedAt')
          ..write(')'))
        .toString();
  }
}

class $TimestampPositionTable extends TimestampPosition
    with TableInfo<$TimestampPositionTable, TimestampPositionData> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $TimestampPositionTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _idMeta = const VerificationMeta('id');
  @override
  late final GeneratedColumn<int> id = GeneratedColumn<int>(
      'id', aliasedName, false,
      hasAutoIncrement: true,
      type: DriftSqlType.int,
      requiredDuringInsert: false,
      defaultConstraints:
          GeneratedColumn.constraintIsAlways('PRIMARY KEY AUTOINCREMENT'));
  static const VerificationMeta _serverIdMeta =
      const VerificationMeta('serverId');
  @override
  late final GeneratedColumn<int> serverId = GeneratedColumn<int>(
      'server_id', aliasedName, true,
      type: DriftSqlType.int,
      requiredDuringInsert: false,
      defaultConstraints: GeneratedColumn.constraintIsAlways('UNIQUE'));
  static const VerificationMeta _timestampIdMeta =
      const VerificationMeta('timestampId');
  @override
  late final GeneratedColumn<int> timestampId = GeneratedColumn<int>(
      'timestamp_id', aliasedName, false,
      type: DriftSqlType.int,
      requiredDuringInsert: true,
      defaultConstraints: GeneratedColumn.constraintIsAlways(
          'REFERENCES timestamp_sync (id) ON DELETE CASCADE'));
  static const VerificationMeta _latitudeMeta =
      const VerificationMeta('latitude');
  @override
  late final GeneratedColumn<double> latitude = GeneratedColumn<double>(
      'latitude', aliasedName, false,
      type: DriftSqlType.double, requiredDuringInsert: true);
  static const VerificationMeta _longitudeMeta =
      const VerificationMeta('longitude');
  @override
  late final GeneratedColumn<double> longitude = GeneratedColumn<double>(
      'longitude', aliasedName, false,
      type: DriftSqlType.double, requiredDuringInsert: true);
  static const VerificationMeta _accuracyMeta =
      const VerificationMeta('accuracy');
  @override
  late final GeneratedColumn<double> accuracy = GeneratedColumn<double>(
      'accuracy', aliasedName, true,
      type: DriftSqlType.double, requiredDuringInsert: false);
  static const VerificationMeta _altitudeMeta =
      const VerificationMeta('altitude');
  @override
  late final GeneratedColumn<double> altitude = GeneratedColumn<double>(
      'altitude', aliasedName, true,
      type: DriftSqlType.double, requiredDuringInsert: false);
  static const VerificationMeta _altitudeAccuracyMeta =
      const VerificationMeta('altitudeAccuracy');
  @override
  late final GeneratedColumn<double> altitudeAccuracy = GeneratedColumn<double>(
      'altitude_accuracy', aliasedName, true,
      type: DriftSqlType.double, requiredDuringInsert: false);
  static const VerificationMeta _headingMeta =
      const VerificationMeta('heading');
  @override
  late final GeneratedColumn<double> heading = GeneratedColumn<double>(
      'heading', aliasedName, true,
      type: DriftSqlType.double, requiredDuringInsert: false);
  static const VerificationMeta _headingAccuracyMeta =
      const VerificationMeta('headingAccuracy');
  @override
  late final GeneratedColumn<double> headingAccuracy = GeneratedColumn<double>(
      'heading_accuracy', aliasedName, true,
      type: DriftSqlType.double, requiredDuringInsert: false);
  static const VerificationMeta _speedMeta = const VerificationMeta('speed');
  @override
  late final GeneratedColumn<double> speed = GeneratedColumn<double>(
      'speed', aliasedName, true,
      type: DriftSqlType.double, requiredDuringInsert: false);
  static const VerificationMeta _speedAccuracyMeta =
      const VerificationMeta('speedAccuracy');
  @override
  late final GeneratedColumn<double> speedAccuracy = GeneratedColumn<double>(
      'speed_accuracy', aliasedName, true,
      type: DriftSqlType.double, requiredDuringInsert: false);
  static const VerificationMeta _timestampMeta =
      const VerificationMeta('timestamp');
  @override
  late final GeneratedColumn<DateTime> timestamp = GeneratedColumn<DateTime>(
      'timestamp', aliasedName, false,
      type: DriftSqlType.dateTime, requiredDuringInsert: true);
  static const VerificationMeta _isMockedMeta =
      const VerificationMeta('isMocked');
  @override
  late final GeneratedColumn<bool> isMocked = GeneratedColumn<bool>(
      'is_mocked', aliasedName, false,
      type: DriftSqlType.bool,
      requiredDuringInsert: false,
      defaultConstraints:
          GeneratedColumn.constraintIsAlways('CHECK ("is_mocked" IN (0, 1))'),
      defaultValue: const Constant(false));
  static const VerificationMeta _syncStatusMeta =
      const VerificationMeta('syncStatus');
  @override
  late final GeneratedColumn<String> syncStatus = GeneratedColumn<String>(
      'sync_status', aliasedName, false,
      type: DriftSqlType.string,
      requiredDuringInsert: false,
      defaultValue: const Constant('pending'));
  static const VerificationMeta _createdAtMeta =
      const VerificationMeta('createdAt');
  @override
  late final GeneratedColumn<DateTime> createdAt = GeneratedColumn<DateTime>(
      'created_at', aliasedName, false,
      type: DriftSqlType.dateTime,
      requiredDuringInsert: false,
      defaultValue: currentDateAndTime);
  static const VerificationMeta _syncedAtMeta =
      const VerificationMeta('syncedAt');
  @override
  late final GeneratedColumn<DateTime> syncedAt = GeneratedColumn<DateTime>(
      'synced_at', aliasedName, true,
      type: DriftSqlType.dateTime, requiredDuringInsert: false);
  @override
  List<GeneratedColumn> get $columns => [
        id,
        serverId,
        timestampId,
        latitude,
        longitude,
        accuracy,
        altitude,
        altitudeAccuracy,
        heading,
        headingAccuracy,
        speed,
        speedAccuracy,
        timestamp,
        isMocked,
        syncStatus,
        createdAt,
        syncedAt
      ];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'timestamp_position_sync';
  @override
  VerificationContext validateIntegrity(
      Insertable<TimestampPositionData> instance,
      {bool isInserting = false}) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('id')) {
      context.handle(_idMeta, id.isAcceptableOrUnknown(data['id']!, _idMeta));
    }
    if (data.containsKey('server_id')) {
      context.handle(_serverIdMeta,
          serverId.isAcceptableOrUnknown(data['server_id']!, _serverIdMeta));
    }
    if (data.containsKey('timestamp_id')) {
      context.handle(
          _timestampIdMeta,
          timestampId.isAcceptableOrUnknown(
              data['timestamp_id']!, _timestampIdMeta));
    } else if (isInserting) {
      context.missing(_timestampIdMeta);
    }
    if (data.containsKey('latitude')) {
      context.handle(_latitudeMeta,
          latitude.isAcceptableOrUnknown(data['latitude']!, _latitudeMeta));
    } else if (isInserting) {
      context.missing(_latitudeMeta);
    }
    if (data.containsKey('longitude')) {
      context.handle(_longitudeMeta,
          longitude.isAcceptableOrUnknown(data['longitude']!, _longitudeMeta));
    } else if (isInserting) {
      context.missing(_longitudeMeta);
    }
    if (data.containsKey('accuracy')) {
      context.handle(_accuracyMeta,
          accuracy.isAcceptableOrUnknown(data['accuracy']!, _accuracyMeta));
    }
    if (data.containsKey('altitude')) {
      context.handle(_altitudeMeta,
          altitude.isAcceptableOrUnknown(data['altitude']!, _altitudeMeta));
    }
    if (data.containsKey('altitude_accuracy')) {
      context.handle(
          _altitudeAccuracyMeta,
          altitudeAccuracy.isAcceptableOrUnknown(
              data['altitude_accuracy']!, _altitudeAccuracyMeta));
    }
    if (data.containsKey('heading')) {
      context.handle(_headingMeta,
          heading.isAcceptableOrUnknown(data['heading']!, _headingMeta));
    }
    if (data.containsKey('heading_accuracy')) {
      context.handle(
          _headingAccuracyMeta,
          headingAccuracy.isAcceptableOrUnknown(
              data['heading_accuracy']!, _headingAccuracyMeta));
    }
    if (data.containsKey('speed')) {
      context.handle(
          _speedMeta, speed.isAcceptableOrUnknown(data['speed']!, _speedMeta));
    }
    if (data.containsKey('speed_accuracy')) {
      context.handle(
          _speedAccuracyMeta,
          speedAccuracy.isAcceptableOrUnknown(
              data['speed_accuracy']!, _speedAccuracyMeta));
    }
    if (data.containsKey('timestamp')) {
      context.handle(_timestampMeta,
          timestamp.isAcceptableOrUnknown(data['timestamp']!, _timestampMeta));
    } else if (isInserting) {
      context.missing(_timestampMeta);
    }
    if (data.containsKey('is_mocked')) {
      context.handle(_isMockedMeta,
          isMocked.isAcceptableOrUnknown(data['is_mocked']!, _isMockedMeta));
    }
    if (data.containsKey('sync_status')) {
      context.handle(
          _syncStatusMeta,
          syncStatus.isAcceptableOrUnknown(
              data['sync_status']!, _syncStatusMeta));
    }
    if (data.containsKey('created_at')) {
      context.handle(_createdAtMeta,
          createdAt.isAcceptableOrUnknown(data['created_at']!, _createdAtMeta));
    }
    if (data.containsKey('synced_at')) {
      context.handle(_syncedAtMeta,
          syncedAt.isAcceptableOrUnknown(data['synced_at']!, _syncedAtMeta));
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {id};
  @override
  TimestampPositionData map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return TimestampPositionData(
      id: attachedDatabase.typeMapping
          .read(DriftSqlType.int, data['${effectivePrefix}id'])!,
      serverId: attachedDatabase.typeMapping
          .read(DriftSqlType.int, data['${effectivePrefix}server_id']),
      timestampId: attachedDatabase.typeMapping
          .read(DriftSqlType.int, data['${effectivePrefix}timestamp_id'])!,
      latitude: attachedDatabase.typeMapping
          .read(DriftSqlType.double, data['${effectivePrefix}latitude'])!,
      longitude: attachedDatabase.typeMapping
          .read(DriftSqlType.double, data['${effectivePrefix}longitude'])!,
      accuracy: attachedDatabase.typeMapping
          .read(DriftSqlType.double, data['${effectivePrefix}accuracy']),
      altitude: attachedDatabase.typeMapping
          .read(DriftSqlType.double, data['${effectivePrefix}altitude']),
      altitudeAccuracy: attachedDatabase.typeMapping.read(
          DriftSqlType.double, data['${effectivePrefix}altitude_accuracy']),
      heading: attachedDatabase.typeMapping
          .read(DriftSqlType.double, data['${effectivePrefix}heading']),
      headingAccuracy: attachedDatabase.typeMapping.read(
          DriftSqlType.double, data['${effectivePrefix}heading_accuracy']),
      speed: attachedDatabase.typeMapping
          .read(DriftSqlType.double, data['${effectivePrefix}speed']),
      speedAccuracy: attachedDatabase.typeMapping
          .read(DriftSqlType.double, data['${effectivePrefix}speed_accuracy']),
      timestamp: attachedDatabase.typeMapping
          .read(DriftSqlType.dateTime, data['${effectivePrefix}timestamp'])!,
      isMocked: attachedDatabase.typeMapping
          .read(DriftSqlType.bool, data['${effectivePrefix}is_mocked'])!,
      syncStatus: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}sync_status'])!,
      createdAt: attachedDatabase.typeMapping
          .read(DriftSqlType.dateTime, data['${effectivePrefix}created_at'])!,
      syncedAt: attachedDatabase.typeMapping
          .read(DriftSqlType.dateTime, data['${effectivePrefix}synced_at']),
    );
  }

  @override
  $TimestampPositionTable createAlias(String alias) {
    return $TimestampPositionTable(attachedDatabase, alias);
  }
}

class TimestampPositionData extends DataClass
    implements Insertable<TimestampPositionData> {
  final int id;
  final int? serverId;
  final int timestampId;
  final double latitude;
  final double longitude;
  final double? accuracy;
  final double? altitude;
  final double? altitudeAccuracy;
  final double? heading;
  final double? headingAccuracy;
  final double? speed;
  final double? speedAccuracy;
  final DateTime timestamp;
  final bool isMocked;
  final String syncStatus;
  final DateTime createdAt;
  final DateTime? syncedAt;
  const TimestampPositionData(
      {required this.id,
      this.serverId,
      required this.timestampId,
      required this.latitude,
      required this.longitude,
      this.accuracy,
      this.altitude,
      this.altitudeAccuracy,
      this.heading,
      this.headingAccuracy,
      this.speed,
      this.speedAccuracy,
      required this.timestamp,
      required this.isMocked,
      required this.syncStatus,
      required this.createdAt,
      this.syncedAt});
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['id'] = Variable<int>(id);
    if (!nullToAbsent || serverId != null) {
      map['server_id'] = Variable<int>(serverId);
    }
    map['timestamp_id'] = Variable<int>(timestampId);
    map['latitude'] = Variable<double>(latitude);
    map['longitude'] = Variable<double>(longitude);
    if (!nullToAbsent || accuracy != null) {
      map['accuracy'] = Variable<double>(accuracy);
    }
    if (!nullToAbsent || altitude != null) {
      map['altitude'] = Variable<double>(altitude);
    }
    if (!nullToAbsent || altitudeAccuracy != null) {
      map['altitude_accuracy'] = Variable<double>(altitudeAccuracy);
    }
    if (!nullToAbsent || heading != null) {
      map['heading'] = Variable<double>(heading);
    }
    if (!nullToAbsent || headingAccuracy != null) {
      map['heading_accuracy'] = Variable<double>(headingAccuracy);
    }
    if (!nullToAbsent || speed != null) {
      map['speed'] = Variable<double>(speed);
    }
    if (!nullToAbsent || speedAccuracy != null) {
      map['speed_accuracy'] = Variable<double>(speedAccuracy);
    }
    map['timestamp'] = Variable<DateTime>(timestamp);
    map['is_mocked'] = Variable<bool>(isMocked);
    map['sync_status'] = Variable<String>(syncStatus);
    map['created_at'] = Variable<DateTime>(createdAt);
    if (!nullToAbsent || syncedAt != null) {
      map['synced_at'] = Variable<DateTime>(syncedAt);
    }
    return map;
  }

  TimestampPositionCompanion toCompanion(bool nullToAbsent) {
    return TimestampPositionCompanion(
      id: Value(id),
      serverId: serverId == null && nullToAbsent
          ? const Value.absent()
          : Value(serverId),
      timestampId: Value(timestampId),
      latitude: Value(latitude),
      longitude: Value(longitude),
      accuracy: accuracy == null && nullToAbsent
          ? const Value.absent()
          : Value(accuracy),
      altitude: altitude == null && nullToAbsent
          ? const Value.absent()
          : Value(altitude),
      altitudeAccuracy: altitudeAccuracy == null && nullToAbsent
          ? const Value.absent()
          : Value(altitudeAccuracy),
      heading: heading == null && nullToAbsent
          ? const Value.absent()
          : Value(heading),
      headingAccuracy: headingAccuracy == null && nullToAbsent
          ? const Value.absent()
          : Value(headingAccuracy),
      speed:
          speed == null && nullToAbsent ? const Value.absent() : Value(speed),
      speedAccuracy: speedAccuracy == null && nullToAbsent
          ? const Value.absent()
          : Value(speedAccuracy),
      timestamp: Value(timestamp),
      isMocked: Value(isMocked),
      syncStatus: Value(syncStatus),
      createdAt: Value(createdAt),
      syncedAt: syncedAt == null && nullToAbsent
          ? const Value.absent()
          : Value(syncedAt),
    );
  }

  factory TimestampPositionData.fromJson(Map<String, dynamic> json,
      {ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return TimestampPositionData(
      id: serializer.fromJson<int>(json['id']),
      serverId: serializer.fromJson<int?>(json['serverId']),
      timestampId: serializer.fromJson<int>(json['timestampId']),
      latitude: serializer.fromJson<double>(json['latitude']),
      longitude: serializer.fromJson<double>(json['longitude']),
      accuracy: serializer.fromJson<double?>(json['accuracy']),
      altitude: serializer.fromJson<double?>(json['altitude']),
      altitudeAccuracy: serializer.fromJson<double?>(json['altitudeAccuracy']),
      heading: serializer.fromJson<double?>(json['heading']),
      headingAccuracy: serializer.fromJson<double?>(json['headingAccuracy']),
      speed: serializer.fromJson<double?>(json['speed']),
      speedAccuracy: serializer.fromJson<double?>(json['speedAccuracy']),
      timestamp: serializer.fromJson<DateTime>(json['timestamp']),
      isMocked: serializer.fromJson<bool>(json['isMocked']),
      syncStatus: serializer.fromJson<String>(json['syncStatus']),
      createdAt: serializer.fromJson<DateTime>(json['createdAt']),
      syncedAt: serializer.fromJson<DateTime?>(json['syncedAt']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'id': serializer.toJson<int>(id),
      'serverId': serializer.toJson<int?>(serverId),
      'timestampId': serializer.toJson<int>(timestampId),
      'latitude': serializer.toJson<double>(latitude),
      'longitude': serializer.toJson<double>(longitude),
      'accuracy': serializer.toJson<double?>(accuracy),
      'altitude': serializer.toJson<double?>(altitude),
      'altitudeAccuracy': serializer.toJson<double?>(altitudeAccuracy),
      'heading': serializer.toJson<double?>(heading),
      'headingAccuracy': serializer.toJson<double?>(headingAccuracy),
      'speed': serializer.toJson<double?>(speed),
      'speedAccuracy': serializer.toJson<double?>(speedAccuracy),
      'timestamp': serializer.toJson<DateTime>(timestamp),
      'isMocked': serializer.toJson<bool>(isMocked),
      'syncStatus': serializer.toJson<String>(syncStatus),
      'createdAt': serializer.toJson<DateTime>(createdAt),
      'syncedAt': serializer.toJson<DateTime?>(syncedAt),
    };
  }

  TimestampPositionData copyWith(
          {int? id,
          Value<int?> serverId = const Value.absent(),
          int? timestampId,
          double? latitude,
          double? longitude,
          Value<double?> accuracy = const Value.absent(),
          Value<double?> altitude = const Value.absent(),
          Value<double?> altitudeAccuracy = const Value.absent(),
          Value<double?> heading = const Value.absent(),
          Value<double?> headingAccuracy = const Value.absent(),
          Value<double?> speed = const Value.absent(),
          Value<double?> speedAccuracy = const Value.absent(),
          DateTime? timestamp,
          bool? isMocked,
          String? syncStatus,
          DateTime? createdAt,
          Value<DateTime?> syncedAt = const Value.absent()}) =>
      TimestampPositionData(
        id: id ?? this.id,
        serverId: serverId.present ? serverId.value : this.serverId,
        timestampId: timestampId ?? this.timestampId,
        latitude: latitude ?? this.latitude,
        longitude: longitude ?? this.longitude,
        accuracy: accuracy.present ? accuracy.value : this.accuracy,
        altitude: altitude.present ? altitude.value : this.altitude,
        altitudeAccuracy: altitudeAccuracy.present
            ? altitudeAccuracy.value
            : this.altitudeAccuracy,
        heading: heading.present ? heading.value : this.heading,
        headingAccuracy: headingAccuracy.present
            ? headingAccuracy.value
            : this.headingAccuracy,
        speed: speed.present ? speed.value : this.speed,
        speedAccuracy:
            speedAccuracy.present ? speedAccuracy.value : this.speedAccuracy,
        timestamp: timestamp ?? this.timestamp,
        isMocked: isMocked ?? this.isMocked,
        syncStatus: syncStatus ?? this.syncStatus,
        createdAt: createdAt ?? this.createdAt,
        syncedAt: syncedAt.present ? syncedAt.value : this.syncedAt,
      );
  TimestampPositionData copyWithCompanion(TimestampPositionCompanion data) {
    return TimestampPositionData(
      id: data.id.present ? data.id.value : this.id,
      serverId: data.serverId.present ? data.serverId.value : this.serverId,
      timestampId:
          data.timestampId.present ? data.timestampId.value : this.timestampId,
      latitude: data.latitude.present ? data.latitude.value : this.latitude,
      longitude: data.longitude.present ? data.longitude.value : this.longitude,
      accuracy: data.accuracy.present ? data.accuracy.value : this.accuracy,
      altitude: data.altitude.present ? data.altitude.value : this.altitude,
      altitudeAccuracy: data.altitudeAccuracy.present
          ? data.altitudeAccuracy.value
          : this.altitudeAccuracy,
      heading: data.heading.present ? data.heading.value : this.heading,
      headingAccuracy: data.headingAccuracy.present
          ? data.headingAccuracy.value
          : this.headingAccuracy,
      speed: data.speed.present ? data.speed.value : this.speed,
      speedAccuracy: data.speedAccuracy.present
          ? data.speedAccuracy.value
          : this.speedAccuracy,
      timestamp: data.timestamp.present ? data.timestamp.value : this.timestamp,
      isMocked: data.isMocked.present ? data.isMocked.value : this.isMocked,
      syncStatus:
          data.syncStatus.present ? data.syncStatus.value : this.syncStatus,
      createdAt: data.createdAt.present ? data.createdAt.value : this.createdAt,
      syncedAt: data.syncedAt.present ? data.syncedAt.value : this.syncedAt,
    );
  }

  @override
  String toString() {
    return (StringBuffer('TimestampPositionData(')
          ..write('id: $id, ')
          ..write('serverId: $serverId, ')
          ..write('timestampId: $timestampId, ')
          ..write('latitude: $latitude, ')
          ..write('longitude: $longitude, ')
          ..write('accuracy: $accuracy, ')
          ..write('altitude: $altitude, ')
          ..write('altitudeAccuracy: $altitudeAccuracy, ')
          ..write('heading: $heading, ')
          ..write('headingAccuracy: $headingAccuracy, ')
          ..write('speed: $speed, ')
          ..write('speedAccuracy: $speedAccuracy, ')
          ..write('timestamp: $timestamp, ')
          ..write('isMocked: $isMocked, ')
          ..write('syncStatus: $syncStatus, ')
          ..write('createdAt: $createdAt, ')
          ..write('syncedAt: $syncedAt')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(
      id,
      serverId,
      timestampId,
      latitude,
      longitude,
      accuracy,
      altitude,
      altitudeAccuracy,
      heading,
      headingAccuracy,
      speed,
      speedAccuracy,
      timestamp,
      isMocked,
      syncStatus,
      createdAt,
      syncedAt);
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is TimestampPositionData &&
          other.id == this.id &&
          other.serverId == this.serverId &&
          other.timestampId == this.timestampId &&
          other.latitude == this.latitude &&
          other.longitude == this.longitude &&
          other.accuracy == this.accuracy &&
          other.altitude == this.altitude &&
          other.altitudeAccuracy == this.altitudeAccuracy &&
          other.heading == this.heading &&
          other.headingAccuracy == this.headingAccuracy &&
          other.speed == this.speed &&
          other.speedAccuracy == this.speedAccuracy &&
          other.timestamp == this.timestamp &&
          other.isMocked == this.isMocked &&
          other.syncStatus == this.syncStatus &&
          other.createdAt == this.createdAt &&
          other.syncedAt == this.syncedAt);
}

class TimestampPositionCompanion
    extends UpdateCompanion<TimestampPositionData> {
  final Value<int> id;
  final Value<int?> serverId;
  final Value<int> timestampId;
  final Value<double> latitude;
  final Value<double> longitude;
  final Value<double?> accuracy;
  final Value<double?> altitude;
  final Value<double?> altitudeAccuracy;
  final Value<double?> heading;
  final Value<double?> headingAccuracy;
  final Value<double?> speed;
  final Value<double?> speedAccuracy;
  final Value<DateTime> timestamp;
  final Value<bool> isMocked;
  final Value<String> syncStatus;
  final Value<DateTime> createdAt;
  final Value<DateTime?> syncedAt;
  const TimestampPositionCompanion({
    this.id = const Value.absent(),
    this.serverId = const Value.absent(),
    this.timestampId = const Value.absent(),
    this.latitude = const Value.absent(),
    this.longitude = const Value.absent(),
    this.accuracy = const Value.absent(),
    this.altitude = const Value.absent(),
    this.altitudeAccuracy = const Value.absent(),
    this.heading = const Value.absent(),
    this.headingAccuracy = const Value.absent(),
    this.speed = const Value.absent(),
    this.speedAccuracy = const Value.absent(),
    this.timestamp = const Value.absent(),
    this.isMocked = const Value.absent(),
    this.syncStatus = const Value.absent(),
    this.createdAt = const Value.absent(),
    this.syncedAt = const Value.absent(),
  });
  TimestampPositionCompanion.insert({
    this.id = const Value.absent(),
    this.serverId = const Value.absent(),
    required int timestampId,
    required double latitude,
    required double longitude,
    this.accuracy = const Value.absent(),
    this.altitude = const Value.absent(),
    this.altitudeAccuracy = const Value.absent(),
    this.heading = const Value.absent(),
    this.headingAccuracy = const Value.absent(),
    this.speed = const Value.absent(),
    this.speedAccuracy = const Value.absent(),
    required DateTime timestamp,
    this.isMocked = const Value.absent(),
    this.syncStatus = const Value.absent(),
    this.createdAt = const Value.absent(),
    this.syncedAt = const Value.absent(),
  })  : timestampId = Value(timestampId),
        latitude = Value(latitude),
        longitude = Value(longitude),
        timestamp = Value(timestamp);
  static Insertable<TimestampPositionData> custom({
    Expression<int>? id,
    Expression<int>? serverId,
    Expression<int>? timestampId,
    Expression<double>? latitude,
    Expression<double>? longitude,
    Expression<double>? accuracy,
    Expression<double>? altitude,
    Expression<double>? altitudeAccuracy,
    Expression<double>? heading,
    Expression<double>? headingAccuracy,
    Expression<double>? speed,
    Expression<double>? speedAccuracy,
    Expression<DateTime>? timestamp,
    Expression<bool>? isMocked,
    Expression<String>? syncStatus,
    Expression<DateTime>? createdAt,
    Expression<DateTime>? syncedAt,
  }) {
    return RawValuesInsertable({
      if (id != null) 'id': id,
      if (serverId != null) 'server_id': serverId,
      if (timestampId != null) 'timestamp_id': timestampId,
      if (latitude != null) 'latitude': latitude,
      if (longitude != null) 'longitude': longitude,
      if (accuracy != null) 'accuracy': accuracy,
      if (altitude != null) 'altitude': altitude,
      if (altitudeAccuracy != null) 'altitude_accuracy': altitudeAccuracy,
      if (heading != null) 'heading': heading,
      if (headingAccuracy != null) 'heading_accuracy': headingAccuracy,
      if (speed != null) 'speed': speed,
      if (speedAccuracy != null) 'speed_accuracy': speedAccuracy,
      if (timestamp != null) 'timestamp': timestamp,
      if (isMocked != null) 'is_mocked': isMocked,
      if (syncStatus != null) 'sync_status': syncStatus,
      if (createdAt != null) 'created_at': createdAt,
      if (syncedAt != null) 'synced_at': syncedAt,
    });
  }

  TimestampPositionCompanion copyWith(
      {Value<int>? id,
      Value<int?>? serverId,
      Value<int>? timestampId,
      Value<double>? latitude,
      Value<double>? longitude,
      Value<double?>? accuracy,
      Value<double?>? altitude,
      Value<double?>? altitudeAccuracy,
      Value<double?>? heading,
      Value<double?>? headingAccuracy,
      Value<double?>? speed,
      Value<double?>? speedAccuracy,
      Value<DateTime>? timestamp,
      Value<bool>? isMocked,
      Value<String>? syncStatus,
      Value<DateTime>? createdAt,
      Value<DateTime?>? syncedAt}) {
    return TimestampPositionCompanion(
      id: id ?? this.id,
      serverId: serverId ?? this.serverId,
      timestampId: timestampId ?? this.timestampId,
      latitude: latitude ?? this.latitude,
      longitude: longitude ?? this.longitude,
      accuracy: accuracy ?? this.accuracy,
      altitude: altitude ?? this.altitude,
      altitudeAccuracy: altitudeAccuracy ?? this.altitudeAccuracy,
      heading: heading ?? this.heading,
      headingAccuracy: headingAccuracy ?? this.headingAccuracy,
      speed: speed ?? this.speed,
      speedAccuracy: speedAccuracy ?? this.speedAccuracy,
      timestamp: timestamp ?? this.timestamp,
      isMocked: isMocked ?? this.isMocked,
      syncStatus: syncStatus ?? this.syncStatus,
      createdAt: createdAt ?? this.createdAt,
      syncedAt: syncedAt ?? this.syncedAt,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (id.present) {
      map['id'] = Variable<int>(id.value);
    }
    if (serverId.present) {
      map['server_id'] = Variable<int>(serverId.value);
    }
    if (timestampId.present) {
      map['timestamp_id'] = Variable<int>(timestampId.value);
    }
    if (latitude.present) {
      map['latitude'] = Variable<double>(latitude.value);
    }
    if (longitude.present) {
      map['longitude'] = Variable<double>(longitude.value);
    }
    if (accuracy.present) {
      map['accuracy'] = Variable<double>(accuracy.value);
    }
    if (altitude.present) {
      map['altitude'] = Variable<double>(altitude.value);
    }
    if (altitudeAccuracy.present) {
      map['altitude_accuracy'] = Variable<double>(altitudeAccuracy.value);
    }
    if (heading.present) {
      map['heading'] = Variable<double>(heading.value);
    }
    if (headingAccuracy.present) {
      map['heading_accuracy'] = Variable<double>(headingAccuracy.value);
    }
    if (speed.present) {
      map['speed'] = Variable<double>(speed.value);
    }
    if (speedAccuracy.present) {
      map['speed_accuracy'] = Variable<double>(speedAccuracy.value);
    }
    if (timestamp.present) {
      map['timestamp'] = Variable<DateTime>(timestamp.value);
    }
    if (isMocked.present) {
      map['is_mocked'] = Variable<bool>(isMocked.value);
    }
    if (syncStatus.present) {
      map['sync_status'] = Variable<String>(syncStatus.value);
    }
    if (createdAt.present) {
      map['created_at'] = Variable<DateTime>(createdAt.value);
    }
    if (syncedAt.present) {
      map['synced_at'] = Variable<DateTime>(syncedAt.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('TimestampPositionCompanion(')
          ..write('id: $id, ')
          ..write('serverId: $serverId, ')
          ..write('timestampId: $timestampId, ')
          ..write('latitude: $latitude, ')
          ..write('longitude: $longitude, ')
          ..write('accuracy: $accuracy, ')
          ..write('altitude: $altitude, ')
          ..write('altitudeAccuracy: $altitudeAccuracy, ')
          ..write('heading: $heading, ')
          ..write('headingAccuracy: $headingAccuracy, ')
          ..write('speed: $speed, ')
          ..write('speedAccuracy: $speedAccuracy, ')
          ..write('timestamp: $timestamp, ')
          ..write('isMocked: $isMocked, ')
          ..write('syncStatus: $syncStatus, ')
          ..write('createdAt: $createdAt, ')
          ..write('syncedAt: $syncedAt')
          ..write(')'))
        .toString();
  }
}

class $TimestampErrorLogTable extends TimestampErrorLog
    with TableInfo<$TimestampErrorLogTable, TimestampErrorLogData> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $TimestampErrorLogTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _idMeta = const VerificationMeta('id');
  @override
  late final GeneratedColumn<int> id = GeneratedColumn<int>(
      'id', aliasedName, false,
      hasAutoIncrement: true,
      type: DriftSqlType.int,
      requiredDuringInsert: false,
      defaultConstraints:
          GeneratedColumn.constraintIsAlways('PRIMARY KEY AUTOINCREMENT'));
  static const VerificationMeta _timestampIdMeta =
      const VerificationMeta('timestampId');
  @override
  late final GeneratedColumn<int> timestampId = GeneratedColumn<int>(
      'timestamp_id', aliasedName, false,
      type: DriftSqlType.int,
      requiredDuringInsert: true,
      defaultConstraints: GeneratedColumn.constraintIsAlways(
          'REFERENCES timestamp_sync (id) ON DELETE CASCADE'));
  static const VerificationMeta _operationMeta =
      const VerificationMeta('operation');
  @override
  late final GeneratedColumn<String> operation = GeneratedColumn<String>(
      'operation', aliasedName, false,
      type: DriftSqlType.string, requiredDuringInsert: true);
  static const VerificationMeta _errorMessageMeta =
      const VerificationMeta('errorMessage');
  @override
  late final GeneratedColumn<String> errorMessage = GeneratedColumn<String>(
      'error_message', aliasedName, true,
      type: DriftSqlType.string, requiredDuringInsert: false);
  static const VerificationMeta _errorCodeMeta =
      const VerificationMeta('errorCode');
  @override
  late final GeneratedColumn<String> errorCode = GeneratedColumn<String>(
      'error_code', aliasedName, true,
      type: DriftSqlType.string, requiredDuringInsert: false);
  static const VerificationMeta _retryCountMeta =
      const VerificationMeta('retryCount');
  @override
  late final GeneratedColumn<int> retryCount = GeneratedColumn<int>(
      'retry_count', aliasedName, false,
      type: DriftSqlType.int,
      requiredDuringInsert: false,
      defaultValue: const Constant(0));
  static const VerificationMeta _deviceIdMeta =
      const VerificationMeta('deviceId');
  @override
  late final GeneratedColumn<String> deviceId = GeneratedColumn<String>(
      'device_id', aliasedName, true,
      type: DriftSqlType.string, requiredDuringInsert: false);
  static const VerificationMeta _appVersionMeta =
      const VerificationMeta('appVersion');
  @override
  late final GeneratedColumn<String> appVersion = GeneratedColumn<String>(
      'app_version', aliasedName, true,
      type: DriftSqlType.string, requiredDuringInsert: false);
  static const VerificationMeta _buildNumberMeta =
      const VerificationMeta('buildNumber');
  @override
  late final GeneratedColumn<String> buildNumber = GeneratedColumn<String>(
      'build_number', aliasedName, true,
      type: DriftSqlType.string, requiredDuringInsert: false);
  static const VerificationMeta _timestampMeta =
      const VerificationMeta('timestamp');
  @override
  late final GeneratedColumn<DateTime> timestamp = GeneratedColumn<DateTime>(
      'timestamp', aliasedName, false,
      type: DriftSqlType.dateTime,
      requiredDuringInsert: false,
      defaultValue: currentDateAndTime);
  static const VerificationMeta _syncStatusMeta =
      const VerificationMeta('syncStatus');
  @override
  late final GeneratedColumn<String> syncStatus = GeneratedColumn<String>(
      'sync_status', aliasedName, false,
      type: DriftSqlType.string,
      requiredDuringInsert: false,
      defaultValue: const Constant('pending'));
  static const VerificationMeta _syncedAtMeta =
      const VerificationMeta('syncedAt');
  @override
  late final GeneratedColumn<DateTime> syncedAt = GeneratedColumn<DateTime>(
      'synced_at', aliasedName, true,
      type: DriftSqlType.dateTime, requiredDuringInsert: false);
  @override
  List<GeneratedColumn> get $columns => [
        id,
        timestampId,
        operation,
        errorMessage,
        errorCode,
        retryCount,
        deviceId,
        appVersion,
        buildNumber,
        timestamp,
        syncStatus,
        syncedAt
      ];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'timestamp_error_log';
  @override
  VerificationContext validateIntegrity(
      Insertable<TimestampErrorLogData> instance,
      {bool isInserting = false}) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('id')) {
      context.handle(_idMeta, id.isAcceptableOrUnknown(data['id']!, _idMeta));
    }
    if (data.containsKey('timestamp_id')) {
      context.handle(
          _timestampIdMeta,
          timestampId.isAcceptableOrUnknown(
              data['timestamp_id']!, _timestampIdMeta));
    } else if (isInserting) {
      context.missing(_timestampIdMeta);
    }
    if (data.containsKey('operation')) {
      context.handle(_operationMeta,
          operation.isAcceptableOrUnknown(data['operation']!, _operationMeta));
    } else if (isInserting) {
      context.missing(_operationMeta);
    }
    if (data.containsKey('error_message')) {
      context.handle(
          _errorMessageMeta,
          errorMessage.isAcceptableOrUnknown(
              data['error_message']!, _errorMessageMeta));
    }
    if (data.containsKey('error_code')) {
      context.handle(_errorCodeMeta,
          errorCode.isAcceptableOrUnknown(data['error_code']!, _errorCodeMeta));
    }
    if (data.containsKey('retry_count')) {
      context.handle(
          _retryCountMeta,
          retryCount.isAcceptableOrUnknown(
              data['retry_count']!, _retryCountMeta));
    }
    if (data.containsKey('device_id')) {
      context.handle(_deviceIdMeta,
          deviceId.isAcceptableOrUnknown(data['device_id']!, _deviceIdMeta));
    }
    if (data.containsKey('app_version')) {
      context.handle(
          _appVersionMeta,
          appVersion.isAcceptableOrUnknown(
              data['app_version']!, _appVersionMeta));
    }
    if (data.containsKey('build_number')) {
      context.handle(
          _buildNumberMeta,
          buildNumber.isAcceptableOrUnknown(
              data['build_number']!, _buildNumberMeta));
    }
    if (data.containsKey('timestamp')) {
      context.handle(_timestampMeta,
          timestamp.isAcceptableOrUnknown(data['timestamp']!, _timestampMeta));
    }
    if (data.containsKey('sync_status')) {
      context.handle(
          _syncStatusMeta,
          syncStatus.isAcceptableOrUnknown(
              data['sync_status']!, _syncStatusMeta));
    }
    if (data.containsKey('synced_at')) {
      context.handle(_syncedAtMeta,
          syncedAt.isAcceptableOrUnknown(data['synced_at']!, _syncedAtMeta));
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {id};
  @override
  TimestampErrorLogData map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return TimestampErrorLogData(
      id: attachedDatabase.typeMapping
          .read(DriftSqlType.int, data['${effectivePrefix}id'])!,
      timestampId: attachedDatabase.typeMapping
          .read(DriftSqlType.int, data['${effectivePrefix}timestamp_id'])!,
      operation: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}operation'])!,
      errorMessage: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}error_message']),
      errorCode: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}error_code']),
      retryCount: attachedDatabase.typeMapping
          .read(DriftSqlType.int, data['${effectivePrefix}retry_count'])!,
      deviceId: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}device_id']),
      appVersion: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}app_version']),
      buildNumber: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}build_number']),
      timestamp: attachedDatabase.typeMapping
          .read(DriftSqlType.dateTime, data['${effectivePrefix}timestamp'])!,
      syncStatus: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}sync_status'])!,
      syncedAt: attachedDatabase.typeMapping
          .read(DriftSqlType.dateTime, data['${effectivePrefix}synced_at']),
    );
  }

  @override
  $TimestampErrorLogTable createAlias(String alias) {
    return $TimestampErrorLogTable(attachedDatabase, alias);
  }
}

class TimestampErrorLogData extends DataClass
    implements Insertable<TimestampErrorLogData> {
  final int id;
  final int timestampId;
  final String operation;
  final String? errorMessage;
  final String? errorCode;
  final int retryCount;
  final String? deviceId;
  final String? appVersion;
  final String? buildNumber;
  final DateTime timestamp;
  final String syncStatus;
  final DateTime? syncedAt;
  const TimestampErrorLogData(
      {required this.id,
      required this.timestampId,
      required this.operation,
      this.errorMessage,
      this.errorCode,
      required this.retryCount,
      this.deviceId,
      this.appVersion,
      this.buildNumber,
      required this.timestamp,
      required this.syncStatus,
      this.syncedAt});
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['id'] = Variable<int>(id);
    map['timestamp_id'] = Variable<int>(timestampId);
    map['operation'] = Variable<String>(operation);
    if (!nullToAbsent || errorMessage != null) {
      map['error_message'] = Variable<String>(errorMessage);
    }
    if (!nullToAbsent || errorCode != null) {
      map['error_code'] = Variable<String>(errorCode);
    }
    map['retry_count'] = Variable<int>(retryCount);
    if (!nullToAbsent || deviceId != null) {
      map['device_id'] = Variable<String>(deviceId);
    }
    if (!nullToAbsent || appVersion != null) {
      map['app_version'] = Variable<String>(appVersion);
    }
    if (!nullToAbsent || buildNumber != null) {
      map['build_number'] = Variable<String>(buildNumber);
    }
    map['timestamp'] = Variable<DateTime>(timestamp);
    map['sync_status'] = Variable<String>(syncStatus);
    if (!nullToAbsent || syncedAt != null) {
      map['synced_at'] = Variable<DateTime>(syncedAt);
    }
    return map;
  }

  TimestampErrorLogCompanion toCompanion(bool nullToAbsent) {
    return TimestampErrorLogCompanion(
      id: Value(id),
      timestampId: Value(timestampId),
      operation: Value(operation),
      errorMessage: errorMessage == null && nullToAbsent
          ? const Value.absent()
          : Value(errorMessage),
      errorCode: errorCode == null && nullToAbsent
          ? const Value.absent()
          : Value(errorCode),
      retryCount: Value(retryCount),
      deviceId: deviceId == null && nullToAbsent
          ? const Value.absent()
          : Value(deviceId),
      appVersion: appVersion == null && nullToAbsent
          ? const Value.absent()
          : Value(appVersion),
      buildNumber: buildNumber == null && nullToAbsent
          ? const Value.absent()
          : Value(buildNumber),
      timestamp: Value(timestamp),
      syncStatus: Value(syncStatus),
      syncedAt: syncedAt == null && nullToAbsent
          ? const Value.absent()
          : Value(syncedAt),
    );
  }

  factory TimestampErrorLogData.fromJson(Map<String, dynamic> json,
      {ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return TimestampErrorLogData(
      id: serializer.fromJson<int>(json['id']),
      timestampId: serializer.fromJson<int>(json['timestampId']),
      operation: serializer.fromJson<String>(json['operation']),
      errorMessage: serializer.fromJson<String?>(json['errorMessage']),
      errorCode: serializer.fromJson<String?>(json['errorCode']),
      retryCount: serializer.fromJson<int>(json['retryCount']),
      deviceId: serializer.fromJson<String?>(json['deviceId']),
      appVersion: serializer.fromJson<String?>(json['appVersion']),
      buildNumber: serializer.fromJson<String?>(json['buildNumber']),
      timestamp: serializer.fromJson<DateTime>(json['timestamp']),
      syncStatus: serializer.fromJson<String>(json['syncStatus']),
      syncedAt: serializer.fromJson<DateTime?>(json['syncedAt']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'id': serializer.toJson<int>(id),
      'timestampId': serializer.toJson<int>(timestampId),
      'operation': serializer.toJson<String>(operation),
      'errorMessage': serializer.toJson<String?>(errorMessage),
      'errorCode': serializer.toJson<String?>(errorCode),
      'retryCount': serializer.toJson<int>(retryCount),
      'deviceId': serializer.toJson<String?>(deviceId),
      'appVersion': serializer.toJson<String?>(appVersion),
      'buildNumber': serializer.toJson<String?>(buildNumber),
      'timestamp': serializer.toJson<DateTime>(timestamp),
      'syncStatus': serializer.toJson<String>(syncStatus),
      'syncedAt': serializer.toJson<DateTime?>(syncedAt),
    };
  }

  TimestampErrorLogData copyWith(
          {int? id,
          int? timestampId,
          String? operation,
          Value<String?> errorMessage = const Value.absent(),
          Value<String?> errorCode = const Value.absent(),
          int? retryCount,
          Value<String?> deviceId = const Value.absent(),
          Value<String?> appVersion = const Value.absent(),
          Value<String?> buildNumber = const Value.absent(),
          DateTime? timestamp,
          String? syncStatus,
          Value<DateTime?> syncedAt = const Value.absent()}) =>
      TimestampErrorLogData(
        id: id ?? this.id,
        timestampId: timestampId ?? this.timestampId,
        operation: operation ?? this.operation,
        errorMessage:
            errorMessage.present ? errorMessage.value : this.errorMessage,
        errorCode: errorCode.present ? errorCode.value : this.errorCode,
        retryCount: retryCount ?? this.retryCount,
        deviceId: deviceId.present ? deviceId.value : this.deviceId,
        appVersion: appVersion.present ? appVersion.value : this.appVersion,
        buildNumber: buildNumber.present ? buildNumber.value : this.buildNumber,
        timestamp: timestamp ?? this.timestamp,
        syncStatus: syncStatus ?? this.syncStatus,
        syncedAt: syncedAt.present ? syncedAt.value : this.syncedAt,
      );
  TimestampErrorLogData copyWithCompanion(TimestampErrorLogCompanion data) {
    return TimestampErrorLogData(
      id: data.id.present ? data.id.value : this.id,
      timestampId:
          data.timestampId.present ? data.timestampId.value : this.timestampId,
      operation: data.operation.present ? data.operation.value : this.operation,
      errorMessage: data.errorMessage.present
          ? data.errorMessage.value
          : this.errorMessage,
      errorCode: data.errorCode.present ? data.errorCode.value : this.errorCode,
      retryCount:
          data.retryCount.present ? data.retryCount.value : this.retryCount,
      deviceId: data.deviceId.present ? data.deviceId.value : this.deviceId,
      appVersion:
          data.appVersion.present ? data.appVersion.value : this.appVersion,
      buildNumber:
          data.buildNumber.present ? data.buildNumber.value : this.buildNumber,
      timestamp: data.timestamp.present ? data.timestamp.value : this.timestamp,
      syncStatus:
          data.syncStatus.present ? data.syncStatus.value : this.syncStatus,
      syncedAt: data.syncedAt.present ? data.syncedAt.value : this.syncedAt,
    );
  }

  @override
  String toString() {
    return (StringBuffer('TimestampErrorLogData(')
          ..write('id: $id, ')
          ..write('timestampId: $timestampId, ')
          ..write('operation: $operation, ')
          ..write('errorMessage: $errorMessage, ')
          ..write('errorCode: $errorCode, ')
          ..write('retryCount: $retryCount, ')
          ..write('deviceId: $deviceId, ')
          ..write('appVersion: $appVersion, ')
          ..write('buildNumber: $buildNumber, ')
          ..write('timestamp: $timestamp, ')
          ..write('syncStatus: $syncStatus, ')
          ..write('syncedAt: $syncedAt')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(
      id,
      timestampId,
      operation,
      errorMessage,
      errorCode,
      retryCount,
      deviceId,
      appVersion,
      buildNumber,
      timestamp,
      syncStatus,
      syncedAt);
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is TimestampErrorLogData &&
          other.id == this.id &&
          other.timestampId == this.timestampId &&
          other.operation == this.operation &&
          other.errorMessage == this.errorMessage &&
          other.errorCode == this.errorCode &&
          other.retryCount == this.retryCount &&
          other.deviceId == this.deviceId &&
          other.appVersion == this.appVersion &&
          other.buildNumber == this.buildNumber &&
          other.timestamp == this.timestamp &&
          other.syncStatus == this.syncStatus &&
          other.syncedAt == this.syncedAt);
}

class TimestampErrorLogCompanion
    extends UpdateCompanion<TimestampErrorLogData> {
  final Value<int> id;
  final Value<int> timestampId;
  final Value<String> operation;
  final Value<String?> errorMessage;
  final Value<String?> errorCode;
  final Value<int> retryCount;
  final Value<String?> deviceId;
  final Value<String?> appVersion;
  final Value<String?> buildNumber;
  final Value<DateTime> timestamp;
  final Value<String> syncStatus;
  final Value<DateTime?> syncedAt;
  const TimestampErrorLogCompanion({
    this.id = const Value.absent(),
    this.timestampId = const Value.absent(),
    this.operation = const Value.absent(),
    this.errorMessage = const Value.absent(),
    this.errorCode = const Value.absent(),
    this.retryCount = const Value.absent(),
    this.deviceId = const Value.absent(),
    this.appVersion = const Value.absent(),
    this.buildNumber = const Value.absent(),
    this.timestamp = const Value.absent(),
    this.syncStatus = const Value.absent(),
    this.syncedAt = const Value.absent(),
  });
  TimestampErrorLogCompanion.insert({
    this.id = const Value.absent(),
    required int timestampId,
    required String operation,
    this.errorMessage = const Value.absent(),
    this.errorCode = const Value.absent(),
    this.retryCount = const Value.absent(),
    this.deviceId = const Value.absent(),
    this.appVersion = const Value.absent(),
    this.buildNumber = const Value.absent(),
    this.timestamp = const Value.absent(),
    this.syncStatus = const Value.absent(),
    this.syncedAt = const Value.absent(),
  })  : timestampId = Value(timestampId),
        operation = Value(operation);
  static Insertable<TimestampErrorLogData> custom({
    Expression<int>? id,
    Expression<int>? timestampId,
    Expression<String>? operation,
    Expression<String>? errorMessage,
    Expression<String>? errorCode,
    Expression<int>? retryCount,
    Expression<String>? deviceId,
    Expression<String>? appVersion,
    Expression<String>? buildNumber,
    Expression<DateTime>? timestamp,
    Expression<String>? syncStatus,
    Expression<DateTime>? syncedAt,
  }) {
    return RawValuesInsertable({
      if (id != null) 'id': id,
      if (timestampId != null) 'timestamp_id': timestampId,
      if (operation != null) 'operation': operation,
      if (errorMessage != null) 'error_message': errorMessage,
      if (errorCode != null) 'error_code': errorCode,
      if (retryCount != null) 'retry_count': retryCount,
      if (deviceId != null) 'device_id': deviceId,
      if (appVersion != null) 'app_version': appVersion,
      if (buildNumber != null) 'build_number': buildNumber,
      if (timestamp != null) 'timestamp': timestamp,
      if (syncStatus != null) 'sync_status': syncStatus,
      if (syncedAt != null) 'synced_at': syncedAt,
    });
  }

  TimestampErrorLogCompanion copyWith(
      {Value<int>? id,
      Value<int>? timestampId,
      Value<String>? operation,
      Value<String?>? errorMessage,
      Value<String?>? errorCode,
      Value<int>? retryCount,
      Value<String?>? deviceId,
      Value<String?>? appVersion,
      Value<String?>? buildNumber,
      Value<DateTime>? timestamp,
      Value<String>? syncStatus,
      Value<DateTime?>? syncedAt}) {
    return TimestampErrorLogCompanion(
      id: id ?? this.id,
      timestampId: timestampId ?? this.timestampId,
      operation: operation ?? this.operation,
      errorMessage: errorMessage ?? this.errorMessage,
      errorCode: errorCode ?? this.errorCode,
      retryCount: retryCount ?? this.retryCount,
      deviceId: deviceId ?? this.deviceId,
      appVersion: appVersion ?? this.appVersion,
      buildNumber: buildNumber ?? this.buildNumber,
      timestamp: timestamp ?? this.timestamp,
      syncStatus: syncStatus ?? this.syncStatus,
      syncedAt: syncedAt ?? this.syncedAt,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (id.present) {
      map['id'] = Variable<int>(id.value);
    }
    if (timestampId.present) {
      map['timestamp_id'] = Variable<int>(timestampId.value);
    }
    if (operation.present) {
      map['operation'] = Variable<String>(operation.value);
    }
    if (errorMessage.present) {
      map['error_message'] = Variable<String>(errorMessage.value);
    }
    if (errorCode.present) {
      map['error_code'] = Variable<String>(errorCode.value);
    }
    if (retryCount.present) {
      map['retry_count'] = Variable<int>(retryCount.value);
    }
    if (deviceId.present) {
      map['device_id'] = Variable<String>(deviceId.value);
    }
    if (appVersion.present) {
      map['app_version'] = Variable<String>(appVersion.value);
    }
    if (buildNumber.present) {
      map['build_number'] = Variable<String>(buildNumber.value);
    }
    if (timestamp.present) {
      map['timestamp'] = Variable<DateTime>(timestamp.value);
    }
    if (syncStatus.present) {
      map['sync_status'] = Variable<String>(syncStatus.value);
    }
    if (syncedAt.present) {
      map['synced_at'] = Variable<DateTime>(syncedAt.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('TimestampErrorLogCompanion(')
          ..write('id: $id, ')
          ..write('timestampId: $timestampId, ')
          ..write('operation: $operation, ')
          ..write('errorMessage: $errorMessage, ')
          ..write('errorCode: $errorCode, ')
          ..write('retryCount: $retryCount, ')
          ..write('deviceId: $deviceId, ')
          ..write('appVersion: $appVersion, ')
          ..write('buildNumber: $buildNumber, ')
          ..write('timestamp: $timestamp, ')
          ..write('syncStatus: $syncStatus, ')
          ..write('syncedAt: $syncedAt')
          ..write(')'))
        .toString();
  }
}

class $LogsTableTable extends LogsTable
    with TableInfo<$LogsTableTable, LogEntryData> {
  @override
  final GeneratedDatabase attachedDatabase;
  final String? _alias;
  $LogsTableTable(this.attachedDatabase, [this._alias]);
  static const VerificationMeta _idMeta = const VerificationMeta('id');
  @override
  late final GeneratedColumn<int> id = GeneratedColumn<int>(
      'id', aliasedName, false,
      hasAutoIncrement: true,
      type: DriftSqlType.int,
      requiredDuringInsert: false,
      defaultConstraints:
          GeneratedColumn.constraintIsAlways('PRIMARY KEY AUTOINCREMENT'));
  static const VerificationMeta _messageMeta =
      const VerificationMeta('message');
  @override
  late final GeneratedColumn<String> message = GeneratedColumn<String>(
      'message', aliasedName, false,
      type: DriftSqlType.string, requiredDuringInsert: true);
  static const VerificationMeta _levelMeta = const VerificationMeta('level');
  @override
  late final GeneratedColumn<String> level = GeneratedColumn<String>(
      'level', aliasedName, false,
      type: DriftSqlType.string, requiredDuringInsert: true);
  static const VerificationMeta _timestampMeta =
      const VerificationMeta('timestamp');
  @override
  late final GeneratedColumn<DateTime> timestamp = GeneratedColumn<DateTime>(
      'timestamp', aliasedName, false,
      type: DriftSqlType.dateTime, requiredDuringInsert: true);
  static const VerificationMeta _errorMeta = const VerificationMeta('error');
  @override
  late final GeneratedColumn<String> error = GeneratedColumn<String>(
      'error', aliasedName, true,
      type: DriftSqlType.string, requiredDuringInsert: false);
  static const VerificationMeta _stackTraceMeta =
      const VerificationMeta('stackTrace');
  @override
  late final GeneratedColumn<String> stackTrace = GeneratedColumn<String>(
      'stack_trace', aliasedName, true,
      type: DriftSqlType.string, requiredDuringInsert: false);
  static const VerificationMeta _loggerNameMeta =
      const VerificationMeta('loggerName');
  @override
  late final GeneratedColumn<String> loggerName = GeneratedColumn<String>(
      'logger_name', aliasedName, true,
      type: DriftSqlType.string, requiredDuringInsert: false);
  static const VerificationMeta _categoryMeta =
      const VerificationMeta('category');
  @override
  late final GeneratedColumn<String> category = GeneratedColumn<String>(
      'category', aliasedName, true,
      type: DriftSqlType.string, requiredDuringInsert: false);
  static const VerificationMeta _originMeta = const VerificationMeta('origin');
  @override
  late final GeneratedColumn<String> origin = GeneratedColumn<String>(
      'origin', aliasedName, true,
      type: DriftSqlType.string, requiredDuringInsert: false);
  static const VerificationMeta _workerNameMeta =
      const VerificationMeta('workerName');
  @override
  late final GeneratedColumn<String> workerName = GeneratedColumn<String>(
      'worker_name', aliasedName, true,
      type: DriftSqlType.string, requiredDuringInsert: false);
  static const VerificationMeta _correlationIdMeta =
      const VerificationMeta('correlationId');
  @override
  late final GeneratedColumn<String> correlationId = GeneratedColumn<String>(
      'correlation_id', aliasedName, true,
      type: DriftSqlType.string, requiredDuringInsert: false);
  static const VerificationMeta _dataMeta = const VerificationMeta('data');
  @override
  late final GeneratedColumn<String> data = GeneratedColumn<String>(
      'data', aliasedName, true,
      type: DriftSqlType.string, requiredDuringInsert: false);
  @override
  List<GeneratedColumn> get $columns => [
        id,
        message,
        level,
        timestamp,
        error,
        stackTrace,
        loggerName,
        category,
        origin,
        workerName,
        correlationId,
        data
      ];
  @override
  String get aliasedName => _alias ?? actualTableName;
  @override
  String get actualTableName => $name;
  static const String $name = 'logs_table';
  @override
  VerificationContext validateIntegrity(Insertable<LogEntryData> instance,
      {bool isInserting = false}) {
    final context = VerificationContext();
    final data = instance.toColumns(true);
    if (data.containsKey('id')) {
      context.handle(_idMeta, id.isAcceptableOrUnknown(data['id']!, _idMeta));
    }
    if (data.containsKey('message')) {
      context.handle(_messageMeta,
          message.isAcceptableOrUnknown(data['message']!, _messageMeta));
    } else if (isInserting) {
      context.missing(_messageMeta);
    }
    if (data.containsKey('level')) {
      context.handle(
          _levelMeta, level.isAcceptableOrUnknown(data['level']!, _levelMeta));
    } else if (isInserting) {
      context.missing(_levelMeta);
    }
    if (data.containsKey('timestamp')) {
      context.handle(_timestampMeta,
          timestamp.isAcceptableOrUnknown(data['timestamp']!, _timestampMeta));
    } else if (isInserting) {
      context.missing(_timestampMeta);
    }
    if (data.containsKey('error')) {
      context.handle(
          _errorMeta, error.isAcceptableOrUnknown(data['error']!, _errorMeta));
    }
    if (data.containsKey('stack_trace')) {
      context.handle(
          _stackTraceMeta,
          stackTrace.isAcceptableOrUnknown(
              data['stack_trace']!, _stackTraceMeta));
    }
    if (data.containsKey('logger_name')) {
      context.handle(
          _loggerNameMeta,
          loggerName.isAcceptableOrUnknown(
              data['logger_name']!, _loggerNameMeta));
    }
    if (data.containsKey('category')) {
      context.handle(_categoryMeta,
          category.isAcceptableOrUnknown(data['category']!, _categoryMeta));
    }
    if (data.containsKey('origin')) {
      context.handle(_originMeta,
          origin.isAcceptableOrUnknown(data['origin']!, _originMeta));
    }
    if (data.containsKey('worker_name')) {
      context.handle(
          _workerNameMeta,
          workerName.isAcceptableOrUnknown(
              data['worker_name']!, _workerNameMeta));
    }
    if (data.containsKey('correlation_id')) {
      context.handle(
          _correlationIdMeta,
          correlationId.isAcceptableOrUnknown(
              data['correlation_id']!, _correlationIdMeta));
    }
    if (data.containsKey('data')) {
      context.handle(
          _dataMeta, this.data.isAcceptableOrUnknown(data['data']!, _dataMeta));
    }
    return context;
  }

  @override
  Set<GeneratedColumn> get $primaryKey => {id};
  @override
  LogEntryData map(Map<String, dynamic> data, {String? tablePrefix}) {
    final effectivePrefix = tablePrefix != null ? '$tablePrefix.' : '';
    return LogEntryData(
      id: attachedDatabase.typeMapping
          .read(DriftSqlType.int, data['${effectivePrefix}id'])!,
      message: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}message'])!,
      level: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}level'])!,
      timestamp: attachedDatabase.typeMapping
          .read(DriftSqlType.dateTime, data['${effectivePrefix}timestamp'])!,
      error: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}error']),
      stackTrace: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}stack_trace']),
      loggerName: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}logger_name']),
      category: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}category']),
      origin: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}origin']),
      workerName: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}worker_name']),
      correlationId: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}correlation_id']),
      data: attachedDatabase.typeMapping
          .read(DriftSqlType.string, data['${effectivePrefix}data']),
    );
  }

  @override
  $LogsTableTable createAlias(String alias) {
    return $LogsTableTable(attachedDatabase, alias);
  }
}

class LogEntryData extends DataClass implements Insertable<LogEntryData> {
  final int id;
  final String message;
  final String level;
  final DateTime timestamp;
  final String? error;
  final String? stackTrace;
  final String? loggerName;
  final String? category;
  final String? origin;
  final String? workerName;
  final String? correlationId;
  final String? data;
  const LogEntryData(
      {required this.id,
      required this.message,
      required this.level,
      required this.timestamp,
      this.error,
      this.stackTrace,
      this.loggerName,
      this.category,
      this.origin,
      this.workerName,
      this.correlationId,
      this.data});
  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    map['id'] = Variable<int>(id);
    map['message'] = Variable<String>(message);
    map['level'] = Variable<String>(level);
    map['timestamp'] = Variable<DateTime>(timestamp);
    if (!nullToAbsent || error != null) {
      map['error'] = Variable<String>(error);
    }
    if (!nullToAbsent || stackTrace != null) {
      map['stack_trace'] = Variable<String>(stackTrace);
    }
    if (!nullToAbsent || loggerName != null) {
      map['logger_name'] = Variable<String>(loggerName);
    }
    if (!nullToAbsent || category != null) {
      map['category'] = Variable<String>(category);
    }
    if (!nullToAbsent || origin != null) {
      map['origin'] = Variable<String>(origin);
    }
    if (!nullToAbsent || workerName != null) {
      map['worker_name'] = Variable<String>(workerName);
    }
    if (!nullToAbsent || correlationId != null) {
      map['correlation_id'] = Variable<String>(correlationId);
    }
    if (!nullToAbsent || data != null) {
      map['data'] = Variable<String>(data);
    }
    return map;
  }

  LogsTableCompanion toCompanion(bool nullToAbsent) {
    return LogsTableCompanion(
      id: Value(id),
      message: Value(message),
      level: Value(level),
      timestamp: Value(timestamp),
      error:
          error == null && nullToAbsent ? const Value.absent() : Value(error),
      stackTrace: stackTrace == null && nullToAbsent
          ? const Value.absent()
          : Value(stackTrace),
      loggerName: loggerName == null && nullToAbsent
          ? const Value.absent()
          : Value(loggerName),
      category: category == null && nullToAbsent
          ? const Value.absent()
          : Value(category),
      origin:
          origin == null && nullToAbsent ? const Value.absent() : Value(origin),
      workerName: workerName == null && nullToAbsent
          ? const Value.absent()
          : Value(workerName),
      correlationId: correlationId == null && nullToAbsent
          ? const Value.absent()
          : Value(correlationId),
      data: data == null && nullToAbsent ? const Value.absent() : Value(data),
    );
  }

  factory LogEntryData.fromJson(Map<String, dynamic> json,
      {ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return LogEntryData(
      id: serializer.fromJson<int>(json['id']),
      message: serializer.fromJson<String>(json['message']),
      level: serializer.fromJson<String>(json['level']),
      timestamp: serializer.fromJson<DateTime>(json['timestamp']),
      error: serializer.fromJson<String?>(json['error']),
      stackTrace: serializer.fromJson<String?>(json['stackTrace']),
      loggerName: serializer.fromJson<String?>(json['loggerName']),
      category: serializer.fromJson<String?>(json['category']),
      origin: serializer.fromJson<String?>(json['origin']),
      workerName: serializer.fromJson<String?>(json['workerName']),
      correlationId: serializer.fromJson<String?>(json['correlationId']),
      data: serializer.fromJson<String?>(json['data']),
    );
  }
  @override
  Map<String, dynamic> toJson({ValueSerializer? serializer}) {
    serializer ??= driftRuntimeOptions.defaultSerializer;
    return <String, dynamic>{
      'id': serializer.toJson<int>(id),
      'message': serializer.toJson<String>(message),
      'level': serializer.toJson<String>(level),
      'timestamp': serializer.toJson<DateTime>(timestamp),
      'error': serializer.toJson<String?>(error),
      'stackTrace': serializer.toJson<String?>(stackTrace),
      'loggerName': serializer.toJson<String?>(loggerName),
      'category': serializer.toJson<String?>(category),
      'origin': serializer.toJson<String?>(origin),
      'workerName': serializer.toJson<String?>(workerName),
      'correlationId': serializer.toJson<String?>(correlationId),
      'data': serializer.toJson<String?>(data),
    };
  }

  LogEntryData copyWith(
          {int? id,
          String? message,
          String? level,
          DateTime? timestamp,
          Value<String?> error = const Value.absent(),
          Value<String?> stackTrace = const Value.absent(),
          Value<String?> loggerName = const Value.absent(),
          Value<String?> category = const Value.absent(),
          Value<String?> origin = const Value.absent(),
          Value<String?> workerName = const Value.absent(),
          Value<String?> correlationId = const Value.absent(),
          Value<String?> data = const Value.absent()}) =>
      LogEntryData(
        id: id ?? this.id,
        message: message ?? this.message,
        level: level ?? this.level,
        timestamp: timestamp ?? this.timestamp,
        error: error.present ? error.value : this.error,
        stackTrace: stackTrace.present ? stackTrace.value : this.stackTrace,
        loggerName: loggerName.present ? loggerName.value : this.loggerName,
        category: category.present ? category.value : this.category,
        origin: origin.present ? origin.value : this.origin,
        workerName: workerName.present ? workerName.value : this.workerName,
        correlationId:
            correlationId.present ? correlationId.value : this.correlationId,
        data: data.present ? data.value : this.data,
      );
  LogEntryData copyWithCompanion(LogsTableCompanion data) {
    return LogEntryData(
      id: data.id.present ? data.id.value : this.id,
      message: data.message.present ? data.message.value : this.message,
      level: data.level.present ? data.level.value : this.level,
      timestamp: data.timestamp.present ? data.timestamp.value : this.timestamp,
      error: data.error.present ? data.error.value : this.error,
      stackTrace:
          data.stackTrace.present ? data.stackTrace.value : this.stackTrace,
      loggerName:
          data.loggerName.present ? data.loggerName.value : this.loggerName,
      category: data.category.present ? data.category.value : this.category,
      origin: data.origin.present ? data.origin.value : this.origin,
      workerName:
          data.workerName.present ? data.workerName.value : this.workerName,
      correlationId: data.correlationId.present
          ? data.correlationId.value
          : this.correlationId,
      data: data.data.present ? data.data.value : this.data,
    );
  }

  @override
  String toString() {
    return (StringBuffer('LogEntryData(')
          ..write('id: $id, ')
          ..write('message: $message, ')
          ..write('level: $level, ')
          ..write('timestamp: $timestamp, ')
          ..write('error: $error, ')
          ..write('stackTrace: $stackTrace, ')
          ..write('loggerName: $loggerName, ')
          ..write('category: $category, ')
          ..write('origin: $origin, ')
          ..write('workerName: $workerName, ')
          ..write('correlationId: $correlationId, ')
          ..write('data: $data')
          ..write(')'))
        .toString();
  }

  @override
  int get hashCode => Object.hash(
      id,
      message,
      level,
      timestamp,
      error,
      stackTrace,
      loggerName,
      category,
      origin,
      workerName,
      correlationId,
      data);
  @override
  bool operator ==(Object other) =>
      identical(this, other) ||
      (other is LogEntryData &&
          other.id == this.id &&
          other.message == this.message &&
          other.level == this.level &&
          other.timestamp == this.timestamp &&
          other.error == this.error &&
          other.stackTrace == this.stackTrace &&
          other.loggerName == this.loggerName &&
          other.category == this.category &&
          other.origin == this.origin &&
          other.workerName == this.workerName &&
          other.correlationId == this.correlationId &&
          other.data == this.data);
}

class LogsTableCompanion extends UpdateCompanion<LogEntryData> {
  final Value<int> id;
  final Value<String> message;
  final Value<String> level;
  final Value<DateTime> timestamp;
  final Value<String?> error;
  final Value<String?> stackTrace;
  final Value<String?> loggerName;
  final Value<String?> category;
  final Value<String?> origin;
  final Value<String?> workerName;
  final Value<String?> correlationId;
  final Value<String?> data;
  const LogsTableCompanion({
    this.id = const Value.absent(),
    this.message = const Value.absent(),
    this.level = const Value.absent(),
    this.timestamp = const Value.absent(),
    this.error = const Value.absent(),
    this.stackTrace = const Value.absent(),
    this.loggerName = const Value.absent(),
    this.category = const Value.absent(),
    this.origin = const Value.absent(),
    this.workerName = const Value.absent(),
    this.correlationId = const Value.absent(),
    this.data = const Value.absent(),
  });
  LogsTableCompanion.insert({
    this.id = const Value.absent(),
    required String message,
    required String level,
    required DateTime timestamp,
    this.error = const Value.absent(),
    this.stackTrace = const Value.absent(),
    this.loggerName = const Value.absent(),
    this.category = const Value.absent(),
    this.origin = const Value.absent(),
    this.workerName = const Value.absent(),
    this.correlationId = const Value.absent(),
    this.data = const Value.absent(),
  })  : message = Value(message),
        level = Value(level),
        timestamp = Value(timestamp);
  static Insertable<LogEntryData> custom({
    Expression<int>? id,
    Expression<String>? message,
    Expression<String>? level,
    Expression<DateTime>? timestamp,
    Expression<String>? error,
    Expression<String>? stackTrace,
    Expression<String>? loggerName,
    Expression<String>? category,
    Expression<String>? origin,
    Expression<String>? workerName,
    Expression<String>? correlationId,
    Expression<String>? data,
  }) {
    return RawValuesInsertable({
      if (id != null) 'id': id,
      if (message != null) 'message': message,
      if (level != null) 'level': level,
      if (timestamp != null) 'timestamp': timestamp,
      if (error != null) 'error': error,
      if (stackTrace != null) 'stack_trace': stackTrace,
      if (loggerName != null) 'logger_name': loggerName,
      if (category != null) 'category': category,
      if (origin != null) 'origin': origin,
      if (workerName != null) 'worker_name': workerName,
      if (correlationId != null) 'correlation_id': correlationId,
      if (data != null) 'data': data,
    });
  }

  LogsTableCompanion copyWith(
      {Value<int>? id,
      Value<String>? message,
      Value<String>? level,
      Value<DateTime>? timestamp,
      Value<String?>? error,
      Value<String?>? stackTrace,
      Value<String?>? loggerName,
      Value<String?>? category,
      Value<String?>? origin,
      Value<String?>? workerName,
      Value<String?>? correlationId,
      Value<String?>? data}) {
    return LogsTableCompanion(
      id: id ?? this.id,
      message: message ?? this.message,
      level: level ?? this.level,
      timestamp: timestamp ?? this.timestamp,
      error: error ?? this.error,
      stackTrace: stackTrace ?? this.stackTrace,
      loggerName: loggerName ?? this.loggerName,
      category: category ?? this.category,
      origin: origin ?? this.origin,
      workerName: workerName ?? this.workerName,
      correlationId: correlationId ?? this.correlationId,
      data: data ?? this.data,
    );
  }

  @override
  Map<String, Expression> toColumns(bool nullToAbsent) {
    final map = <String, Expression>{};
    if (id.present) {
      map['id'] = Variable<int>(id.value);
    }
    if (message.present) {
      map['message'] = Variable<String>(message.value);
    }
    if (level.present) {
      map['level'] = Variable<String>(level.value);
    }
    if (timestamp.present) {
      map['timestamp'] = Variable<DateTime>(timestamp.value);
    }
    if (error.present) {
      map['error'] = Variable<String>(error.value);
    }
    if (stackTrace.present) {
      map['stack_trace'] = Variable<String>(stackTrace.value);
    }
    if (loggerName.present) {
      map['logger_name'] = Variable<String>(loggerName.value);
    }
    if (category.present) {
      map['category'] = Variable<String>(category.value);
    }
    if (origin.present) {
      map['origin'] = Variable<String>(origin.value);
    }
    if (workerName.present) {
      map['worker_name'] = Variable<String>(workerName.value);
    }
    if (correlationId.present) {
      map['correlation_id'] = Variable<String>(correlationId.value);
    }
    if (data.present) {
      map['data'] = Variable<String>(data.value);
    }
    return map;
  }

  @override
  String toString() {
    return (StringBuffer('LogsTableCompanion(')
          ..write('id: $id, ')
          ..write('message: $message, ')
          ..write('level: $level, ')
          ..write('timestamp: $timestamp, ')
          ..write('error: $error, ')
          ..write('stackTrace: $stackTrace, ')
          ..write('loggerName: $loggerName, ')
          ..write('category: $category, ')
          ..write('origin: $origin, ')
          ..write('workerName: $workerName, ')
          ..write('correlationId: $correlationId, ')
          ..write('data: $data')
          ..write(')'))
        .toString();
  }
}

abstract class _$AppDatabase extends GeneratedDatabase {
  _$AppDatabase(QueryExecutor e) : super(e);
  $AppDatabaseManager get managers => $AppDatabaseManager(this);
  late final $SyncQueueTable syncQueue = $SyncQueueTable(this);
  late final $TimestampTypeTable timestampType = $TimestampTypeTable(this);
  late final $TimestampStatusTable timestampStatus =
      $TimestampStatusTable(this);
  late final $TimestampSyncTable timestampSync = $TimestampSyncTable(this);
  late final $TimestampJustificationTable timestampJustification =
      $TimestampJustificationTable(this);
  late final $TimestampPositionTable timestampPosition =
      $TimestampPositionTable(this);
  late final $TimestampErrorLogTable timestampErrorLog =
      $TimestampErrorLogTable(this);
  late final $LogsTableTable logsTable = $LogsTableTable(this);
  late final LogDao logDao = LogDao(this as AppDatabase);
  late final TimestampDaoImpl timestampDaoImpl =
      TimestampDaoImpl(this as AppDatabase);
  @override
  Iterable<TableInfo<Table, Object?>> get allTables =>
      allSchemaEntities.whereType<TableInfo<Table, Object?>>();
  @override
  List<DatabaseSchemaEntity> get allSchemaEntities => [
        syncQueue,
        timestampType,
        timestampStatus,
        timestampSync,
        timestampJustification,
        timestampPosition,
        timestampErrorLog,
        logsTable
      ];
  @override
  StreamQueryUpdateRules get streamUpdateRules => const StreamQueryUpdateRules(
        [
          WritePropagation(
            on: TableUpdateQuery.onTableName('timestamp_sync',
                limitUpdateKind: UpdateKind.delete),
            result: [
              TableUpdate('timestamp_justification_sync',
                  kind: UpdateKind.delete),
            ],
          ),
          WritePropagation(
            on: TableUpdateQuery.onTableName('timestamp_sync',
                limitUpdateKind: UpdateKind.delete),
            result: [
              TableUpdate('timestamp_position_sync', kind: UpdateKind.delete),
            ],
          ),
          WritePropagation(
            on: TableUpdateQuery.onTableName('timestamp_sync',
                limitUpdateKind: UpdateKind.delete),
            result: [
              TableUpdate('timestamp_error_log', kind: UpdateKind.delete),
            ],
          ),
        ],
      );
}

typedef $$SyncQueueTableCreateCompanionBuilder = SyncQueueCompanion Function({
  Value<int> id,
  required String url,
  required String method,
  Value<String?> body,
  Value<String?> headers,
  Value<String> status,
  Value<int> retryCount,
  Value<DateTime> createdAt,
  required String feature,
  Value<String?> error,
});
typedef $$SyncQueueTableUpdateCompanionBuilder = SyncQueueCompanion Function({
  Value<int> id,
  Value<String> url,
  Value<String> method,
  Value<String?> body,
  Value<String?> headers,
  Value<String> status,
  Value<int> retryCount,
  Value<DateTime> createdAt,
  Value<String> feature,
  Value<String?> error,
});

class $$SyncQueueTableFilterComposer
    extends Composer<_$AppDatabase, $SyncQueueTable> {
  $$SyncQueueTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<int> get id => $composableBuilder(
      column: $table.id, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get url => $composableBuilder(
      column: $table.url, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get method => $composableBuilder(
      column: $table.method, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get body => $composableBuilder(
      column: $table.body, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get headers => $composableBuilder(
      column: $table.headers, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get status => $composableBuilder(
      column: $table.status, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get retryCount => $composableBuilder(
      column: $table.retryCount, builder: (column) => ColumnFilters(column));

  ColumnFilters<DateTime> get createdAt => $composableBuilder(
      column: $table.createdAt, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get feature => $composableBuilder(
      column: $table.feature, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get error => $composableBuilder(
      column: $table.error, builder: (column) => ColumnFilters(column));
}

class $$SyncQueueTableOrderingComposer
    extends Composer<_$AppDatabase, $SyncQueueTable> {
  $$SyncQueueTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<int> get id => $composableBuilder(
      column: $table.id, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get url => $composableBuilder(
      column: $table.url, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get method => $composableBuilder(
      column: $table.method, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get body => $composableBuilder(
      column: $table.body, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get headers => $composableBuilder(
      column: $table.headers, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get status => $composableBuilder(
      column: $table.status, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get retryCount => $composableBuilder(
      column: $table.retryCount, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<DateTime> get createdAt => $composableBuilder(
      column: $table.createdAt, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get feature => $composableBuilder(
      column: $table.feature, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get error => $composableBuilder(
      column: $table.error, builder: (column) => ColumnOrderings(column));
}

class $$SyncQueueTableAnnotationComposer
    extends Composer<_$AppDatabase, $SyncQueueTable> {
  $$SyncQueueTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<int> get id =>
      $composableBuilder(column: $table.id, builder: (column) => column);

  GeneratedColumn<String> get url =>
      $composableBuilder(column: $table.url, builder: (column) => column);

  GeneratedColumn<String> get method =>
      $composableBuilder(column: $table.method, builder: (column) => column);

  GeneratedColumn<String> get body =>
      $composableBuilder(column: $table.body, builder: (column) => column);

  GeneratedColumn<String> get headers =>
      $composableBuilder(column: $table.headers, builder: (column) => column);

  GeneratedColumn<String> get status =>
      $composableBuilder(column: $table.status, builder: (column) => column);

  GeneratedColumn<int> get retryCount => $composableBuilder(
      column: $table.retryCount, builder: (column) => column);

  GeneratedColumn<DateTime> get createdAt =>
      $composableBuilder(column: $table.createdAt, builder: (column) => column);

  GeneratedColumn<String> get feature =>
      $composableBuilder(column: $table.feature, builder: (column) => column);

  GeneratedColumn<String> get error =>
      $composableBuilder(column: $table.error, builder: (column) => column);
}

class $$SyncQueueTableTableManager extends RootTableManager<
    _$AppDatabase,
    $SyncQueueTable,
    SyncQueueData,
    $$SyncQueueTableFilterComposer,
    $$SyncQueueTableOrderingComposer,
    $$SyncQueueTableAnnotationComposer,
    $$SyncQueueTableCreateCompanionBuilder,
    $$SyncQueueTableUpdateCompanionBuilder,
    (
      SyncQueueData,
      BaseReferences<_$AppDatabase, $SyncQueueTable, SyncQueueData>
    ),
    SyncQueueData,
    PrefetchHooks Function()> {
  $$SyncQueueTableTableManager(_$AppDatabase db, $SyncQueueTable table)
      : super(TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () =>
              $$SyncQueueTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () =>
              $$SyncQueueTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () =>
              $$SyncQueueTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback: ({
            Value<int> id = const Value.absent(),
            Value<String> url = const Value.absent(),
            Value<String> method = const Value.absent(),
            Value<String?> body = const Value.absent(),
            Value<String?> headers = const Value.absent(),
            Value<String> status = const Value.absent(),
            Value<int> retryCount = const Value.absent(),
            Value<DateTime> createdAt = const Value.absent(),
            Value<String> feature = const Value.absent(),
            Value<String?> error = const Value.absent(),
          }) =>
              SyncQueueCompanion(
            id: id,
            url: url,
            method: method,
            body: body,
            headers: headers,
            status: status,
            retryCount: retryCount,
            createdAt: createdAt,
            feature: feature,
            error: error,
          ),
          createCompanionCallback: ({
            Value<int> id = const Value.absent(),
            required String url,
            required String method,
            Value<String?> body = const Value.absent(),
            Value<String?> headers = const Value.absent(),
            Value<String> status = const Value.absent(),
            Value<int> retryCount = const Value.absent(),
            Value<DateTime> createdAt = const Value.absent(),
            required String feature,
            Value<String?> error = const Value.absent(),
          }) =>
              SyncQueueCompanion.insert(
            id: id,
            url: url,
            method: method,
            body: body,
            headers: headers,
            status: status,
            retryCount: retryCount,
            createdAt: createdAt,
            feature: feature,
            error: error,
          ),
          withReferenceMapper: (p0) => p0
              .map((e) => (e.readTable(table), BaseReferences(db, table, e)))
              .toList(),
          prefetchHooksCallback: null,
        ));
}

typedef $$SyncQueueTableProcessedTableManager = ProcessedTableManager<
    _$AppDatabase,
    $SyncQueueTable,
    SyncQueueData,
    $$SyncQueueTableFilterComposer,
    $$SyncQueueTableOrderingComposer,
    $$SyncQueueTableAnnotationComposer,
    $$SyncQueueTableCreateCompanionBuilder,
    $$SyncQueueTableUpdateCompanionBuilder,
    (
      SyncQueueData,
      BaseReferences<_$AppDatabase, $SyncQueueTable, SyncQueueData>
    ),
    SyncQueueData,
    PrefetchHooks Function()>;
typedef $$TimestampTypeTableCreateCompanionBuilder = TimestampTypeCompanion
    Function({
  Value<int> id,
  required String descrizione,
});
typedef $$TimestampTypeTableUpdateCompanionBuilder = TimestampTypeCompanion
    Function({
  Value<int> id,
  Value<String> descrizione,
});

class $$TimestampTypeTableFilterComposer
    extends Composer<_$AppDatabase, $TimestampTypeTable> {
  $$TimestampTypeTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<int> get id => $composableBuilder(
      column: $table.id, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get descrizione => $composableBuilder(
      column: $table.descrizione, builder: (column) => ColumnFilters(column));
}

class $$TimestampTypeTableOrderingComposer
    extends Composer<_$AppDatabase, $TimestampTypeTable> {
  $$TimestampTypeTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<int> get id => $composableBuilder(
      column: $table.id, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get descrizione => $composableBuilder(
      column: $table.descrizione, builder: (column) => ColumnOrderings(column));
}

class $$TimestampTypeTableAnnotationComposer
    extends Composer<_$AppDatabase, $TimestampTypeTable> {
  $$TimestampTypeTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<int> get id =>
      $composableBuilder(column: $table.id, builder: (column) => column);

  GeneratedColumn<String> get descrizione => $composableBuilder(
      column: $table.descrizione, builder: (column) => column);
}

class $$TimestampTypeTableTableManager extends RootTableManager<
    _$AppDatabase,
    $TimestampTypeTable,
    TimestampTypeData,
    $$TimestampTypeTableFilterComposer,
    $$TimestampTypeTableOrderingComposer,
    $$TimestampTypeTableAnnotationComposer,
    $$TimestampTypeTableCreateCompanionBuilder,
    $$TimestampTypeTableUpdateCompanionBuilder,
    (
      TimestampTypeData,
      BaseReferences<_$AppDatabase, $TimestampTypeTable, TimestampTypeData>
    ),
    TimestampTypeData,
    PrefetchHooks Function()> {
  $$TimestampTypeTableTableManager(_$AppDatabase db, $TimestampTypeTable table)
      : super(TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () =>
              $$TimestampTypeTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () =>
              $$TimestampTypeTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () =>
              $$TimestampTypeTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback: ({
            Value<int> id = const Value.absent(),
            Value<String> descrizione = const Value.absent(),
          }) =>
              TimestampTypeCompanion(
            id: id,
            descrizione: descrizione,
          ),
          createCompanionCallback: ({
            Value<int> id = const Value.absent(),
            required String descrizione,
          }) =>
              TimestampTypeCompanion.insert(
            id: id,
            descrizione: descrizione,
          ),
          withReferenceMapper: (p0) => p0
              .map((e) => (e.readTable(table), BaseReferences(db, table, e)))
              .toList(),
          prefetchHooksCallback: null,
        ));
}

typedef $$TimestampTypeTableProcessedTableManager = ProcessedTableManager<
    _$AppDatabase,
    $TimestampTypeTable,
    TimestampTypeData,
    $$TimestampTypeTableFilterComposer,
    $$TimestampTypeTableOrderingComposer,
    $$TimestampTypeTableAnnotationComposer,
    $$TimestampTypeTableCreateCompanionBuilder,
    $$TimestampTypeTableUpdateCompanionBuilder,
    (
      TimestampTypeData,
      BaseReferences<_$AppDatabase, $TimestampTypeTable, TimestampTypeData>
    ),
    TimestampTypeData,
    PrefetchHooks Function()>;
typedef $$TimestampStatusTableCreateCompanionBuilder = TimestampStatusCompanion
    Function({
  Value<int> id,
  required String descrizione,
});
typedef $$TimestampStatusTableUpdateCompanionBuilder = TimestampStatusCompanion
    Function({
  Value<int> id,
  Value<String> descrizione,
});

class $$TimestampStatusTableFilterComposer
    extends Composer<_$AppDatabase, $TimestampStatusTable> {
  $$TimestampStatusTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<int> get id => $composableBuilder(
      column: $table.id, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get descrizione => $composableBuilder(
      column: $table.descrizione, builder: (column) => ColumnFilters(column));
}

class $$TimestampStatusTableOrderingComposer
    extends Composer<_$AppDatabase, $TimestampStatusTable> {
  $$TimestampStatusTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<int> get id => $composableBuilder(
      column: $table.id, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get descrizione => $composableBuilder(
      column: $table.descrizione, builder: (column) => ColumnOrderings(column));
}

class $$TimestampStatusTableAnnotationComposer
    extends Composer<_$AppDatabase, $TimestampStatusTable> {
  $$TimestampStatusTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<int> get id =>
      $composableBuilder(column: $table.id, builder: (column) => column);

  GeneratedColumn<String> get descrizione => $composableBuilder(
      column: $table.descrizione, builder: (column) => column);
}

class $$TimestampStatusTableTableManager extends RootTableManager<
    _$AppDatabase,
    $TimestampStatusTable,
    TimestampStatusData,
    $$TimestampStatusTableFilterComposer,
    $$TimestampStatusTableOrderingComposer,
    $$TimestampStatusTableAnnotationComposer,
    $$TimestampStatusTableCreateCompanionBuilder,
    $$TimestampStatusTableUpdateCompanionBuilder,
    (
      TimestampStatusData,
      BaseReferences<_$AppDatabase, $TimestampStatusTable, TimestampStatusData>
    ),
    TimestampStatusData,
    PrefetchHooks Function()> {
  $$TimestampStatusTableTableManager(
      _$AppDatabase db, $TimestampStatusTable table)
      : super(TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () =>
              $$TimestampStatusTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () =>
              $$TimestampStatusTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () =>
              $$TimestampStatusTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback: ({
            Value<int> id = const Value.absent(),
            Value<String> descrizione = const Value.absent(),
          }) =>
              TimestampStatusCompanion(
            id: id,
            descrizione: descrizione,
          ),
          createCompanionCallback: ({
            Value<int> id = const Value.absent(),
            required String descrizione,
          }) =>
              TimestampStatusCompanion.insert(
            id: id,
            descrizione: descrizione,
          ),
          withReferenceMapper: (p0) => p0
              .map((e) => (e.readTable(table), BaseReferences(db, table, e)))
              .toList(),
          prefetchHooksCallback: null,
        ));
}

typedef $$TimestampStatusTableProcessedTableManager = ProcessedTableManager<
    _$AppDatabase,
    $TimestampStatusTable,
    TimestampStatusData,
    $$TimestampStatusTableFilterComposer,
    $$TimestampStatusTableOrderingComposer,
    $$TimestampStatusTableAnnotationComposer,
    $$TimestampStatusTableCreateCompanionBuilder,
    $$TimestampStatusTableUpdateCompanionBuilder,
    (
      TimestampStatusData,
      BaseReferences<_$AppDatabase, $TimestampStatusTable, TimestampStatusData>
    ),
    TimestampStatusData,
    PrefetchHooks Function()>;
typedef $$TimestampSyncTableCreateCompanionBuilder = TimestampSyncCompanion
    Function({
  Value<int> id,
  Value<int?> serverId,
  required int fkUtente,
  required DateTime start,
  Value<DateTime?> end,
  Value<int> tipoId,
  Value<int> statoId,
  Value<int> minutiConfermati,
  Value<String?> indirizzoStart,
  Value<String?> indirizzoStop,
  Value<bool> stopAutomatico,
  Value<bool> justificationStart,
  Value<bool> justificationEnd,
  Value<String> syncStatus,
  Value<DateTime> createdAt,
  Value<DateTime?> syncedAt,
});
typedef $$TimestampSyncTableUpdateCompanionBuilder = TimestampSyncCompanion
    Function({
  Value<int> id,
  Value<int?> serverId,
  Value<int> fkUtente,
  Value<DateTime> start,
  Value<DateTime?> end,
  Value<int> tipoId,
  Value<int> statoId,
  Value<int> minutiConfermati,
  Value<String?> indirizzoStart,
  Value<String?> indirizzoStop,
  Value<bool> stopAutomatico,
  Value<bool> justificationStart,
  Value<bool> justificationEnd,
  Value<String> syncStatus,
  Value<DateTime> createdAt,
  Value<DateTime?> syncedAt,
});

final class $$TimestampSyncTableReferences
    extends BaseReferences<_$AppDatabase, $TimestampSyncTable, TimestampData> {
  $$TimestampSyncTableReferences(
      super.$_db, super.$_table, super.$_typedResult);

  static MultiTypedResultKey<$TimestampJustificationTable,
      List<TimestampJustificationData>> _timestampJustificationRefsTable(
          _$AppDatabase db) =>
      MultiTypedResultKey.fromTable(db.timestampJustification,
          aliasName: $_aliasNameGenerator(
              db.timestampSync.id, db.timestampJustification.fkTimestamp));

  $$TimestampJustificationTableProcessedTableManager
      get timestampJustificationRefs {
    final manager = $$TimestampJustificationTableTableManager(
            $_db, $_db.timestampJustification)
        .filter((f) => f.fkTimestamp.id.sqlEquals($_itemColumn<int>('id')!));

    final cache =
        $_typedResult.readTableOrNull(_timestampJustificationRefsTable($_db));
    return ProcessedTableManager(
        manager.$state.copyWith(prefetchedData: cache));
  }

  static MultiTypedResultKey<$TimestampPositionTable,
      List<TimestampPositionData>> _timestampPositionRefsTable(
          _$AppDatabase db) =>
      MultiTypedResultKey.fromTable(db.timestampPosition,
          aliasName: $_aliasNameGenerator(
              db.timestampSync.id, db.timestampPosition.timestampId));

  $$TimestampPositionTableProcessedTableManager get timestampPositionRefs {
    final manager = $$TimestampPositionTableTableManager(
            $_db, $_db.timestampPosition)
        .filter((f) => f.timestampId.id.sqlEquals($_itemColumn<int>('id')!));

    final cache =
        $_typedResult.readTableOrNull(_timestampPositionRefsTable($_db));
    return ProcessedTableManager(
        manager.$state.copyWith(prefetchedData: cache));
  }

  static MultiTypedResultKey<$TimestampErrorLogTable,
      List<TimestampErrorLogData>> _timestampErrorLogRefsTable(
          _$AppDatabase db) =>
      MultiTypedResultKey.fromTable(db.timestampErrorLog,
          aliasName: $_aliasNameGenerator(
              db.timestampSync.id, db.timestampErrorLog.timestampId));

  $$TimestampErrorLogTableProcessedTableManager get timestampErrorLogRefs {
    final manager = $$TimestampErrorLogTableTableManager(
            $_db, $_db.timestampErrorLog)
        .filter((f) => f.timestampId.id.sqlEquals($_itemColumn<int>('id')!));

    final cache =
        $_typedResult.readTableOrNull(_timestampErrorLogRefsTable($_db));
    return ProcessedTableManager(
        manager.$state.copyWith(prefetchedData: cache));
  }
}

class $$TimestampSyncTableFilterComposer
    extends Composer<_$AppDatabase, $TimestampSyncTable> {
  $$TimestampSyncTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<int> get id => $composableBuilder(
      column: $table.id, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get serverId => $composableBuilder(
      column: $table.serverId, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get fkUtente => $composableBuilder(
      column: $table.fkUtente, builder: (column) => ColumnFilters(column));

  ColumnFilters<DateTime> get start => $composableBuilder(
      column: $table.start, builder: (column) => ColumnFilters(column));

  ColumnFilters<DateTime> get end => $composableBuilder(
      column: $table.end, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get tipoId => $composableBuilder(
      column: $table.tipoId, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get statoId => $composableBuilder(
      column: $table.statoId, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get minutiConfermati => $composableBuilder(
      column: $table.minutiConfermati,
      builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get indirizzoStart => $composableBuilder(
      column: $table.indirizzoStart,
      builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get indirizzoStop => $composableBuilder(
      column: $table.indirizzoStop, builder: (column) => ColumnFilters(column));

  ColumnFilters<bool> get stopAutomatico => $composableBuilder(
      column: $table.stopAutomatico,
      builder: (column) => ColumnFilters(column));

  ColumnFilters<bool> get justificationStart => $composableBuilder(
      column: $table.justificationStart,
      builder: (column) => ColumnFilters(column));

  ColumnFilters<bool> get justificationEnd => $composableBuilder(
      column: $table.justificationEnd,
      builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get syncStatus => $composableBuilder(
      column: $table.syncStatus, builder: (column) => ColumnFilters(column));

  ColumnFilters<DateTime> get createdAt => $composableBuilder(
      column: $table.createdAt, builder: (column) => ColumnFilters(column));

  ColumnFilters<DateTime> get syncedAt => $composableBuilder(
      column: $table.syncedAt, builder: (column) => ColumnFilters(column));

  Expression<bool> timestampJustificationRefs(
      Expression<bool> Function($$TimestampJustificationTableFilterComposer f)
          f) {
    final $$TimestampJustificationTableFilterComposer composer =
        $composerBuilder(
            composer: this,
            getCurrentColumn: (t) => t.id,
            referencedTable: $db.timestampJustification,
            getReferencedColumn: (t) => t.fkTimestamp,
            builder: (joinBuilder,
                    {$addJoinBuilderToRootComposer,
                    $removeJoinBuilderFromRootComposer}) =>
                $$TimestampJustificationTableFilterComposer(
                  $db: $db,
                  $table: $db.timestampJustification,
                  $addJoinBuilderToRootComposer: $addJoinBuilderToRootComposer,
                  joinBuilder: joinBuilder,
                  $removeJoinBuilderFromRootComposer:
                      $removeJoinBuilderFromRootComposer,
                ));
    return f(composer);
  }

  Expression<bool> timestampPositionRefs(
      Expression<bool> Function($$TimestampPositionTableFilterComposer f) f) {
    final $$TimestampPositionTableFilterComposer composer = $composerBuilder(
        composer: this,
        getCurrentColumn: (t) => t.id,
        referencedTable: $db.timestampPosition,
        getReferencedColumn: (t) => t.timestampId,
        builder: (joinBuilder,
                {$addJoinBuilderToRootComposer,
                $removeJoinBuilderFromRootComposer}) =>
            $$TimestampPositionTableFilterComposer(
              $db: $db,
              $table: $db.timestampPosition,
              $addJoinBuilderToRootComposer: $addJoinBuilderToRootComposer,
              joinBuilder: joinBuilder,
              $removeJoinBuilderFromRootComposer:
                  $removeJoinBuilderFromRootComposer,
            ));
    return f(composer);
  }

  Expression<bool> timestampErrorLogRefs(
      Expression<bool> Function($$TimestampErrorLogTableFilterComposer f) f) {
    final $$TimestampErrorLogTableFilterComposer composer = $composerBuilder(
        composer: this,
        getCurrentColumn: (t) => t.id,
        referencedTable: $db.timestampErrorLog,
        getReferencedColumn: (t) => t.timestampId,
        builder: (joinBuilder,
                {$addJoinBuilderToRootComposer,
                $removeJoinBuilderFromRootComposer}) =>
            $$TimestampErrorLogTableFilterComposer(
              $db: $db,
              $table: $db.timestampErrorLog,
              $addJoinBuilderToRootComposer: $addJoinBuilderToRootComposer,
              joinBuilder: joinBuilder,
              $removeJoinBuilderFromRootComposer:
                  $removeJoinBuilderFromRootComposer,
            ));
    return f(composer);
  }
}

class $$TimestampSyncTableOrderingComposer
    extends Composer<_$AppDatabase, $TimestampSyncTable> {
  $$TimestampSyncTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<int> get id => $composableBuilder(
      column: $table.id, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get serverId => $composableBuilder(
      column: $table.serverId, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get fkUtente => $composableBuilder(
      column: $table.fkUtente, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<DateTime> get start => $composableBuilder(
      column: $table.start, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<DateTime> get end => $composableBuilder(
      column: $table.end, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get tipoId => $composableBuilder(
      column: $table.tipoId, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get statoId => $composableBuilder(
      column: $table.statoId, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get minutiConfermati => $composableBuilder(
      column: $table.minutiConfermati,
      builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get indirizzoStart => $composableBuilder(
      column: $table.indirizzoStart,
      builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get indirizzoStop => $composableBuilder(
      column: $table.indirizzoStop,
      builder: (column) => ColumnOrderings(column));

  ColumnOrderings<bool> get stopAutomatico => $composableBuilder(
      column: $table.stopAutomatico,
      builder: (column) => ColumnOrderings(column));

  ColumnOrderings<bool> get justificationStart => $composableBuilder(
      column: $table.justificationStart,
      builder: (column) => ColumnOrderings(column));

  ColumnOrderings<bool> get justificationEnd => $composableBuilder(
      column: $table.justificationEnd,
      builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get syncStatus => $composableBuilder(
      column: $table.syncStatus, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<DateTime> get createdAt => $composableBuilder(
      column: $table.createdAt, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<DateTime> get syncedAt => $composableBuilder(
      column: $table.syncedAt, builder: (column) => ColumnOrderings(column));
}

class $$TimestampSyncTableAnnotationComposer
    extends Composer<_$AppDatabase, $TimestampSyncTable> {
  $$TimestampSyncTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<int> get id =>
      $composableBuilder(column: $table.id, builder: (column) => column);

  GeneratedColumn<int> get serverId =>
      $composableBuilder(column: $table.serverId, builder: (column) => column);

  GeneratedColumn<int> get fkUtente =>
      $composableBuilder(column: $table.fkUtente, builder: (column) => column);

  GeneratedColumn<DateTime> get start =>
      $composableBuilder(column: $table.start, builder: (column) => column);

  GeneratedColumn<DateTime> get end =>
      $composableBuilder(column: $table.end, builder: (column) => column);

  GeneratedColumn<int> get tipoId =>
      $composableBuilder(column: $table.tipoId, builder: (column) => column);

  GeneratedColumn<int> get statoId =>
      $composableBuilder(column: $table.statoId, builder: (column) => column);

  GeneratedColumn<int> get minutiConfermati => $composableBuilder(
      column: $table.minutiConfermati, builder: (column) => column);

  GeneratedColumn<String> get indirizzoStart => $composableBuilder(
      column: $table.indirizzoStart, builder: (column) => column);

  GeneratedColumn<String> get indirizzoStop => $composableBuilder(
      column: $table.indirizzoStop, builder: (column) => column);

  GeneratedColumn<bool> get stopAutomatico => $composableBuilder(
      column: $table.stopAutomatico, builder: (column) => column);

  GeneratedColumn<bool> get justificationStart => $composableBuilder(
      column: $table.justificationStart, builder: (column) => column);

  GeneratedColumn<bool> get justificationEnd => $composableBuilder(
      column: $table.justificationEnd, builder: (column) => column);

  GeneratedColumn<String> get syncStatus => $composableBuilder(
      column: $table.syncStatus, builder: (column) => column);

  GeneratedColumn<DateTime> get createdAt =>
      $composableBuilder(column: $table.createdAt, builder: (column) => column);

  GeneratedColumn<DateTime> get syncedAt =>
      $composableBuilder(column: $table.syncedAt, builder: (column) => column);

  Expression<T> timestampJustificationRefs<T extends Object>(
      Expression<T> Function($$TimestampJustificationTableAnnotationComposer a)
          f) {
    final $$TimestampJustificationTableAnnotationComposer composer =
        $composerBuilder(
            composer: this,
            getCurrentColumn: (t) => t.id,
            referencedTable: $db.timestampJustification,
            getReferencedColumn: (t) => t.fkTimestamp,
            builder: (joinBuilder,
                    {$addJoinBuilderToRootComposer,
                    $removeJoinBuilderFromRootComposer}) =>
                $$TimestampJustificationTableAnnotationComposer(
                  $db: $db,
                  $table: $db.timestampJustification,
                  $addJoinBuilderToRootComposer: $addJoinBuilderToRootComposer,
                  joinBuilder: joinBuilder,
                  $removeJoinBuilderFromRootComposer:
                      $removeJoinBuilderFromRootComposer,
                ));
    return f(composer);
  }

  Expression<T> timestampPositionRefs<T extends Object>(
      Expression<T> Function($$TimestampPositionTableAnnotationComposer a) f) {
    final $$TimestampPositionTableAnnotationComposer composer =
        $composerBuilder(
            composer: this,
            getCurrentColumn: (t) => t.id,
            referencedTable: $db.timestampPosition,
            getReferencedColumn: (t) => t.timestampId,
            builder: (joinBuilder,
                    {$addJoinBuilderToRootComposer,
                    $removeJoinBuilderFromRootComposer}) =>
                $$TimestampPositionTableAnnotationComposer(
                  $db: $db,
                  $table: $db.timestampPosition,
                  $addJoinBuilderToRootComposer: $addJoinBuilderToRootComposer,
                  joinBuilder: joinBuilder,
                  $removeJoinBuilderFromRootComposer:
                      $removeJoinBuilderFromRootComposer,
                ));
    return f(composer);
  }

  Expression<T> timestampErrorLogRefs<T extends Object>(
      Expression<T> Function($$TimestampErrorLogTableAnnotationComposer a) f) {
    final $$TimestampErrorLogTableAnnotationComposer composer =
        $composerBuilder(
            composer: this,
            getCurrentColumn: (t) => t.id,
            referencedTable: $db.timestampErrorLog,
            getReferencedColumn: (t) => t.timestampId,
            builder: (joinBuilder,
                    {$addJoinBuilderToRootComposer,
                    $removeJoinBuilderFromRootComposer}) =>
                $$TimestampErrorLogTableAnnotationComposer(
                  $db: $db,
                  $table: $db.timestampErrorLog,
                  $addJoinBuilderToRootComposer: $addJoinBuilderToRootComposer,
                  joinBuilder: joinBuilder,
                  $removeJoinBuilderFromRootComposer:
                      $removeJoinBuilderFromRootComposer,
                ));
    return f(composer);
  }
}

class $$TimestampSyncTableTableManager extends RootTableManager<
    _$AppDatabase,
    $TimestampSyncTable,
    TimestampData,
    $$TimestampSyncTableFilterComposer,
    $$TimestampSyncTableOrderingComposer,
    $$TimestampSyncTableAnnotationComposer,
    $$TimestampSyncTableCreateCompanionBuilder,
    $$TimestampSyncTableUpdateCompanionBuilder,
    (TimestampData, $$TimestampSyncTableReferences),
    TimestampData,
    PrefetchHooks Function(
        {bool timestampJustificationRefs,
        bool timestampPositionRefs,
        bool timestampErrorLogRefs})> {
  $$TimestampSyncTableTableManager(_$AppDatabase db, $TimestampSyncTable table)
      : super(TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () =>
              $$TimestampSyncTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () =>
              $$TimestampSyncTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () =>
              $$TimestampSyncTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback: ({
            Value<int> id = const Value.absent(),
            Value<int?> serverId = const Value.absent(),
            Value<int> fkUtente = const Value.absent(),
            Value<DateTime> start = const Value.absent(),
            Value<DateTime?> end = const Value.absent(),
            Value<int> tipoId = const Value.absent(),
            Value<int> statoId = const Value.absent(),
            Value<int> minutiConfermati = const Value.absent(),
            Value<String?> indirizzoStart = const Value.absent(),
            Value<String?> indirizzoStop = const Value.absent(),
            Value<bool> stopAutomatico = const Value.absent(),
            Value<bool> justificationStart = const Value.absent(),
            Value<bool> justificationEnd = const Value.absent(),
            Value<String> syncStatus = const Value.absent(),
            Value<DateTime> createdAt = const Value.absent(),
            Value<DateTime?> syncedAt = const Value.absent(),
          }) =>
              TimestampSyncCompanion(
            id: id,
            serverId: serverId,
            fkUtente: fkUtente,
            start: start,
            end: end,
            tipoId: tipoId,
            statoId: statoId,
            minutiConfermati: minutiConfermati,
            indirizzoStart: indirizzoStart,
            indirizzoStop: indirizzoStop,
            stopAutomatico: stopAutomatico,
            justificationStart: justificationStart,
            justificationEnd: justificationEnd,
            syncStatus: syncStatus,
            createdAt: createdAt,
            syncedAt: syncedAt,
          ),
          createCompanionCallback: ({
            Value<int> id = const Value.absent(),
            Value<int?> serverId = const Value.absent(),
            required int fkUtente,
            required DateTime start,
            Value<DateTime?> end = const Value.absent(),
            Value<int> tipoId = const Value.absent(),
            Value<int> statoId = const Value.absent(),
            Value<int> minutiConfermati = const Value.absent(),
            Value<String?> indirizzoStart = const Value.absent(),
            Value<String?> indirizzoStop = const Value.absent(),
            Value<bool> stopAutomatico = const Value.absent(),
            Value<bool> justificationStart = const Value.absent(),
            Value<bool> justificationEnd = const Value.absent(),
            Value<String> syncStatus = const Value.absent(),
            Value<DateTime> createdAt = const Value.absent(),
            Value<DateTime?> syncedAt = const Value.absent(),
          }) =>
              TimestampSyncCompanion.insert(
            id: id,
            serverId: serverId,
            fkUtente: fkUtente,
            start: start,
            end: end,
            tipoId: tipoId,
            statoId: statoId,
            minutiConfermati: minutiConfermati,
            indirizzoStart: indirizzoStart,
            indirizzoStop: indirizzoStop,
            stopAutomatico: stopAutomatico,
            justificationStart: justificationStart,
            justificationEnd: justificationEnd,
            syncStatus: syncStatus,
            createdAt: createdAt,
            syncedAt: syncedAt,
          ),
          withReferenceMapper: (p0) => p0
              .map((e) => (
                    e.readTable(table),
                    $$TimestampSyncTableReferences(db, table, e)
                  ))
              .toList(),
          prefetchHooksCallback: (
              {timestampJustificationRefs = false,
              timestampPositionRefs = false,
              timestampErrorLogRefs = false}) {
            return PrefetchHooks(
              db: db,
              explicitlyWatchedTables: [
                if (timestampJustificationRefs) db.timestampJustification,
                if (timestampPositionRefs) db.timestampPosition,
                if (timestampErrorLogRefs) db.timestampErrorLog
              ],
              addJoins: null,
              getPrefetchedDataCallback: (items) async {
                return [
                  if (timestampJustificationRefs)
                    await $_getPrefetchedData<TimestampData,
                            $TimestampSyncTable, TimestampJustificationData>(
                        currentTable: table,
                        referencedTable: $$TimestampSyncTableReferences
                            ._timestampJustificationRefsTable(db),
                        managerFromTypedResult: (p0) =>
                            $$TimestampSyncTableReferences(db, table, p0)
                                .timestampJustificationRefs,
                        referencedItemsForCurrentItem:
                            (item, referencedItems) => referencedItems
                                .where((e) => e.fkTimestamp == item.id),
                        typedResults: items),
                  if (timestampPositionRefs)
                    await $_getPrefetchedData<TimestampData,
                            $TimestampSyncTable, TimestampPositionData>(
                        currentTable: table,
                        referencedTable: $$TimestampSyncTableReferences
                            ._timestampPositionRefsTable(db),
                        managerFromTypedResult: (p0) =>
                            $$TimestampSyncTableReferences(db, table, p0)
                                .timestampPositionRefs,
                        referencedItemsForCurrentItem:
                            (item, referencedItems) => referencedItems
                                .where((e) => e.timestampId == item.id),
                        typedResults: items),
                  if (timestampErrorLogRefs)
                    await $_getPrefetchedData<TimestampData,
                            $TimestampSyncTable, TimestampErrorLogData>(
                        currentTable: table,
                        referencedTable: $$TimestampSyncTableReferences
                            ._timestampErrorLogRefsTable(db),
                        managerFromTypedResult: (p0) =>
                            $$TimestampSyncTableReferences(db, table, p0)
                                .timestampErrorLogRefs,
                        referencedItemsForCurrentItem:
                            (item, referencedItems) => referencedItems
                                .where((e) => e.timestampId == item.id),
                        typedResults: items)
                ];
              },
            );
          },
        ));
}

typedef $$TimestampSyncTableProcessedTableManager = ProcessedTableManager<
    _$AppDatabase,
    $TimestampSyncTable,
    TimestampData,
    $$TimestampSyncTableFilterComposer,
    $$TimestampSyncTableOrderingComposer,
    $$TimestampSyncTableAnnotationComposer,
    $$TimestampSyncTableCreateCompanionBuilder,
    $$TimestampSyncTableUpdateCompanionBuilder,
    (TimestampData, $$TimestampSyncTableReferences),
    TimestampData,
    PrefetchHooks Function(
        {bool timestampJustificationRefs,
        bool timestampPositionRefs,
        bool timestampErrorLogRefs})>;
typedef $$TimestampJustificationTableCreateCompanionBuilder
    = TimestampJustificationCompanion Function({
  Value<int> id,
  required int fkTimestamp,
  Value<int?> serverTimestampId,
  required String descrizione,
  required String tipo,
  Value<DateTime> createdAt,
  Value<String> syncStatus,
  Value<DateTime?> syncedAt,
});
typedef $$TimestampJustificationTableUpdateCompanionBuilder
    = TimestampJustificationCompanion Function({
  Value<int> id,
  Value<int> fkTimestamp,
  Value<int?> serverTimestampId,
  Value<String> descrizione,
  Value<String> tipo,
  Value<DateTime> createdAt,
  Value<String> syncStatus,
  Value<DateTime?> syncedAt,
});

final class $$TimestampJustificationTableReferences extends BaseReferences<
    _$AppDatabase, $TimestampJustificationTable, TimestampJustificationData> {
  $$TimestampJustificationTableReferences(
      super.$_db, super.$_table, super.$_typedResult);

  static $TimestampSyncTable _fkTimestampTable(_$AppDatabase db) =>
      db.timestampSync.createAlias($_aliasNameGenerator(
          db.timestampJustification.fkTimestamp, db.timestampSync.id));

  $$TimestampSyncTableProcessedTableManager get fkTimestamp {
    final $_column = $_itemColumn<int>('fk_timestamp')!;

    final manager = $$TimestampSyncTableTableManager($_db, $_db.timestampSync)
        .filter((f) => f.id.sqlEquals($_column));
    final item = $_typedResult.readTableOrNull(_fkTimestampTable($_db));
    if (item == null) return manager;
    return ProcessedTableManager(
        manager.$state.copyWith(prefetchedData: [item]));
  }
}

class $$TimestampJustificationTableFilterComposer
    extends Composer<_$AppDatabase, $TimestampJustificationTable> {
  $$TimestampJustificationTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<int> get id => $composableBuilder(
      column: $table.id, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get serverTimestampId => $composableBuilder(
      column: $table.serverTimestampId,
      builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get descrizione => $composableBuilder(
      column: $table.descrizione, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get tipo => $composableBuilder(
      column: $table.tipo, builder: (column) => ColumnFilters(column));

  ColumnFilters<DateTime> get createdAt => $composableBuilder(
      column: $table.createdAt, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get syncStatus => $composableBuilder(
      column: $table.syncStatus, builder: (column) => ColumnFilters(column));

  ColumnFilters<DateTime> get syncedAt => $composableBuilder(
      column: $table.syncedAt, builder: (column) => ColumnFilters(column));

  $$TimestampSyncTableFilterComposer get fkTimestamp {
    final $$TimestampSyncTableFilterComposer composer = $composerBuilder(
        composer: this,
        getCurrentColumn: (t) => t.fkTimestamp,
        referencedTable: $db.timestampSync,
        getReferencedColumn: (t) => t.id,
        builder: (joinBuilder,
                {$addJoinBuilderToRootComposer,
                $removeJoinBuilderFromRootComposer}) =>
            $$TimestampSyncTableFilterComposer(
              $db: $db,
              $table: $db.timestampSync,
              $addJoinBuilderToRootComposer: $addJoinBuilderToRootComposer,
              joinBuilder: joinBuilder,
              $removeJoinBuilderFromRootComposer:
                  $removeJoinBuilderFromRootComposer,
            ));
    return composer;
  }
}

class $$TimestampJustificationTableOrderingComposer
    extends Composer<_$AppDatabase, $TimestampJustificationTable> {
  $$TimestampJustificationTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<int> get id => $composableBuilder(
      column: $table.id, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get serverTimestampId => $composableBuilder(
      column: $table.serverTimestampId,
      builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get descrizione => $composableBuilder(
      column: $table.descrizione, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get tipo => $composableBuilder(
      column: $table.tipo, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<DateTime> get createdAt => $composableBuilder(
      column: $table.createdAt, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get syncStatus => $composableBuilder(
      column: $table.syncStatus, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<DateTime> get syncedAt => $composableBuilder(
      column: $table.syncedAt, builder: (column) => ColumnOrderings(column));

  $$TimestampSyncTableOrderingComposer get fkTimestamp {
    final $$TimestampSyncTableOrderingComposer composer = $composerBuilder(
        composer: this,
        getCurrentColumn: (t) => t.fkTimestamp,
        referencedTable: $db.timestampSync,
        getReferencedColumn: (t) => t.id,
        builder: (joinBuilder,
                {$addJoinBuilderToRootComposer,
                $removeJoinBuilderFromRootComposer}) =>
            $$TimestampSyncTableOrderingComposer(
              $db: $db,
              $table: $db.timestampSync,
              $addJoinBuilderToRootComposer: $addJoinBuilderToRootComposer,
              joinBuilder: joinBuilder,
              $removeJoinBuilderFromRootComposer:
                  $removeJoinBuilderFromRootComposer,
            ));
    return composer;
  }
}

class $$TimestampJustificationTableAnnotationComposer
    extends Composer<_$AppDatabase, $TimestampJustificationTable> {
  $$TimestampJustificationTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<int> get id =>
      $composableBuilder(column: $table.id, builder: (column) => column);

  GeneratedColumn<int> get serverTimestampId => $composableBuilder(
      column: $table.serverTimestampId, builder: (column) => column);

  GeneratedColumn<String> get descrizione => $composableBuilder(
      column: $table.descrizione, builder: (column) => column);

  GeneratedColumn<String> get tipo =>
      $composableBuilder(column: $table.tipo, builder: (column) => column);

  GeneratedColumn<DateTime> get createdAt =>
      $composableBuilder(column: $table.createdAt, builder: (column) => column);

  GeneratedColumn<String> get syncStatus => $composableBuilder(
      column: $table.syncStatus, builder: (column) => column);

  GeneratedColumn<DateTime> get syncedAt =>
      $composableBuilder(column: $table.syncedAt, builder: (column) => column);

  $$TimestampSyncTableAnnotationComposer get fkTimestamp {
    final $$TimestampSyncTableAnnotationComposer composer = $composerBuilder(
        composer: this,
        getCurrentColumn: (t) => t.fkTimestamp,
        referencedTable: $db.timestampSync,
        getReferencedColumn: (t) => t.id,
        builder: (joinBuilder,
                {$addJoinBuilderToRootComposer,
                $removeJoinBuilderFromRootComposer}) =>
            $$TimestampSyncTableAnnotationComposer(
              $db: $db,
              $table: $db.timestampSync,
              $addJoinBuilderToRootComposer: $addJoinBuilderToRootComposer,
              joinBuilder: joinBuilder,
              $removeJoinBuilderFromRootComposer:
                  $removeJoinBuilderFromRootComposer,
            ));
    return composer;
  }
}

class $$TimestampJustificationTableTableManager extends RootTableManager<
    _$AppDatabase,
    $TimestampJustificationTable,
    TimestampJustificationData,
    $$TimestampJustificationTableFilterComposer,
    $$TimestampJustificationTableOrderingComposer,
    $$TimestampJustificationTableAnnotationComposer,
    $$TimestampJustificationTableCreateCompanionBuilder,
    $$TimestampJustificationTableUpdateCompanionBuilder,
    (TimestampJustificationData, $$TimestampJustificationTableReferences),
    TimestampJustificationData,
    PrefetchHooks Function({bool fkTimestamp})> {
  $$TimestampJustificationTableTableManager(
      _$AppDatabase db, $TimestampJustificationTable table)
      : super(TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () =>
              $$TimestampJustificationTableFilterComposer(
                  $db: db, $table: table),
          createOrderingComposer: () =>
              $$TimestampJustificationTableOrderingComposer(
                  $db: db, $table: table),
          createComputedFieldComposer: () =>
              $$TimestampJustificationTableAnnotationComposer(
                  $db: db, $table: table),
          updateCompanionCallback: ({
            Value<int> id = const Value.absent(),
            Value<int> fkTimestamp = const Value.absent(),
            Value<int?> serverTimestampId = const Value.absent(),
            Value<String> descrizione = const Value.absent(),
            Value<String> tipo = const Value.absent(),
            Value<DateTime> createdAt = const Value.absent(),
            Value<String> syncStatus = const Value.absent(),
            Value<DateTime?> syncedAt = const Value.absent(),
          }) =>
              TimestampJustificationCompanion(
            id: id,
            fkTimestamp: fkTimestamp,
            serverTimestampId: serverTimestampId,
            descrizione: descrizione,
            tipo: tipo,
            createdAt: createdAt,
            syncStatus: syncStatus,
            syncedAt: syncedAt,
          ),
          createCompanionCallback: ({
            Value<int> id = const Value.absent(),
            required int fkTimestamp,
            Value<int?> serverTimestampId = const Value.absent(),
            required String descrizione,
            required String tipo,
            Value<DateTime> createdAt = const Value.absent(),
            Value<String> syncStatus = const Value.absent(),
            Value<DateTime?> syncedAt = const Value.absent(),
          }) =>
              TimestampJustificationCompanion.insert(
            id: id,
            fkTimestamp: fkTimestamp,
            serverTimestampId: serverTimestampId,
            descrizione: descrizione,
            tipo: tipo,
            createdAt: createdAt,
            syncStatus: syncStatus,
            syncedAt: syncedAt,
          ),
          withReferenceMapper: (p0) => p0
              .map((e) => (
                    e.readTable(table),
                    $$TimestampJustificationTableReferences(db, table, e)
                  ))
              .toList(),
          prefetchHooksCallback: ({fkTimestamp = false}) {
            return PrefetchHooks(
              db: db,
              explicitlyWatchedTables: [],
              addJoins: <
                  T extends TableManagerState<
                      dynamic,
                      dynamic,
                      dynamic,
                      dynamic,
                      dynamic,
                      dynamic,
                      dynamic,
                      dynamic,
                      dynamic,
                      dynamic,
                      dynamic>>(state) {
                if (fkTimestamp) {
                  state = state.withJoin(
                    currentTable: table,
                    currentColumn: table.fkTimestamp,
                    referencedTable: $$TimestampJustificationTableReferences
                        ._fkTimestampTable(db),
                    referencedColumn: $$TimestampJustificationTableReferences
                        ._fkTimestampTable(db)
                        .id,
                  ) as T;
                }

                return state;
              },
              getPrefetchedDataCallback: (items) async {
                return [];
              },
            );
          },
        ));
}

typedef $$TimestampJustificationTableProcessedTableManager
    = ProcessedTableManager<
        _$AppDatabase,
        $TimestampJustificationTable,
        TimestampJustificationData,
        $$TimestampJustificationTableFilterComposer,
        $$TimestampJustificationTableOrderingComposer,
        $$TimestampJustificationTableAnnotationComposer,
        $$TimestampJustificationTableCreateCompanionBuilder,
        $$TimestampJustificationTableUpdateCompanionBuilder,
        (TimestampJustificationData, $$TimestampJustificationTableReferences),
        TimestampJustificationData,
        PrefetchHooks Function({bool fkTimestamp})>;
typedef $$TimestampPositionTableCreateCompanionBuilder
    = TimestampPositionCompanion Function({
  Value<int> id,
  Value<int?> serverId,
  required int timestampId,
  required double latitude,
  required double longitude,
  Value<double?> accuracy,
  Value<double?> altitude,
  Value<double?> altitudeAccuracy,
  Value<double?> heading,
  Value<double?> headingAccuracy,
  Value<double?> speed,
  Value<double?> speedAccuracy,
  required DateTime timestamp,
  Value<bool> isMocked,
  Value<String> syncStatus,
  Value<DateTime> createdAt,
  Value<DateTime?> syncedAt,
});
typedef $$TimestampPositionTableUpdateCompanionBuilder
    = TimestampPositionCompanion Function({
  Value<int> id,
  Value<int?> serverId,
  Value<int> timestampId,
  Value<double> latitude,
  Value<double> longitude,
  Value<double?> accuracy,
  Value<double?> altitude,
  Value<double?> altitudeAccuracy,
  Value<double?> heading,
  Value<double?> headingAccuracy,
  Value<double?> speed,
  Value<double?> speedAccuracy,
  Value<DateTime> timestamp,
  Value<bool> isMocked,
  Value<String> syncStatus,
  Value<DateTime> createdAt,
  Value<DateTime?> syncedAt,
});

final class $$TimestampPositionTableReferences extends BaseReferences<
    _$AppDatabase, $TimestampPositionTable, TimestampPositionData> {
  $$TimestampPositionTableReferences(
      super.$_db, super.$_table, super.$_typedResult);

  static $TimestampSyncTable _timestampIdTable(_$AppDatabase db) =>
      db.timestampSync.createAlias($_aliasNameGenerator(
          db.timestampPosition.timestampId, db.timestampSync.id));

  $$TimestampSyncTableProcessedTableManager get timestampId {
    final $_column = $_itemColumn<int>('timestamp_id')!;

    final manager = $$TimestampSyncTableTableManager($_db, $_db.timestampSync)
        .filter((f) => f.id.sqlEquals($_column));
    final item = $_typedResult.readTableOrNull(_timestampIdTable($_db));
    if (item == null) return manager;
    return ProcessedTableManager(
        manager.$state.copyWith(prefetchedData: [item]));
  }
}

class $$TimestampPositionTableFilterComposer
    extends Composer<_$AppDatabase, $TimestampPositionTable> {
  $$TimestampPositionTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<int> get id => $composableBuilder(
      column: $table.id, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get serverId => $composableBuilder(
      column: $table.serverId, builder: (column) => ColumnFilters(column));

  ColumnFilters<double> get latitude => $composableBuilder(
      column: $table.latitude, builder: (column) => ColumnFilters(column));

  ColumnFilters<double> get longitude => $composableBuilder(
      column: $table.longitude, builder: (column) => ColumnFilters(column));

  ColumnFilters<double> get accuracy => $composableBuilder(
      column: $table.accuracy, builder: (column) => ColumnFilters(column));

  ColumnFilters<double> get altitude => $composableBuilder(
      column: $table.altitude, builder: (column) => ColumnFilters(column));

  ColumnFilters<double> get altitudeAccuracy => $composableBuilder(
      column: $table.altitudeAccuracy,
      builder: (column) => ColumnFilters(column));

  ColumnFilters<double> get heading => $composableBuilder(
      column: $table.heading, builder: (column) => ColumnFilters(column));

  ColumnFilters<double> get headingAccuracy => $composableBuilder(
      column: $table.headingAccuracy,
      builder: (column) => ColumnFilters(column));

  ColumnFilters<double> get speed => $composableBuilder(
      column: $table.speed, builder: (column) => ColumnFilters(column));

  ColumnFilters<double> get speedAccuracy => $composableBuilder(
      column: $table.speedAccuracy, builder: (column) => ColumnFilters(column));

  ColumnFilters<DateTime> get timestamp => $composableBuilder(
      column: $table.timestamp, builder: (column) => ColumnFilters(column));

  ColumnFilters<bool> get isMocked => $composableBuilder(
      column: $table.isMocked, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get syncStatus => $composableBuilder(
      column: $table.syncStatus, builder: (column) => ColumnFilters(column));

  ColumnFilters<DateTime> get createdAt => $composableBuilder(
      column: $table.createdAt, builder: (column) => ColumnFilters(column));

  ColumnFilters<DateTime> get syncedAt => $composableBuilder(
      column: $table.syncedAt, builder: (column) => ColumnFilters(column));

  $$TimestampSyncTableFilterComposer get timestampId {
    final $$TimestampSyncTableFilterComposer composer = $composerBuilder(
        composer: this,
        getCurrentColumn: (t) => t.timestampId,
        referencedTable: $db.timestampSync,
        getReferencedColumn: (t) => t.id,
        builder: (joinBuilder,
                {$addJoinBuilderToRootComposer,
                $removeJoinBuilderFromRootComposer}) =>
            $$TimestampSyncTableFilterComposer(
              $db: $db,
              $table: $db.timestampSync,
              $addJoinBuilderToRootComposer: $addJoinBuilderToRootComposer,
              joinBuilder: joinBuilder,
              $removeJoinBuilderFromRootComposer:
                  $removeJoinBuilderFromRootComposer,
            ));
    return composer;
  }
}

class $$TimestampPositionTableOrderingComposer
    extends Composer<_$AppDatabase, $TimestampPositionTable> {
  $$TimestampPositionTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<int> get id => $composableBuilder(
      column: $table.id, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get serverId => $composableBuilder(
      column: $table.serverId, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<double> get latitude => $composableBuilder(
      column: $table.latitude, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<double> get longitude => $composableBuilder(
      column: $table.longitude, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<double> get accuracy => $composableBuilder(
      column: $table.accuracy, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<double> get altitude => $composableBuilder(
      column: $table.altitude, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<double> get altitudeAccuracy => $composableBuilder(
      column: $table.altitudeAccuracy,
      builder: (column) => ColumnOrderings(column));

  ColumnOrderings<double> get heading => $composableBuilder(
      column: $table.heading, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<double> get headingAccuracy => $composableBuilder(
      column: $table.headingAccuracy,
      builder: (column) => ColumnOrderings(column));

  ColumnOrderings<double> get speed => $composableBuilder(
      column: $table.speed, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<double> get speedAccuracy => $composableBuilder(
      column: $table.speedAccuracy,
      builder: (column) => ColumnOrderings(column));

  ColumnOrderings<DateTime> get timestamp => $composableBuilder(
      column: $table.timestamp, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<bool> get isMocked => $composableBuilder(
      column: $table.isMocked, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get syncStatus => $composableBuilder(
      column: $table.syncStatus, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<DateTime> get createdAt => $composableBuilder(
      column: $table.createdAt, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<DateTime> get syncedAt => $composableBuilder(
      column: $table.syncedAt, builder: (column) => ColumnOrderings(column));

  $$TimestampSyncTableOrderingComposer get timestampId {
    final $$TimestampSyncTableOrderingComposer composer = $composerBuilder(
        composer: this,
        getCurrentColumn: (t) => t.timestampId,
        referencedTable: $db.timestampSync,
        getReferencedColumn: (t) => t.id,
        builder: (joinBuilder,
                {$addJoinBuilderToRootComposer,
                $removeJoinBuilderFromRootComposer}) =>
            $$TimestampSyncTableOrderingComposer(
              $db: $db,
              $table: $db.timestampSync,
              $addJoinBuilderToRootComposer: $addJoinBuilderToRootComposer,
              joinBuilder: joinBuilder,
              $removeJoinBuilderFromRootComposer:
                  $removeJoinBuilderFromRootComposer,
            ));
    return composer;
  }
}

class $$TimestampPositionTableAnnotationComposer
    extends Composer<_$AppDatabase, $TimestampPositionTable> {
  $$TimestampPositionTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<int> get id =>
      $composableBuilder(column: $table.id, builder: (column) => column);

  GeneratedColumn<int> get serverId =>
      $composableBuilder(column: $table.serverId, builder: (column) => column);

  GeneratedColumn<double> get latitude =>
      $composableBuilder(column: $table.latitude, builder: (column) => column);

  GeneratedColumn<double> get longitude =>
      $composableBuilder(column: $table.longitude, builder: (column) => column);

  GeneratedColumn<double> get accuracy =>
      $composableBuilder(column: $table.accuracy, builder: (column) => column);

  GeneratedColumn<double> get altitude =>
      $composableBuilder(column: $table.altitude, builder: (column) => column);

  GeneratedColumn<double> get altitudeAccuracy => $composableBuilder(
      column: $table.altitudeAccuracy, builder: (column) => column);

  GeneratedColumn<double> get heading =>
      $composableBuilder(column: $table.heading, builder: (column) => column);

  GeneratedColumn<double> get headingAccuracy => $composableBuilder(
      column: $table.headingAccuracy, builder: (column) => column);

  GeneratedColumn<double> get speed =>
      $composableBuilder(column: $table.speed, builder: (column) => column);

  GeneratedColumn<double> get speedAccuracy => $composableBuilder(
      column: $table.speedAccuracy, builder: (column) => column);

  GeneratedColumn<DateTime> get timestamp =>
      $composableBuilder(column: $table.timestamp, builder: (column) => column);

  GeneratedColumn<bool> get isMocked =>
      $composableBuilder(column: $table.isMocked, builder: (column) => column);

  GeneratedColumn<String> get syncStatus => $composableBuilder(
      column: $table.syncStatus, builder: (column) => column);

  GeneratedColumn<DateTime> get createdAt =>
      $composableBuilder(column: $table.createdAt, builder: (column) => column);

  GeneratedColumn<DateTime> get syncedAt =>
      $composableBuilder(column: $table.syncedAt, builder: (column) => column);

  $$TimestampSyncTableAnnotationComposer get timestampId {
    final $$TimestampSyncTableAnnotationComposer composer = $composerBuilder(
        composer: this,
        getCurrentColumn: (t) => t.timestampId,
        referencedTable: $db.timestampSync,
        getReferencedColumn: (t) => t.id,
        builder: (joinBuilder,
                {$addJoinBuilderToRootComposer,
                $removeJoinBuilderFromRootComposer}) =>
            $$TimestampSyncTableAnnotationComposer(
              $db: $db,
              $table: $db.timestampSync,
              $addJoinBuilderToRootComposer: $addJoinBuilderToRootComposer,
              joinBuilder: joinBuilder,
              $removeJoinBuilderFromRootComposer:
                  $removeJoinBuilderFromRootComposer,
            ));
    return composer;
  }
}

class $$TimestampPositionTableTableManager extends RootTableManager<
    _$AppDatabase,
    $TimestampPositionTable,
    TimestampPositionData,
    $$TimestampPositionTableFilterComposer,
    $$TimestampPositionTableOrderingComposer,
    $$TimestampPositionTableAnnotationComposer,
    $$TimestampPositionTableCreateCompanionBuilder,
    $$TimestampPositionTableUpdateCompanionBuilder,
    (TimestampPositionData, $$TimestampPositionTableReferences),
    TimestampPositionData,
    PrefetchHooks Function({bool timestampId})> {
  $$TimestampPositionTableTableManager(
      _$AppDatabase db, $TimestampPositionTable table)
      : super(TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () =>
              $$TimestampPositionTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () =>
              $$TimestampPositionTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () =>
              $$TimestampPositionTableAnnotationComposer(
                  $db: db, $table: table),
          updateCompanionCallback: ({
            Value<int> id = const Value.absent(),
            Value<int?> serverId = const Value.absent(),
            Value<int> timestampId = const Value.absent(),
            Value<double> latitude = const Value.absent(),
            Value<double> longitude = const Value.absent(),
            Value<double?> accuracy = const Value.absent(),
            Value<double?> altitude = const Value.absent(),
            Value<double?> altitudeAccuracy = const Value.absent(),
            Value<double?> heading = const Value.absent(),
            Value<double?> headingAccuracy = const Value.absent(),
            Value<double?> speed = const Value.absent(),
            Value<double?> speedAccuracy = const Value.absent(),
            Value<DateTime> timestamp = const Value.absent(),
            Value<bool> isMocked = const Value.absent(),
            Value<String> syncStatus = const Value.absent(),
            Value<DateTime> createdAt = const Value.absent(),
            Value<DateTime?> syncedAt = const Value.absent(),
          }) =>
              TimestampPositionCompanion(
            id: id,
            serverId: serverId,
            timestampId: timestampId,
            latitude: latitude,
            longitude: longitude,
            accuracy: accuracy,
            altitude: altitude,
            altitudeAccuracy: altitudeAccuracy,
            heading: heading,
            headingAccuracy: headingAccuracy,
            speed: speed,
            speedAccuracy: speedAccuracy,
            timestamp: timestamp,
            isMocked: isMocked,
            syncStatus: syncStatus,
            createdAt: createdAt,
            syncedAt: syncedAt,
          ),
          createCompanionCallback: ({
            Value<int> id = const Value.absent(),
            Value<int?> serverId = const Value.absent(),
            required int timestampId,
            required double latitude,
            required double longitude,
            Value<double?> accuracy = const Value.absent(),
            Value<double?> altitude = const Value.absent(),
            Value<double?> altitudeAccuracy = const Value.absent(),
            Value<double?> heading = const Value.absent(),
            Value<double?> headingAccuracy = const Value.absent(),
            Value<double?> speed = const Value.absent(),
            Value<double?> speedAccuracy = const Value.absent(),
            required DateTime timestamp,
            Value<bool> isMocked = const Value.absent(),
            Value<String> syncStatus = const Value.absent(),
            Value<DateTime> createdAt = const Value.absent(),
            Value<DateTime?> syncedAt = const Value.absent(),
          }) =>
              TimestampPositionCompanion.insert(
            id: id,
            serverId: serverId,
            timestampId: timestampId,
            latitude: latitude,
            longitude: longitude,
            accuracy: accuracy,
            altitude: altitude,
            altitudeAccuracy: altitudeAccuracy,
            heading: heading,
            headingAccuracy: headingAccuracy,
            speed: speed,
            speedAccuracy: speedAccuracy,
            timestamp: timestamp,
            isMocked: isMocked,
            syncStatus: syncStatus,
            createdAt: createdAt,
            syncedAt: syncedAt,
          ),
          withReferenceMapper: (p0) => p0
              .map((e) => (
                    e.readTable(table),
                    $$TimestampPositionTableReferences(db, table, e)
                  ))
              .toList(),
          prefetchHooksCallback: ({timestampId = false}) {
            return PrefetchHooks(
              db: db,
              explicitlyWatchedTables: [],
              addJoins: <
                  T extends TableManagerState<
                      dynamic,
                      dynamic,
                      dynamic,
                      dynamic,
                      dynamic,
                      dynamic,
                      dynamic,
                      dynamic,
                      dynamic,
                      dynamic,
                      dynamic>>(state) {
                if (timestampId) {
                  state = state.withJoin(
                    currentTable: table,
                    currentColumn: table.timestampId,
                    referencedTable: $$TimestampPositionTableReferences
                        ._timestampIdTable(db),
                    referencedColumn: $$TimestampPositionTableReferences
                        ._timestampIdTable(db)
                        .id,
                  ) as T;
                }

                return state;
              },
              getPrefetchedDataCallback: (items) async {
                return [];
              },
            );
          },
        ));
}

typedef $$TimestampPositionTableProcessedTableManager = ProcessedTableManager<
    _$AppDatabase,
    $TimestampPositionTable,
    TimestampPositionData,
    $$TimestampPositionTableFilterComposer,
    $$TimestampPositionTableOrderingComposer,
    $$TimestampPositionTableAnnotationComposer,
    $$TimestampPositionTableCreateCompanionBuilder,
    $$TimestampPositionTableUpdateCompanionBuilder,
    (TimestampPositionData, $$TimestampPositionTableReferences),
    TimestampPositionData,
    PrefetchHooks Function({bool timestampId})>;
typedef $$TimestampErrorLogTableCreateCompanionBuilder
    = TimestampErrorLogCompanion Function({
  Value<int> id,
  required int timestampId,
  required String operation,
  Value<String?> errorMessage,
  Value<String?> errorCode,
  Value<int> retryCount,
  Value<String?> deviceId,
  Value<String?> appVersion,
  Value<String?> buildNumber,
  Value<DateTime> timestamp,
  Value<String> syncStatus,
  Value<DateTime?> syncedAt,
});
typedef $$TimestampErrorLogTableUpdateCompanionBuilder
    = TimestampErrorLogCompanion Function({
  Value<int> id,
  Value<int> timestampId,
  Value<String> operation,
  Value<String?> errorMessage,
  Value<String?> errorCode,
  Value<int> retryCount,
  Value<String?> deviceId,
  Value<String?> appVersion,
  Value<String?> buildNumber,
  Value<DateTime> timestamp,
  Value<String> syncStatus,
  Value<DateTime?> syncedAt,
});

final class $$TimestampErrorLogTableReferences extends BaseReferences<
    _$AppDatabase, $TimestampErrorLogTable, TimestampErrorLogData> {
  $$TimestampErrorLogTableReferences(
      super.$_db, super.$_table, super.$_typedResult);

  static $TimestampSyncTable _timestampIdTable(_$AppDatabase db) =>
      db.timestampSync.createAlias($_aliasNameGenerator(
          db.timestampErrorLog.timestampId, db.timestampSync.id));

  $$TimestampSyncTableProcessedTableManager get timestampId {
    final $_column = $_itemColumn<int>('timestamp_id')!;

    final manager = $$TimestampSyncTableTableManager($_db, $_db.timestampSync)
        .filter((f) => f.id.sqlEquals($_column));
    final item = $_typedResult.readTableOrNull(_timestampIdTable($_db));
    if (item == null) return manager;
    return ProcessedTableManager(
        manager.$state.copyWith(prefetchedData: [item]));
  }
}

class $$TimestampErrorLogTableFilterComposer
    extends Composer<_$AppDatabase, $TimestampErrorLogTable> {
  $$TimestampErrorLogTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<int> get id => $composableBuilder(
      column: $table.id, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get operation => $composableBuilder(
      column: $table.operation, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get errorMessage => $composableBuilder(
      column: $table.errorMessage, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get errorCode => $composableBuilder(
      column: $table.errorCode, builder: (column) => ColumnFilters(column));

  ColumnFilters<int> get retryCount => $composableBuilder(
      column: $table.retryCount, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get deviceId => $composableBuilder(
      column: $table.deviceId, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get appVersion => $composableBuilder(
      column: $table.appVersion, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get buildNumber => $composableBuilder(
      column: $table.buildNumber, builder: (column) => ColumnFilters(column));

  ColumnFilters<DateTime> get timestamp => $composableBuilder(
      column: $table.timestamp, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get syncStatus => $composableBuilder(
      column: $table.syncStatus, builder: (column) => ColumnFilters(column));

  ColumnFilters<DateTime> get syncedAt => $composableBuilder(
      column: $table.syncedAt, builder: (column) => ColumnFilters(column));

  $$TimestampSyncTableFilterComposer get timestampId {
    final $$TimestampSyncTableFilterComposer composer = $composerBuilder(
        composer: this,
        getCurrentColumn: (t) => t.timestampId,
        referencedTable: $db.timestampSync,
        getReferencedColumn: (t) => t.id,
        builder: (joinBuilder,
                {$addJoinBuilderToRootComposer,
                $removeJoinBuilderFromRootComposer}) =>
            $$TimestampSyncTableFilterComposer(
              $db: $db,
              $table: $db.timestampSync,
              $addJoinBuilderToRootComposer: $addJoinBuilderToRootComposer,
              joinBuilder: joinBuilder,
              $removeJoinBuilderFromRootComposer:
                  $removeJoinBuilderFromRootComposer,
            ));
    return composer;
  }
}

class $$TimestampErrorLogTableOrderingComposer
    extends Composer<_$AppDatabase, $TimestampErrorLogTable> {
  $$TimestampErrorLogTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<int> get id => $composableBuilder(
      column: $table.id, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get operation => $composableBuilder(
      column: $table.operation, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get errorMessage => $composableBuilder(
      column: $table.errorMessage,
      builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get errorCode => $composableBuilder(
      column: $table.errorCode, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<int> get retryCount => $composableBuilder(
      column: $table.retryCount, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get deviceId => $composableBuilder(
      column: $table.deviceId, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get appVersion => $composableBuilder(
      column: $table.appVersion, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get buildNumber => $composableBuilder(
      column: $table.buildNumber, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<DateTime> get timestamp => $composableBuilder(
      column: $table.timestamp, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get syncStatus => $composableBuilder(
      column: $table.syncStatus, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<DateTime> get syncedAt => $composableBuilder(
      column: $table.syncedAt, builder: (column) => ColumnOrderings(column));

  $$TimestampSyncTableOrderingComposer get timestampId {
    final $$TimestampSyncTableOrderingComposer composer = $composerBuilder(
        composer: this,
        getCurrentColumn: (t) => t.timestampId,
        referencedTable: $db.timestampSync,
        getReferencedColumn: (t) => t.id,
        builder: (joinBuilder,
                {$addJoinBuilderToRootComposer,
                $removeJoinBuilderFromRootComposer}) =>
            $$TimestampSyncTableOrderingComposer(
              $db: $db,
              $table: $db.timestampSync,
              $addJoinBuilderToRootComposer: $addJoinBuilderToRootComposer,
              joinBuilder: joinBuilder,
              $removeJoinBuilderFromRootComposer:
                  $removeJoinBuilderFromRootComposer,
            ));
    return composer;
  }
}

class $$TimestampErrorLogTableAnnotationComposer
    extends Composer<_$AppDatabase, $TimestampErrorLogTable> {
  $$TimestampErrorLogTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<int> get id =>
      $composableBuilder(column: $table.id, builder: (column) => column);

  GeneratedColumn<String> get operation =>
      $composableBuilder(column: $table.operation, builder: (column) => column);

  GeneratedColumn<String> get errorMessage => $composableBuilder(
      column: $table.errorMessage, builder: (column) => column);

  GeneratedColumn<String> get errorCode =>
      $composableBuilder(column: $table.errorCode, builder: (column) => column);

  GeneratedColumn<int> get retryCount => $composableBuilder(
      column: $table.retryCount, builder: (column) => column);

  GeneratedColumn<String> get deviceId =>
      $composableBuilder(column: $table.deviceId, builder: (column) => column);

  GeneratedColumn<String> get appVersion => $composableBuilder(
      column: $table.appVersion, builder: (column) => column);

  GeneratedColumn<String> get buildNumber => $composableBuilder(
      column: $table.buildNumber, builder: (column) => column);

  GeneratedColumn<DateTime> get timestamp =>
      $composableBuilder(column: $table.timestamp, builder: (column) => column);

  GeneratedColumn<String> get syncStatus => $composableBuilder(
      column: $table.syncStatus, builder: (column) => column);

  GeneratedColumn<DateTime> get syncedAt =>
      $composableBuilder(column: $table.syncedAt, builder: (column) => column);

  $$TimestampSyncTableAnnotationComposer get timestampId {
    final $$TimestampSyncTableAnnotationComposer composer = $composerBuilder(
        composer: this,
        getCurrentColumn: (t) => t.timestampId,
        referencedTable: $db.timestampSync,
        getReferencedColumn: (t) => t.id,
        builder: (joinBuilder,
                {$addJoinBuilderToRootComposer,
                $removeJoinBuilderFromRootComposer}) =>
            $$TimestampSyncTableAnnotationComposer(
              $db: $db,
              $table: $db.timestampSync,
              $addJoinBuilderToRootComposer: $addJoinBuilderToRootComposer,
              joinBuilder: joinBuilder,
              $removeJoinBuilderFromRootComposer:
                  $removeJoinBuilderFromRootComposer,
            ));
    return composer;
  }
}

class $$TimestampErrorLogTableTableManager extends RootTableManager<
    _$AppDatabase,
    $TimestampErrorLogTable,
    TimestampErrorLogData,
    $$TimestampErrorLogTableFilterComposer,
    $$TimestampErrorLogTableOrderingComposer,
    $$TimestampErrorLogTableAnnotationComposer,
    $$TimestampErrorLogTableCreateCompanionBuilder,
    $$TimestampErrorLogTableUpdateCompanionBuilder,
    (TimestampErrorLogData, $$TimestampErrorLogTableReferences),
    TimestampErrorLogData,
    PrefetchHooks Function({bool timestampId})> {
  $$TimestampErrorLogTableTableManager(
      _$AppDatabase db, $TimestampErrorLogTable table)
      : super(TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () =>
              $$TimestampErrorLogTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () =>
              $$TimestampErrorLogTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () =>
              $$TimestampErrorLogTableAnnotationComposer(
                  $db: db, $table: table),
          updateCompanionCallback: ({
            Value<int> id = const Value.absent(),
            Value<int> timestampId = const Value.absent(),
            Value<String> operation = const Value.absent(),
            Value<String?> errorMessage = const Value.absent(),
            Value<String?> errorCode = const Value.absent(),
            Value<int> retryCount = const Value.absent(),
            Value<String?> deviceId = const Value.absent(),
            Value<String?> appVersion = const Value.absent(),
            Value<String?> buildNumber = const Value.absent(),
            Value<DateTime> timestamp = const Value.absent(),
            Value<String> syncStatus = const Value.absent(),
            Value<DateTime?> syncedAt = const Value.absent(),
          }) =>
              TimestampErrorLogCompanion(
            id: id,
            timestampId: timestampId,
            operation: operation,
            errorMessage: errorMessage,
            errorCode: errorCode,
            retryCount: retryCount,
            deviceId: deviceId,
            appVersion: appVersion,
            buildNumber: buildNumber,
            timestamp: timestamp,
            syncStatus: syncStatus,
            syncedAt: syncedAt,
          ),
          createCompanionCallback: ({
            Value<int> id = const Value.absent(),
            required int timestampId,
            required String operation,
            Value<String?> errorMessage = const Value.absent(),
            Value<String?> errorCode = const Value.absent(),
            Value<int> retryCount = const Value.absent(),
            Value<String?> deviceId = const Value.absent(),
            Value<String?> appVersion = const Value.absent(),
            Value<String?> buildNumber = const Value.absent(),
            Value<DateTime> timestamp = const Value.absent(),
            Value<String> syncStatus = const Value.absent(),
            Value<DateTime?> syncedAt = const Value.absent(),
          }) =>
              TimestampErrorLogCompanion.insert(
            id: id,
            timestampId: timestampId,
            operation: operation,
            errorMessage: errorMessage,
            errorCode: errorCode,
            retryCount: retryCount,
            deviceId: deviceId,
            appVersion: appVersion,
            buildNumber: buildNumber,
            timestamp: timestamp,
            syncStatus: syncStatus,
            syncedAt: syncedAt,
          ),
          withReferenceMapper: (p0) => p0
              .map((e) => (
                    e.readTable(table),
                    $$TimestampErrorLogTableReferences(db, table, e)
                  ))
              .toList(),
          prefetchHooksCallback: ({timestampId = false}) {
            return PrefetchHooks(
              db: db,
              explicitlyWatchedTables: [],
              addJoins: <
                  T extends TableManagerState<
                      dynamic,
                      dynamic,
                      dynamic,
                      dynamic,
                      dynamic,
                      dynamic,
                      dynamic,
                      dynamic,
                      dynamic,
                      dynamic,
                      dynamic>>(state) {
                if (timestampId) {
                  state = state.withJoin(
                    currentTable: table,
                    currentColumn: table.timestampId,
                    referencedTable: $$TimestampErrorLogTableReferences
                        ._timestampIdTable(db),
                    referencedColumn: $$TimestampErrorLogTableReferences
                        ._timestampIdTable(db)
                        .id,
                  ) as T;
                }

                return state;
              },
              getPrefetchedDataCallback: (items) async {
                return [];
              },
            );
          },
        ));
}

typedef $$TimestampErrorLogTableProcessedTableManager = ProcessedTableManager<
    _$AppDatabase,
    $TimestampErrorLogTable,
    TimestampErrorLogData,
    $$TimestampErrorLogTableFilterComposer,
    $$TimestampErrorLogTableOrderingComposer,
    $$TimestampErrorLogTableAnnotationComposer,
    $$TimestampErrorLogTableCreateCompanionBuilder,
    $$TimestampErrorLogTableUpdateCompanionBuilder,
    (TimestampErrorLogData, $$TimestampErrorLogTableReferences),
    TimestampErrorLogData,
    PrefetchHooks Function({bool timestampId})>;
typedef $$LogsTableTableCreateCompanionBuilder = LogsTableCompanion Function({
  Value<int> id,
  required String message,
  required String level,
  required DateTime timestamp,
  Value<String?> error,
  Value<String?> stackTrace,
  Value<String?> loggerName,
  Value<String?> category,
  Value<String?> origin,
  Value<String?> workerName,
  Value<String?> correlationId,
  Value<String?> data,
});
typedef $$LogsTableTableUpdateCompanionBuilder = LogsTableCompanion Function({
  Value<int> id,
  Value<String> message,
  Value<String> level,
  Value<DateTime> timestamp,
  Value<String?> error,
  Value<String?> stackTrace,
  Value<String?> loggerName,
  Value<String?> category,
  Value<String?> origin,
  Value<String?> workerName,
  Value<String?> correlationId,
  Value<String?> data,
});

class $$LogsTableTableFilterComposer
    extends Composer<_$AppDatabase, $LogsTableTable> {
  $$LogsTableTableFilterComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnFilters<int> get id => $composableBuilder(
      column: $table.id, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get message => $composableBuilder(
      column: $table.message, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get level => $composableBuilder(
      column: $table.level, builder: (column) => ColumnFilters(column));

  ColumnFilters<DateTime> get timestamp => $composableBuilder(
      column: $table.timestamp, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get error => $composableBuilder(
      column: $table.error, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get stackTrace => $composableBuilder(
      column: $table.stackTrace, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get loggerName => $composableBuilder(
      column: $table.loggerName, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get category => $composableBuilder(
      column: $table.category, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get origin => $composableBuilder(
      column: $table.origin, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get workerName => $composableBuilder(
      column: $table.workerName, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get correlationId => $composableBuilder(
      column: $table.correlationId, builder: (column) => ColumnFilters(column));

  ColumnFilters<String> get data => $composableBuilder(
      column: $table.data, builder: (column) => ColumnFilters(column));
}

class $$LogsTableTableOrderingComposer
    extends Composer<_$AppDatabase, $LogsTableTable> {
  $$LogsTableTableOrderingComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  ColumnOrderings<int> get id => $composableBuilder(
      column: $table.id, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get message => $composableBuilder(
      column: $table.message, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get level => $composableBuilder(
      column: $table.level, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<DateTime> get timestamp => $composableBuilder(
      column: $table.timestamp, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get error => $composableBuilder(
      column: $table.error, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get stackTrace => $composableBuilder(
      column: $table.stackTrace, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get loggerName => $composableBuilder(
      column: $table.loggerName, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get category => $composableBuilder(
      column: $table.category, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get origin => $composableBuilder(
      column: $table.origin, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get workerName => $composableBuilder(
      column: $table.workerName, builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get correlationId => $composableBuilder(
      column: $table.correlationId,
      builder: (column) => ColumnOrderings(column));

  ColumnOrderings<String> get data => $composableBuilder(
      column: $table.data, builder: (column) => ColumnOrderings(column));
}

class $$LogsTableTableAnnotationComposer
    extends Composer<_$AppDatabase, $LogsTableTable> {
  $$LogsTableTableAnnotationComposer({
    required super.$db,
    required super.$table,
    super.joinBuilder,
    super.$addJoinBuilderToRootComposer,
    super.$removeJoinBuilderFromRootComposer,
  });
  GeneratedColumn<int> get id =>
      $composableBuilder(column: $table.id, builder: (column) => column);

  GeneratedColumn<String> get message =>
      $composableBuilder(column: $table.message, builder: (column) => column);

  GeneratedColumn<String> get level =>
      $composableBuilder(column: $table.level, builder: (column) => column);

  GeneratedColumn<DateTime> get timestamp =>
      $composableBuilder(column: $table.timestamp, builder: (column) => column);

  GeneratedColumn<String> get error =>
      $composableBuilder(column: $table.error, builder: (column) => column);

  GeneratedColumn<String> get stackTrace => $composableBuilder(
      column: $table.stackTrace, builder: (column) => column);

  GeneratedColumn<String> get loggerName => $composableBuilder(
      column: $table.loggerName, builder: (column) => column);

  GeneratedColumn<String> get category =>
      $composableBuilder(column: $table.category, builder: (column) => column);

  GeneratedColumn<String> get origin =>
      $composableBuilder(column: $table.origin, builder: (column) => column);

  GeneratedColumn<String> get workerName => $composableBuilder(
      column: $table.workerName, builder: (column) => column);

  GeneratedColumn<String> get correlationId => $composableBuilder(
      column: $table.correlationId, builder: (column) => column);

  GeneratedColumn<String> get data =>
      $composableBuilder(column: $table.data, builder: (column) => column);
}

class $$LogsTableTableTableManager extends RootTableManager<
    _$AppDatabase,
    $LogsTableTable,
    LogEntryData,
    $$LogsTableTableFilterComposer,
    $$LogsTableTableOrderingComposer,
    $$LogsTableTableAnnotationComposer,
    $$LogsTableTableCreateCompanionBuilder,
    $$LogsTableTableUpdateCompanionBuilder,
    (
      LogEntryData,
      BaseReferences<_$AppDatabase, $LogsTableTable, LogEntryData>
    ),
    LogEntryData,
    PrefetchHooks Function()> {
  $$LogsTableTableTableManager(_$AppDatabase db, $LogsTableTable table)
      : super(TableManagerState(
          db: db,
          table: table,
          createFilteringComposer: () =>
              $$LogsTableTableFilterComposer($db: db, $table: table),
          createOrderingComposer: () =>
              $$LogsTableTableOrderingComposer($db: db, $table: table),
          createComputedFieldComposer: () =>
              $$LogsTableTableAnnotationComposer($db: db, $table: table),
          updateCompanionCallback: ({
            Value<int> id = const Value.absent(),
            Value<String> message = const Value.absent(),
            Value<String> level = const Value.absent(),
            Value<DateTime> timestamp = const Value.absent(),
            Value<String?> error = const Value.absent(),
            Value<String?> stackTrace = const Value.absent(),
            Value<String?> loggerName = const Value.absent(),
            Value<String?> category = const Value.absent(),
            Value<String?> origin = const Value.absent(),
            Value<String?> workerName = const Value.absent(),
            Value<String?> correlationId = const Value.absent(),
            Value<String?> data = const Value.absent(),
          }) =>
              LogsTableCompanion(
            id: id,
            message: message,
            level: level,
            timestamp: timestamp,
            error: error,
            stackTrace: stackTrace,
            loggerName: loggerName,
            category: category,
            origin: origin,
            workerName: workerName,
            correlationId: correlationId,
            data: data,
          ),
          createCompanionCallback: ({
            Value<int> id = const Value.absent(),
            required String message,
            required String level,
            required DateTime timestamp,
            Value<String?> error = const Value.absent(),
            Value<String?> stackTrace = const Value.absent(),
            Value<String?> loggerName = const Value.absent(),
            Value<String?> category = const Value.absent(),
            Value<String?> origin = const Value.absent(),
            Value<String?> workerName = const Value.absent(),
            Value<String?> correlationId = const Value.absent(),
            Value<String?> data = const Value.absent(),
          }) =>
              LogsTableCompanion.insert(
            id: id,
            message: message,
            level: level,
            timestamp: timestamp,
            error: error,
            stackTrace: stackTrace,
            loggerName: loggerName,
            category: category,
            origin: origin,
            workerName: workerName,
            correlationId: correlationId,
            data: data,
          ),
          withReferenceMapper: (p0) => p0
              .map((e) => (e.readTable(table), BaseReferences(db, table, e)))
              .toList(),
          prefetchHooksCallback: null,
        ));
}

typedef $$LogsTableTableProcessedTableManager = ProcessedTableManager<
    _$AppDatabase,
    $LogsTableTable,
    LogEntryData,
    $$LogsTableTableFilterComposer,
    $$LogsTableTableOrderingComposer,
    $$LogsTableTableAnnotationComposer,
    $$LogsTableTableCreateCompanionBuilder,
    $$LogsTableTableUpdateCompanionBuilder,
    (
      LogEntryData,
      BaseReferences<_$AppDatabase, $LogsTableTable, LogEntryData>
    ),
    LogEntryData,
    PrefetchHooks Function()>;

class $AppDatabaseManager {
  final _$AppDatabase _db;
  $AppDatabaseManager(this._db);
  $$SyncQueueTableTableManager get syncQueue =>
      $$SyncQueueTableTableManager(_db, _db.syncQueue);
  $$TimestampTypeTableTableManager get timestampType =>
      $$TimestampTypeTableTableManager(_db, _db.timestampType);
  $$TimestampStatusTableTableManager get timestampStatus =>
      $$TimestampStatusTableTableManager(_db, _db.timestampStatus);
  $$TimestampSyncTableTableManager get timestampSync =>
      $$TimestampSyncTableTableManager(_db, _db.timestampSync);
  $$TimestampJustificationTableTableManager get timestampJustification =>
      $$TimestampJustificationTableTableManager(
          _db, _db.timestampJustification);
  $$TimestampPositionTableTableManager get timestampPosition =>
      $$TimestampPositionTableTableManager(_db, _db.timestampPosition);
  $$TimestampErrorLogTableTableManager get timestampErrorLog =>
      $$TimestampErrorLogTableTableManager(_db, _db.timestampErrorLog);
  $$LogsTableTableTableManager get logsTable =>
      $$LogsTableTableTableManager(_db, _db.logsTable);
}
