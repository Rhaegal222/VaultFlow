// GENERATED CODE - DO NOT MODIFY BY HAND
// coverage:ignore-file
// ignore_for_file: type=lint
// ignore_for_file: unused_element, deprecated_member_use, deprecated_member_use_from_same_package, use_function_type_syntax_for_parameters, unnecessary_const, avoid_init_to_null, invalid_override_different_default_values_named, prefer_expression_function_bodies, annotate_overrides, invalid_annotation_target, unnecessary_question_mark

part of 'time_models.dart';

// **************************************************************************
// FreezedGenerator
// **************************************************************************

// dart format off
T _$identity<T>(T value) => value;

/// @nodoc
mixin _$TimeState {
  @JsonKey(name: 'server_time')
  String get serverTime;
  @JsonKey(name: 'timezone')
  String get timezone;
  @JsonKey(name: 'is_dst')
  bool get isDst;
  @JsonKey(name: 'offset')
  String get offset;
  @JsonKey(name: 'server_timestamp')
  String get serverTimestamp;

  /// Create a copy of TimeState
  /// with the given fields replaced by the non-null parameter values.
  @JsonKey(includeFromJson: false, includeToJson: false)
  @pragma('vm:prefer-inline')
  $TimeStateCopyWith<TimeState> get copyWith =>
      _$TimeStateCopyWithImpl<TimeState>(this as TimeState, _$identity);

  /// Serializes this TimeState to a JSON map.
  Map<String, dynamic> toJson();

  @override
  bool operator ==(Object other) {
    return identical(this, other) ||
        (other.runtimeType == runtimeType &&
            other is TimeState &&
            (identical(other.serverTime, serverTime) ||
                other.serverTime == serverTime) &&
            (identical(other.timezone, timezone) ||
                other.timezone == timezone) &&
            (identical(other.isDst, isDst) || other.isDst == isDst) &&
            (identical(other.offset, offset) || other.offset == offset) &&
            (identical(other.serverTimestamp, serverTimestamp) ||
                other.serverTimestamp == serverTimestamp));
  }

  @JsonKey(includeFromJson: false, includeToJson: false)
  @override
  int get hashCode => Object.hash(
      runtimeType, serverTime, timezone, isDst, offset, serverTimestamp);

  @override
  String toString() {
    return 'TimeState(serverTime: $serverTime, timezone: $timezone, isDst: $isDst, offset: $offset, serverTimestamp: $serverTimestamp)';
  }
}

/// @nodoc
abstract mixin class $TimeStateCopyWith<$Res> {
  factory $TimeStateCopyWith(TimeState value, $Res Function(TimeState) _then) =
      _$TimeStateCopyWithImpl;
  @useResult
  $Res call(
      {@JsonKey(name: 'server_time') String serverTime,
      @JsonKey(name: 'timezone') String timezone,
      @JsonKey(name: 'is_dst') bool isDst,
      @JsonKey(name: 'offset') String offset,
      @JsonKey(name: 'server_timestamp') String serverTimestamp});
}

/// @nodoc
class _$TimeStateCopyWithImpl<$Res> implements $TimeStateCopyWith<$Res> {
  _$TimeStateCopyWithImpl(this._self, this._then);

  final TimeState _self;
  final $Res Function(TimeState) _then;

  /// Create a copy of TimeState
  /// with the given fields replaced by the non-null parameter values.
  @pragma('vm:prefer-inline')
  @override
  $Res call({
    Object? serverTime = null,
    Object? timezone = null,
    Object? isDst = null,
    Object? offset = null,
    Object? serverTimestamp = null,
  }) {
    return _then(_self.copyWith(
      serverTime: null == serverTime
          ? _self.serverTime
          : serverTime // ignore: cast_nullable_to_non_nullable
              as String,
      timezone: null == timezone
          ? _self.timezone
          : timezone // ignore: cast_nullable_to_non_nullable
              as String,
      isDst: null == isDst
          ? _self.isDst
          : isDst // ignore: cast_nullable_to_non_nullable
              as bool,
      offset: null == offset
          ? _self.offset
          : offset // ignore: cast_nullable_to_non_nullable
              as String,
      serverTimestamp: null == serverTimestamp
          ? _self.serverTimestamp
          : serverTimestamp // ignore: cast_nullable_to_non_nullable
              as String,
    ));
  }
}

/// Adds pattern-matching-related methods to [TimeState].
extension TimeStatePatterns on TimeState {
  /// A variant of `map` that fallback to returning `orElse`.
  ///
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case final Subclass value:
  ///     return ...;
  ///   case _:
  ///     return orElse();
  /// }
  /// ```

  @optionalTypeArgs
  TResult maybeMap<TResult extends Object?>(
    TResult Function(_TimeState value)? $default, {
    required TResult orElse(),
  }) {
    final _that = this;
    switch (_that) {
      case _TimeState() when $default != null:
        return $default(_that);
      case _:
        return orElse();
    }
  }

  /// A `switch`-like method, using callbacks.
  ///
  /// Callbacks receives the raw object, upcasted.
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case final Subclass value:
  ///     return ...;
  ///   case final Subclass2 value:
  ///     return ...;
  /// }
  /// ```

  @optionalTypeArgs
  TResult map<TResult extends Object?>(
    TResult Function(_TimeState value) $default,
  ) {
    final _that = this;
    switch (_that) {
      case _TimeState():
        return $default(_that);
      case _:
        throw StateError('Unexpected subclass');
    }
  }

  /// A variant of `map` that fallback to returning `null`.
  ///
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case final Subclass value:
  ///     return ...;
  ///   case _:
  ///     return null;
  /// }
  /// ```

  @optionalTypeArgs
  TResult? mapOrNull<TResult extends Object?>(
    TResult? Function(_TimeState value)? $default,
  ) {
    final _that = this;
    switch (_that) {
      case _TimeState() when $default != null:
        return $default(_that);
      case _:
        return null;
    }
  }

  /// A variant of `when` that fallback to an `orElse` callback.
  ///
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case Subclass(:final field):
  ///     return ...;
  ///   case _:
  ///     return orElse();
  /// }
  /// ```

  @optionalTypeArgs
  TResult maybeWhen<TResult extends Object?>(
    TResult Function(
            @JsonKey(name: 'server_time') String serverTime,
            @JsonKey(name: 'timezone') String timezone,
            @JsonKey(name: 'is_dst') bool isDst,
            @JsonKey(name: 'offset') String offset,
            @JsonKey(name: 'server_timestamp') String serverTimestamp)?
        $default, {
    required TResult orElse(),
  }) {
    final _that = this;
    switch (_that) {
      case _TimeState() when $default != null:
        return $default(_that.serverTime, _that.timezone, _that.isDst,
            _that.offset, _that.serverTimestamp);
      case _:
        return orElse();
    }
  }

  /// A `switch`-like method, using callbacks.
  ///
  /// As opposed to `map`, this offers destructuring.
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case Subclass(:final field):
  ///     return ...;
  ///   case Subclass2(:final field2):
  ///     return ...;
  /// }
  /// ```

  @optionalTypeArgs
  TResult when<TResult extends Object?>(
    TResult Function(
            @JsonKey(name: 'server_time') String serverTime,
            @JsonKey(name: 'timezone') String timezone,
            @JsonKey(name: 'is_dst') bool isDst,
            @JsonKey(name: 'offset') String offset,
            @JsonKey(name: 'server_timestamp') String serverTimestamp)
        $default,
  ) {
    final _that = this;
    switch (_that) {
      case _TimeState():
        return $default(_that.serverTime, _that.timezone, _that.isDst,
            _that.offset, _that.serverTimestamp);
      case _:
        throw StateError('Unexpected subclass');
    }
  }

  /// A variant of `when` that fallback to returning `null`
  ///
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case Subclass(:final field):
  ///     return ...;
  ///   case _:
  ///     return null;
  /// }
  /// ```

  @optionalTypeArgs
  TResult? whenOrNull<TResult extends Object?>(
    TResult? Function(
            @JsonKey(name: 'server_time') String serverTime,
            @JsonKey(name: 'timezone') String timezone,
            @JsonKey(name: 'is_dst') bool isDst,
            @JsonKey(name: 'offset') String offset,
            @JsonKey(name: 'server_timestamp') String serverTimestamp)?
        $default,
  ) {
    final _that = this;
    switch (_that) {
      case _TimeState() when $default != null:
        return $default(_that.serverTime, _that.timezone, _that.isDst,
            _that.offset, _that.serverTimestamp);
      case _:
        return null;
    }
  }
}

/// @nodoc
@JsonSerializable()
class _TimeState implements TimeState {
  const _TimeState(
      {@JsonKey(name: 'server_time') required this.serverTime,
      @JsonKey(name: 'timezone') required this.timezone,
      @JsonKey(name: 'is_dst') required this.isDst,
      @JsonKey(name: 'offset') required this.offset,
      @JsonKey(name: 'server_timestamp') required this.serverTimestamp});
  factory _TimeState.fromJson(Map<String, dynamic> json) =>
      _$TimeStateFromJson(json);

  @override
  @JsonKey(name: 'server_time')
  final String serverTime;
  @override
  @JsonKey(name: 'timezone')
  final String timezone;
  @override
  @JsonKey(name: 'is_dst')
  final bool isDst;
  @override
  @JsonKey(name: 'offset')
  final String offset;
  @override
  @JsonKey(name: 'server_timestamp')
  final String serverTimestamp;

  /// Create a copy of TimeState
  /// with the given fields replaced by the non-null parameter values.
  @override
  @JsonKey(includeFromJson: false, includeToJson: false)
  @pragma('vm:prefer-inline')
  _$TimeStateCopyWith<_TimeState> get copyWith =>
      __$TimeStateCopyWithImpl<_TimeState>(this, _$identity);

  @override
  Map<String, dynamic> toJson() {
    return _$TimeStateToJson(
      this,
    );
  }

  @override
  bool operator ==(Object other) {
    return identical(this, other) ||
        (other.runtimeType == runtimeType &&
            other is _TimeState &&
            (identical(other.serverTime, serverTime) ||
                other.serverTime == serverTime) &&
            (identical(other.timezone, timezone) ||
                other.timezone == timezone) &&
            (identical(other.isDst, isDst) || other.isDst == isDst) &&
            (identical(other.offset, offset) || other.offset == offset) &&
            (identical(other.serverTimestamp, serverTimestamp) ||
                other.serverTimestamp == serverTimestamp));
  }

  @JsonKey(includeFromJson: false, includeToJson: false)
  @override
  int get hashCode => Object.hash(
      runtimeType, serverTime, timezone, isDst, offset, serverTimestamp);

  @override
  String toString() {
    return 'TimeState(serverTime: $serverTime, timezone: $timezone, isDst: $isDst, offset: $offset, serverTimestamp: $serverTimestamp)';
  }
}

/// @nodoc
abstract mixin class _$TimeStateCopyWith<$Res>
    implements $TimeStateCopyWith<$Res> {
  factory _$TimeStateCopyWith(
          _TimeState value, $Res Function(_TimeState) _then) =
      __$TimeStateCopyWithImpl;
  @override
  @useResult
  $Res call(
      {@JsonKey(name: 'server_time') String serverTime,
      @JsonKey(name: 'timezone') String timezone,
      @JsonKey(name: 'is_dst') bool isDst,
      @JsonKey(name: 'offset') String offset,
      @JsonKey(name: 'server_timestamp') String serverTimestamp});
}

/// @nodoc
class __$TimeStateCopyWithImpl<$Res> implements _$TimeStateCopyWith<$Res> {
  __$TimeStateCopyWithImpl(this._self, this._then);

  final _TimeState _self;
  final $Res Function(_TimeState) _then;

  /// Create a copy of TimeState
  /// with the given fields replaced by the non-null parameter values.
  @override
  @pragma('vm:prefer-inline')
  $Res call({
    Object? serverTime = null,
    Object? timezone = null,
    Object? isDst = null,
    Object? offset = null,
    Object? serverTimestamp = null,
  }) {
    return _then(_TimeState(
      serverTime: null == serverTime
          ? _self.serverTime
          : serverTime // ignore: cast_nullable_to_non_nullable
              as String,
      timezone: null == timezone
          ? _self.timezone
          : timezone // ignore: cast_nullable_to_non_nullable
              as String,
      isDst: null == isDst
          ? _self.isDst
          : isDst // ignore: cast_nullable_to_non_nullable
              as bool,
      offset: null == offset
          ? _self.offset
          : offset // ignore: cast_nullable_to_non_nullable
              as String,
      serverTimestamp: null == serverTimestamp
          ? _self.serverTimestamp
          : serverTimestamp // ignore: cast_nullable_to_non_nullable
              as String,
    ));
  }
}

/// @nodoc
mixin _$TimeDetailed {
// Base uniforme
  @JsonKey(name: 'server_time')
  String get serverTime;
  @JsonKey(name: 'timezone')
  String get timezone;
  @JsonKey(name: 'is_dst')
  bool get isDst;
  @JsonKey(name: 'offset')
  String get offset;
  @JsonKey(name: 'server_timestamp')
  String get serverTimestamp; // Extra di debug
  TimeDebugInfo? get debug; // Info server
  @JsonKey(name: 'server_info')
  ServerInfo? get serverInfo;

  /// Create a copy of TimeDetailed
  /// with the given fields replaced by the non-null parameter values.
  @JsonKey(includeFromJson: false, includeToJson: false)
  @pragma('vm:prefer-inline')
  $TimeDetailedCopyWith<TimeDetailed> get copyWith =>
      _$TimeDetailedCopyWithImpl<TimeDetailed>(
          this as TimeDetailed, _$identity);

  /// Serializes this TimeDetailed to a JSON map.
  Map<String, dynamic> toJson();

  @override
  bool operator ==(Object other) {
    return identical(this, other) ||
        (other.runtimeType == runtimeType &&
            other is TimeDetailed &&
            (identical(other.serverTime, serverTime) ||
                other.serverTime == serverTime) &&
            (identical(other.timezone, timezone) ||
                other.timezone == timezone) &&
            (identical(other.isDst, isDst) || other.isDst == isDst) &&
            (identical(other.offset, offset) || other.offset == offset) &&
            (identical(other.serverTimestamp, serverTimestamp) ||
                other.serverTimestamp == serverTimestamp) &&
            (identical(other.debug, debug) || other.debug == debug) &&
            (identical(other.serverInfo, serverInfo) ||
                other.serverInfo == serverInfo));
  }

  @JsonKey(includeFromJson: false, includeToJson: false)
  @override
  int get hashCode => Object.hash(runtimeType, serverTime, timezone, isDst,
      offset, serverTimestamp, debug, serverInfo);

  @override
  String toString() {
    return 'TimeDetailed(serverTime: $serverTime, timezone: $timezone, isDst: $isDst, offset: $offset, serverTimestamp: $serverTimestamp, debug: $debug, serverInfo: $serverInfo)';
  }
}

/// @nodoc
abstract mixin class $TimeDetailedCopyWith<$Res> {
  factory $TimeDetailedCopyWith(
          TimeDetailed value, $Res Function(TimeDetailed) _then) =
      _$TimeDetailedCopyWithImpl;
  @useResult
  $Res call(
      {@JsonKey(name: 'server_time') String serverTime,
      @JsonKey(name: 'timezone') String timezone,
      @JsonKey(name: 'is_dst') bool isDst,
      @JsonKey(name: 'offset') String offset,
      @JsonKey(name: 'server_timestamp') String serverTimestamp,
      TimeDebugInfo? debug,
      @JsonKey(name: 'server_info') ServerInfo? serverInfo});

  $TimeDebugInfoCopyWith<$Res>? get debug;
  $ServerInfoCopyWith<$Res>? get serverInfo;
}

/// @nodoc
class _$TimeDetailedCopyWithImpl<$Res> implements $TimeDetailedCopyWith<$Res> {
  _$TimeDetailedCopyWithImpl(this._self, this._then);

  final TimeDetailed _self;
  final $Res Function(TimeDetailed) _then;

  /// Create a copy of TimeDetailed
  /// with the given fields replaced by the non-null parameter values.
  @pragma('vm:prefer-inline')
  @override
  $Res call({
    Object? serverTime = null,
    Object? timezone = null,
    Object? isDst = null,
    Object? offset = null,
    Object? serverTimestamp = null,
    Object? debug = freezed,
    Object? serverInfo = freezed,
  }) {
    return _then(_self.copyWith(
      serverTime: null == serverTime
          ? _self.serverTime
          : serverTime // ignore: cast_nullable_to_non_nullable
              as String,
      timezone: null == timezone
          ? _self.timezone
          : timezone // ignore: cast_nullable_to_non_nullable
              as String,
      isDst: null == isDst
          ? _self.isDst
          : isDst // ignore: cast_nullable_to_non_nullable
              as bool,
      offset: null == offset
          ? _self.offset
          : offset // ignore: cast_nullable_to_non_nullable
              as String,
      serverTimestamp: null == serverTimestamp
          ? _self.serverTimestamp
          : serverTimestamp // ignore: cast_nullable_to_non_nullable
              as String,
      debug: freezed == debug
          ? _self.debug
          : debug // ignore: cast_nullable_to_non_nullable
              as TimeDebugInfo?,
      serverInfo: freezed == serverInfo
          ? _self.serverInfo
          : serverInfo // ignore: cast_nullable_to_non_nullable
              as ServerInfo?,
    ));
  }

  /// Create a copy of TimeDetailed
  /// with the given fields replaced by the non-null parameter values.
  @override
  @pragma('vm:prefer-inline')
  $TimeDebugInfoCopyWith<$Res>? get debug {
    if (_self.debug == null) {
      return null;
    }

    return $TimeDebugInfoCopyWith<$Res>(_self.debug!, (value) {
      return _then(_self.copyWith(debug: value));
    });
  }

  /// Create a copy of TimeDetailed
  /// with the given fields replaced by the non-null parameter values.
  @override
  @pragma('vm:prefer-inline')
  $ServerInfoCopyWith<$Res>? get serverInfo {
    if (_self.serverInfo == null) {
      return null;
    }

    return $ServerInfoCopyWith<$Res>(_self.serverInfo!, (value) {
      return _then(_self.copyWith(serverInfo: value));
    });
  }
}

/// Adds pattern-matching-related methods to [TimeDetailed].
extension TimeDetailedPatterns on TimeDetailed {
  /// A variant of `map` that fallback to returning `orElse`.
  ///
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case final Subclass value:
  ///     return ...;
  ///   case _:
  ///     return orElse();
  /// }
  /// ```

  @optionalTypeArgs
  TResult maybeMap<TResult extends Object?>(
    TResult Function(_TimeDetailed value)? $default, {
    required TResult orElse(),
  }) {
    final _that = this;
    switch (_that) {
      case _TimeDetailed() when $default != null:
        return $default(_that);
      case _:
        return orElse();
    }
  }

  /// A `switch`-like method, using callbacks.
  ///
  /// Callbacks receives the raw object, upcasted.
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case final Subclass value:
  ///     return ...;
  ///   case final Subclass2 value:
  ///     return ...;
  /// }
  /// ```

  @optionalTypeArgs
  TResult map<TResult extends Object?>(
    TResult Function(_TimeDetailed value) $default,
  ) {
    final _that = this;
    switch (_that) {
      case _TimeDetailed():
        return $default(_that);
      case _:
        throw StateError('Unexpected subclass');
    }
  }

  /// A variant of `map` that fallback to returning `null`.
  ///
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case final Subclass value:
  ///     return ...;
  ///   case _:
  ///     return null;
  /// }
  /// ```

  @optionalTypeArgs
  TResult? mapOrNull<TResult extends Object?>(
    TResult? Function(_TimeDetailed value)? $default,
  ) {
    final _that = this;
    switch (_that) {
      case _TimeDetailed() when $default != null:
        return $default(_that);
      case _:
        return null;
    }
  }

  /// A variant of `when` that fallback to an `orElse` callback.
  ///
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case Subclass(:final field):
  ///     return ...;
  ///   case _:
  ///     return orElse();
  /// }
  /// ```

  @optionalTypeArgs
  TResult maybeWhen<TResult extends Object?>(
    TResult Function(
            @JsonKey(name: 'server_time') String serverTime,
            @JsonKey(name: 'timezone') String timezone,
            @JsonKey(name: 'is_dst') bool isDst,
            @JsonKey(name: 'offset') String offset,
            @JsonKey(name: 'server_timestamp') String serverTimestamp,
            TimeDebugInfo? debug,
            @JsonKey(name: 'server_info') ServerInfo? serverInfo)?
        $default, {
    required TResult orElse(),
  }) {
    final _that = this;
    switch (_that) {
      case _TimeDetailed() when $default != null:
        return $default(_that.serverTime, _that.timezone, _that.isDst,
            _that.offset, _that.serverTimestamp, _that.debug, _that.serverInfo);
      case _:
        return orElse();
    }
  }

  /// A `switch`-like method, using callbacks.
  ///
  /// As opposed to `map`, this offers destructuring.
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case Subclass(:final field):
  ///     return ...;
  ///   case Subclass2(:final field2):
  ///     return ...;
  /// }
  /// ```

  @optionalTypeArgs
  TResult when<TResult extends Object?>(
    TResult Function(
            @JsonKey(name: 'server_time') String serverTime,
            @JsonKey(name: 'timezone') String timezone,
            @JsonKey(name: 'is_dst') bool isDst,
            @JsonKey(name: 'offset') String offset,
            @JsonKey(name: 'server_timestamp') String serverTimestamp,
            TimeDebugInfo? debug,
            @JsonKey(name: 'server_info') ServerInfo? serverInfo)
        $default,
  ) {
    final _that = this;
    switch (_that) {
      case _TimeDetailed():
        return $default(_that.serverTime, _that.timezone, _that.isDst,
            _that.offset, _that.serverTimestamp, _that.debug, _that.serverInfo);
      case _:
        throw StateError('Unexpected subclass');
    }
  }

  /// A variant of `when` that fallback to returning `null`
  ///
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case Subclass(:final field):
  ///     return ...;
  ///   case _:
  ///     return null;
  /// }
  /// ```

  @optionalTypeArgs
  TResult? whenOrNull<TResult extends Object?>(
    TResult? Function(
            @JsonKey(name: 'server_time') String serverTime,
            @JsonKey(name: 'timezone') String timezone,
            @JsonKey(name: 'is_dst') bool isDst,
            @JsonKey(name: 'offset') String offset,
            @JsonKey(name: 'server_timestamp') String serverTimestamp,
            TimeDebugInfo? debug,
            @JsonKey(name: 'server_info') ServerInfo? serverInfo)?
        $default,
  ) {
    final _that = this;
    switch (_that) {
      case _TimeDetailed() when $default != null:
        return $default(_that.serverTime, _that.timezone, _that.isDst,
            _that.offset, _that.serverTimestamp, _that.debug, _that.serverInfo);
      case _:
        return null;
    }
  }
}

/// @nodoc
@JsonSerializable()
class _TimeDetailed implements TimeDetailed {
  const _TimeDetailed(
      {@JsonKey(name: 'server_time') required this.serverTime,
      @JsonKey(name: 'timezone') required this.timezone,
      @JsonKey(name: 'is_dst') required this.isDst,
      @JsonKey(name: 'offset') required this.offset,
      @JsonKey(name: 'server_timestamp') required this.serverTimestamp,
      this.debug,
      @JsonKey(name: 'server_info') this.serverInfo});
  factory _TimeDetailed.fromJson(Map<String, dynamic> json) =>
      _$TimeDetailedFromJson(json);

// Base uniforme
  @override
  @JsonKey(name: 'server_time')
  final String serverTime;
  @override
  @JsonKey(name: 'timezone')
  final String timezone;
  @override
  @JsonKey(name: 'is_dst')
  final bool isDst;
  @override
  @JsonKey(name: 'offset')
  final String offset;
  @override
  @JsonKey(name: 'server_timestamp')
  final String serverTimestamp;
// Extra di debug
  @override
  final TimeDebugInfo? debug;
// Info server
  @override
  @JsonKey(name: 'server_info')
  final ServerInfo? serverInfo;

  /// Create a copy of TimeDetailed
  /// with the given fields replaced by the non-null parameter values.
  @override
  @JsonKey(includeFromJson: false, includeToJson: false)
  @pragma('vm:prefer-inline')
  _$TimeDetailedCopyWith<_TimeDetailed> get copyWith =>
      __$TimeDetailedCopyWithImpl<_TimeDetailed>(this, _$identity);

  @override
  Map<String, dynamic> toJson() {
    return _$TimeDetailedToJson(
      this,
    );
  }

  @override
  bool operator ==(Object other) {
    return identical(this, other) ||
        (other.runtimeType == runtimeType &&
            other is _TimeDetailed &&
            (identical(other.serverTime, serverTime) ||
                other.serverTime == serverTime) &&
            (identical(other.timezone, timezone) ||
                other.timezone == timezone) &&
            (identical(other.isDst, isDst) || other.isDst == isDst) &&
            (identical(other.offset, offset) || other.offset == offset) &&
            (identical(other.serverTimestamp, serverTimestamp) ||
                other.serverTimestamp == serverTimestamp) &&
            (identical(other.debug, debug) || other.debug == debug) &&
            (identical(other.serverInfo, serverInfo) ||
                other.serverInfo == serverInfo));
  }

  @JsonKey(includeFromJson: false, includeToJson: false)
  @override
  int get hashCode => Object.hash(runtimeType, serverTime, timezone, isDst,
      offset, serverTimestamp, debug, serverInfo);

  @override
  String toString() {
    return 'TimeDetailed(serverTime: $serverTime, timezone: $timezone, isDst: $isDst, offset: $offset, serverTimestamp: $serverTimestamp, debug: $debug, serverInfo: $serverInfo)';
  }
}

/// @nodoc
abstract mixin class _$TimeDetailedCopyWith<$Res>
    implements $TimeDetailedCopyWith<$Res> {
  factory _$TimeDetailedCopyWith(
          _TimeDetailed value, $Res Function(_TimeDetailed) _then) =
      __$TimeDetailedCopyWithImpl;
  @override
  @useResult
  $Res call(
      {@JsonKey(name: 'server_time') String serverTime,
      @JsonKey(name: 'timezone') String timezone,
      @JsonKey(name: 'is_dst') bool isDst,
      @JsonKey(name: 'offset') String offset,
      @JsonKey(name: 'server_timestamp') String serverTimestamp,
      TimeDebugInfo? debug,
      @JsonKey(name: 'server_info') ServerInfo? serverInfo});

  @override
  $TimeDebugInfoCopyWith<$Res>? get debug;
  @override
  $ServerInfoCopyWith<$Res>? get serverInfo;
}

/// @nodoc
class __$TimeDetailedCopyWithImpl<$Res>
    implements _$TimeDetailedCopyWith<$Res> {
  __$TimeDetailedCopyWithImpl(this._self, this._then);

  final _TimeDetailed _self;
  final $Res Function(_TimeDetailed) _then;

  /// Create a copy of TimeDetailed
  /// with the given fields replaced by the non-null parameter values.
  @override
  @pragma('vm:prefer-inline')
  $Res call({
    Object? serverTime = null,
    Object? timezone = null,
    Object? isDst = null,
    Object? offset = null,
    Object? serverTimestamp = null,
    Object? debug = freezed,
    Object? serverInfo = freezed,
  }) {
    return _then(_TimeDetailed(
      serverTime: null == serverTime
          ? _self.serverTime
          : serverTime // ignore: cast_nullable_to_non_nullable
              as String,
      timezone: null == timezone
          ? _self.timezone
          : timezone // ignore: cast_nullable_to_non_nullable
              as String,
      isDst: null == isDst
          ? _self.isDst
          : isDst // ignore: cast_nullable_to_non_nullable
              as bool,
      offset: null == offset
          ? _self.offset
          : offset // ignore: cast_nullable_to_non_nullable
              as String,
      serverTimestamp: null == serverTimestamp
          ? _self.serverTimestamp
          : serverTimestamp // ignore: cast_nullable_to_non_nullable
              as String,
      debug: freezed == debug
          ? _self.debug
          : debug // ignore: cast_nullable_to_non_nullable
              as TimeDebugInfo?,
      serverInfo: freezed == serverInfo
          ? _self.serverInfo
          : serverInfo // ignore: cast_nullable_to_non_nullable
              as ServerInfo?,
    ));
  }

  /// Create a copy of TimeDetailed
  /// with the given fields replaced by the non-null parameter values.
  @override
  @pragma('vm:prefer-inline')
  $TimeDebugInfoCopyWith<$Res>? get debug {
    if (_self.debug == null) {
      return null;
    }

    return $TimeDebugInfoCopyWith<$Res>(_self.debug!, (value) {
      return _then(_self.copyWith(debug: value));
    });
  }

  /// Create a copy of TimeDetailed
  /// with the given fields replaced by the non-null parameter values.
  @override
  @pragma('vm:prefer-inline')
  $ServerInfoCopyWith<$Res>? get serverInfo {
    if (_self.serverInfo == null) {
      return null;
    }

    return $ServerInfoCopyWith<$Res>(_self.serverInfo!, (value) {
      return _then(_self.copyWith(serverInfo: value));
    });
  }
}

/// @nodoc
mixin _$TimeDebugInfo {
  @JsonKey(name: 'formatted_date')
  String get formattedDate; // dd/MM/YYYY
  @JsonKey(name: 'formatted_time')
  String get formattedTime; // HH:mm:ss
  @JsonKey(name: 'day_of_week')
  String get dayOfWeek; // Monday
  @JsonKey(name: 'day_of_week_italian')
  String get dayOfWeekItalian;
  @JsonKey(name: 'week_number')
  int get weekNumber;
  @JsonKey(name: 'month_name')
  String get monthName; // February
  @JsonKey(name: 'month_name_italian')
  String get monthNameItalian;
  @JsonKey(name: 'unix_timestamp')
  int get unixTimestamp;
  @JsonKey(name: 'iso_date')
  String get isoDate; // YYYY-MM-DD
  @JsonKey(name: 'iso_time')
  String get isoTime; // HH:mm:ss
  @JsonKey(name: 'quarter')
  int get quarter; // 1..4
  @JsonKey(name: 'is_weekend')
  bool get isWeekend;
  @JsonKey(name: 'days_in_month')
  int get daysInMonth;

  /// Create a copy of TimeDebugInfo
  /// with the given fields replaced by the non-null parameter values.
  @JsonKey(includeFromJson: false, includeToJson: false)
  @pragma('vm:prefer-inline')
  $TimeDebugInfoCopyWith<TimeDebugInfo> get copyWith =>
      _$TimeDebugInfoCopyWithImpl<TimeDebugInfo>(
          this as TimeDebugInfo, _$identity);

  /// Serializes this TimeDebugInfo to a JSON map.
  Map<String, dynamic> toJson();

  @override
  bool operator ==(Object other) {
    return identical(this, other) ||
        (other.runtimeType == runtimeType &&
            other is TimeDebugInfo &&
            (identical(other.formattedDate, formattedDate) ||
                other.formattedDate == formattedDate) &&
            (identical(other.formattedTime, formattedTime) ||
                other.formattedTime == formattedTime) &&
            (identical(other.dayOfWeek, dayOfWeek) ||
                other.dayOfWeek == dayOfWeek) &&
            (identical(other.dayOfWeekItalian, dayOfWeekItalian) ||
                other.dayOfWeekItalian == dayOfWeekItalian) &&
            (identical(other.weekNumber, weekNumber) ||
                other.weekNumber == weekNumber) &&
            (identical(other.monthName, monthName) ||
                other.monthName == monthName) &&
            (identical(other.monthNameItalian, monthNameItalian) ||
                other.monthNameItalian == monthNameItalian) &&
            (identical(other.unixTimestamp, unixTimestamp) ||
                other.unixTimestamp == unixTimestamp) &&
            (identical(other.isoDate, isoDate) || other.isoDate == isoDate) &&
            (identical(other.isoTime, isoTime) || other.isoTime == isoTime) &&
            (identical(other.quarter, quarter) || other.quarter == quarter) &&
            (identical(other.isWeekend, isWeekend) ||
                other.isWeekend == isWeekend) &&
            (identical(other.daysInMonth, daysInMonth) ||
                other.daysInMonth == daysInMonth));
  }

  @JsonKey(includeFromJson: false, includeToJson: false)
  @override
  int get hashCode => Object.hash(
      runtimeType,
      formattedDate,
      formattedTime,
      dayOfWeek,
      dayOfWeekItalian,
      weekNumber,
      monthName,
      monthNameItalian,
      unixTimestamp,
      isoDate,
      isoTime,
      quarter,
      isWeekend,
      daysInMonth);

  @override
  String toString() {
    return 'TimeDebugInfo(formattedDate: $formattedDate, formattedTime: $formattedTime, dayOfWeek: $dayOfWeek, dayOfWeekItalian: $dayOfWeekItalian, weekNumber: $weekNumber, monthName: $monthName, monthNameItalian: $monthNameItalian, unixTimestamp: $unixTimestamp, isoDate: $isoDate, isoTime: $isoTime, quarter: $quarter, isWeekend: $isWeekend, daysInMonth: $daysInMonth)';
  }
}

/// @nodoc
abstract mixin class $TimeDebugInfoCopyWith<$Res> {
  factory $TimeDebugInfoCopyWith(
          TimeDebugInfo value, $Res Function(TimeDebugInfo) _then) =
      _$TimeDebugInfoCopyWithImpl;
  @useResult
  $Res call(
      {@JsonKey(name: 'formatted_date') String formattedDate,
      @JsonKey(name: 'formatted_time') String formattedTime,
      @JsonKey(name: 'day_of_week') String dayOfWeek,
      @JsonKey(name: 'day_of_week_italian') String dayOfWeekItalian,
      @JsonKey(name: 'week_number') int weekNumber,
      @JsonKey(name: 'month_name') String monthName,
      @JsonKey(name: 'month_name_italian') String monthNameItalian,
      @JsonKey(name: 'unix_timestamp') int unixTimestamp,
      @JsonKey(name: 'iso_date') String isoDate,
      @JsonKey(name: 'iso_time') String isoTime,
      @JsonKey(name: 'quarter') int quarter,
      @JsonKey(name: 'is_weekend') bool isWeekend,
      @JsonKey(name: 'days_in_month') int daysInMonth});
}

/// @nodoc
class _$TimeDebugInfoCopyWithImpl<$Res>
    implements $TimeDebugInfoCopyWith<$Res> {
  _$TimeDebugInfoCopyWithImpl(this._self, this._then);

  final TimeDebugInfo _self;
  final $Res Function(TimeDebugInfo) _then;

  /// Create a copy of TimeDebugInfo
  /// with the given fields replaced by the non-null parameter values.
  @pragma('vm:prefer-inline')
  @override
  $Res call({
    Object? formattedDate = null,
    Object? formattedTime = null,
    Object? dayOfWeek = null,
    Object? dayOfWeekItalian = null,
    Object? weekNumber = null,
    Object? monthName = null,
    Object? monthNameItalian = null,
    Object? unixTimestamp = null,
    Object? isoDate = null,
    Object? isoTime = null,
    Object? quarter = null,
    Object? isWeekend = null,
    Object? daysInMonth = null,
  }) {
    return _then(_self.copyWith(
      formattedDate: null == formattedDate
          ? _self.formattedDate
          : formattedDate // ignore: cast_nullable_to_non_nullable
              as String,
      formattedTime: null == formattedTime
          ? _self.formattedTime
          : formattedTime // ignore: cast_nullable_to_non_nullable
              as String,
      dayOfWeek: null == dayOfWeek
          ? _self.dayOfWeek
          : dayOfWeek // ignore: cast_nullable_to_non_nullable
              as String,
      dayOfWeekItalian: null == dayOfWeekItalian
          ? _self.dayOfWeekItalian
          : dayOfWeekItalian // ignore: cast_nullable_to_non_nullable
              as String,
      weekNumber: null == weekNumber
          ? _self.weekNumber
          : weekNumber // ignore: cast_nullable_to_non_nullable
              as int,
      monthName: null == monthName
          ? _self.monthName
          : monthName // ignore: cast_nullable_to_non_nullable
              as String,
      monthNameItalian: null == monthNameItalian
          ? _self.monthNameItalian
          : monthNameItalian // ignore: cast_nullable_to_non_nullable
              as String,
      unixTimestamp: null == unixTimestamp
          ? _self.unixTimestamp
          : unixTimestamp // ignore: cast_nullable_to_non_nullable
              as int,
      isoDate: null == isoDate
          ? _self.isoDate
          : isoDate // ignore: cast_nullable_to_non_nullable
              as String,
      isoTime: null == isoTime
          ? _self.isoTime
          : isoTime // ignore: cast_nullable_to_non_nullable
              as String,
      quarter: null == quarter
          ? _self.quarter
          : quarter // ignore: cast_nullable_to_non_nullable
              as int,
      isWeekend: null == isWeekend
          ? _self.isWeekend
          : isWeekend // ignore: cast_nullable_to_non_nullable
              as bool,
      daysInMonth: null == daysInMonth
          ? _self.daysInMonth
          : daysInMonth // ignore: cast_nullable_to_non_nullable
              as int,
    ));
  }
}

/// Adds pattern-matching-related methods to [TimeDebugInfo].
extension TimeDebugInfoPatterns on TimeDebugInfo {
  /// A variant of `map` that fallback to returning `orElse`.
  ///
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case final Subclass value:
  ///     return ...;
  ///   case _:
  ///     return orElse();
  /// }
  /// ```

  @optionalTypeArgs
  TResult maybeMap<TResult extends Object?>(
    TResult Function(_TimeDebugInfo value)? $default, {
    required TResult orElse(),
  }) {
    final _that = this;
    switch (_that) {
      case _TimeDebugInfo() when $default != null:
        return $default(_that);
      case _:
        return orElse();
    }
  }

  /// A `switch`-like method, using callbacks.
  ///
  /// Callbacks receives the raw object, upcasted.
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case final Subclass value:
  ///     return ...;
  ///   case final Subclass2 value:
  ///     return ...;
  /// }
  /// ```

  @optionalTypeArgs
  TResult map<TResult extends Object?>(
    TResult Function(_TimeDebugInfo value) $default,
  ) {
    final _that = this;
    switch (_that) {
      case _TimeDebugInfo():
        return $default(_that);
      case _:
        throw StateError('Unexpected subclass');
    }
  }

  /// A variant of `map` that fallback to returning `null`.
  ///
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case final Subclass value:
  ///     return ...;
  ///   case _:
  ///     return null;
  /// }
  /// ```

  @optionalTypeArgs
  TResult? mapOrNull<TResult extends Object?>(
    TResult? Function(_TimeDebugInfo value)? $default,
  ) {
    final _that = this;
    switch (_that) {
      case _TimeDebugInfo() when $default != null:
        return $default(_that);
      case _:
        return null;
    }
  }

  /// A variant of `when` that fallback to an `orElse` callback.
  ///
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case Subclass(:final field):
  ///     return ...;
  ///   case _:
  ///     return orElse();
  /// }
  /// ```

  @optionalTypeArgs
  TResult maybeWhen<TResult extends Object?>(
    TResult Function(
            @JsonKey(name: 'formatted_date') String formattedDate,
            @JsonKey(name: 'formatted_time') String formattedTime,
            @JsonKey(name: 'day_of_week') String dayOfWeek,
            @JsonKey(name: 'day_of_week_italian') String dayOfWeekItalian,
            @JsonKey(name: 'week_number') int weekNumber,
            @JsonKey(name: 'month_name') String monthName,
            @JsonKey(name: 'month_name_italian') String monthNameItalian,
            @JsonKey(name: 'unix_timestamp') int unixTimestamp,
            @JsonKey(name: 'iso_date') String isoDate,
            @JsonKey(name: 'iso_time') String isoTime,
            @JsonKey(name: 'quarter') int quarter,
            @JsonKey(name: 'is_weekend') bool isWeekend,
            @JsonKey(name: 'days_in_month') int daysInMonth)?
        $default, {
    required TResult orElse(),
  }) {
    final _that = this;
    switch (_that) {
      case _TimeDebugInfo() when $default != null:
        return $default(
            _that.formattedDate,
            _that.formattedTime,
            _that.dayOfWeek,
            _that.dayOfWeekItalian,
            _that.weekNumber,
            _that.monthName,
            _that.monthNameItalian,
            _that.unixTimestamp,
            _that.isoDate,
            _that.isoTime,
            _that.quarter,
            _that.isWeekend,
            _that.daysInMonth);
      case _:
        return orElse();
    }
  }

  /// A `switch`-like method, using callbacks.
  ///
  /// As opposed to `map`, this offers destructuring.
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case Subclass(:final field):
  ///     return ...;
  ///   case Subclass2(:final field2):
  ///     return ...;
  /// }
  /// ```

  @optionalTypeArgs
  TResult when<TResult extends Object?>(
    TResult Function(
            @JsonKey(name: 'formatted_date') String formattedDate,
            @JsonKey(name: 'formatted_time') String formattedTime,
            @JsonKey(name: 'day_of_week') String dayOfWeek,
            @JsonKey(name: 'day_of_week_italian') String dayOfWeekItalian,
            @JsonKey(name: 'week_number') int weekNumber,
            @JsonKey(name: 'month_name') String monthName,
            @JsonKey(name: 'month_name_italian') String monthNameItalian,
            @JsonKey(name: 'unix_timestamp') int unixTimestamp,
            @JsonKey(name: 'iso_date') String isoDate,
            @JsonKey(name: 'iso_time') String isoTime,
            @JsonKey(name: 'quarter') int quarter,
            @JsonKey(name: 'is_weekend') bool isWeekend,
            @JsonKey(name: 'days_in_month') int daysInMonth)
        $default,
  ) {
    final _that = this;
    switch (_that) {
      case _TimeDebugInfo():
        return $default(
            _that.formattedDate,
            _that.formattedTime,
            _that.dayOfWeek,
            _that.dayOfWeekItalian,
            _that.weekNumber,
            _that.monthName,
            _that.monthNameItalian,
            _that.unixTimestamp,
            _that.isoDate,
            _that.isoTime,
            _that.quarter,
            _that.isWeekend,
            _that.daysInMonth);
      case _:
        throw StateError('Unexpected subclass');
    }
  }

  /// A variant of `when` that fallback to returning `null`
  ///
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case Subclass(:final field):
  ///     return ...;
  ///   case _:
  ///     return null;
  /// }
  /// ```

  @optionalTypeArgs
  TResult? whenOrNull<TResult extends Object?>(
    TResult? Function(
            @JsonKey(name: 'formatted_date') String formattedDate,
            @JsonKey(name: 'formatted_time') String formattedTime,
            @JsonKey(name: 'day_of_week') String dayOfWeek,
            @JsonKey(name: 'day_of_week_italian') String dayOfWeekItalian,
            @JsonKey(name: 'week_number') int weekNumber,
            @JsonKey(name: 'month_name') String monthName,
            @JsonKey(name: 'month_name_italian') String monthNameItalian,
            @JsonKey(name: 'unix_timestamp') int unixTimestamp,
            @JsonKey(name: 'iso_date') String isoDate,
            @JsonKey(name: 'iso_time') String isoTime,
            @JsonKey(name: 'quarter') int quarter,
            @JsonKey(name: 'is_weekend') bool isWeekend,
            @JsonKey(name: 'days_in_month') int daysInMonth)?
        $default,
  ) {
    final _that = this;
    switch (_that) {
      case _TimeDebugInfo() when $default != null:
        return $default(
            _that.formattedDate,
            _that.formattedTime,
            _that.dayOfWeek,
            _that.dayOfWeekItalian,
            _that.weekNumber,
            _that.monthName,
            _that.monthNameItalian,
            _that.unixTimestamp,
            _that.isoDate,
            _that.isoTime,
            _that.quarter,
            _that.isWeekend,
            _that.daysInMonth);
      case _:
        return null;
    }
  }
}

/// @nodoc
@JsonSerializable()
class _TimeDebugInfo implements TimeDebugInfo {
  const _TimeDebugInfo(
      {@JsonKey(name: 'formatted_date') required this.formattedDate,
      @JsonKey(name: 'formatted_time') required this.formattedTime,
      @JsonKey(name: 'day_of_week') required this.dayOfWeek,
      @JsonKey(name: 'day_of_week_italian') required this.dayOfWeekItalian,
      @JsonKey(name: 'week_number') required this.weekNumber,
      @JsonKey(name: 'month_name') required this.monthName,
      @JsonKey(name: 'month_name_italian') required this.monthNameItalian,
      @JsonKey(name: 'unix_timestamp') required this.unixTimestamp,
      @JsonKey(name: 'iso_date') required this.isoDate,
      @JsonKey(name: 'iso_time') required this.isoTime,
      @JsonKey(name: 'quarter') required this.quarter,
      @JsonKey(name: 'is_weekend') required this.isWeekend,
      @JsonKey(name: 'days_in_month') required this.daysInMonth});
  factory _TimeDebugInfo.fromJson(Map<String, dynamic> json) =>
      _$TimeDebugInfoFromJson(json);

  @override
  @JsonKey(name: 'formatted_date')
  final String formattedDate;
// dd/MM/YYYY
  @override
  @JsonKey(name: 'formatted_time')
  final String formattedTime;
// HH:mm:ss
  @override
  @JsonKey(name: 'day_of_week')
  final String dayOfWeek;
// Monday
  @override
  @JsonKey(name: 'day_of_week_italian')
  final String dayOfWeekItalian;
  @override
  @JsonKey(name: 'week_number')
  final int weekNumber;
  @override
  @JsonKey(name: 'month_name')
  final String monthName;
// February
  @override
  @JsonKey(name: 'month_name_italian')
  final String monthNameItalian;
  @override
  @JsonKey(name: 'unix_timestamp')
  final int unixTimestamp;
  @override
  @JsonKey(name: 'iso_date')
  final String isoDate;
// YYYY-MM-DD
  @override
  @JsonKey(name: 'iso_time')
  final String isoTime;
// HH:mm:ss
  @override
  @JsonKey(name: 'quarter')
  final int quarter;
// 1..4
  @override
  @JsonKey(name: 'is_weekend')
  final bool isWeekend;
  @override
  @JsonKey(name: 'days_in_month')
  final int daysInMonth;

  /// Create a copy of TimeDebugInfo
  /// with the given fields replaced by the non-null parameter values.
  @override
  @JsonKey(includeFromJson: false, includeToJson: false)
  @pragma('vm:prefer-inline')
  _$TimeDebugInfoCopyWith<_TimeDebugInfo> get copyWith =>
      __$TimeDebugInfoCopyWithImpl<_TimeDebugInfo>(this, _$identity);

  @override
  Map<String, dynamic> toJson() {
    return _$TimeDebugInfoToJson(
      this,
    );
  }

  @override
  bool operator ==(Object other) {
    return identical(this, other) ||
        (other.runtimeType == runtimeType &&
            other is _TimeDebugInfo &&
            (identical(other.formattedDate, formattedDate) ||
                other.formattedDate == formattedDate) &&
            (identical(other.formattedTime, formattedTime) ||
                other.formattedTime == formattedTime) &&
            (identical(other.dayOfWeek, dayOfWeek) ||
                other.dayOfWeek == dayOfWeek) &&
            (identical(other.dayOfWeekItalian, dayOfWeekItalian) ||
                other.dayOfWeekItalian == dayOfWeekItalian) &&
            (identical(other.weekNumber, weekNumber) ||
                other.weekNumber == weekNumber) &&
            (identical(other.monthName, monthName) ||
                other.monthName == monthName) &&
            (identical(other.monthNameItalian, monthNameItalian) ||
                other.monthNameItalian == monthNameItalian) &&
            (identical(other.unixTimestamp, unixTimestamp) ||
                other.unixTimestamp == unixTimestamp) &&
            (identical(other.isoDate, isoDate) || other.isoDate == isoDate) &&
            (identical(other.isoTime, isoTime) || other.isoTime == isoTime) &&
            (identical(other.quarter, quarter) || other.quarter == quarter) &&
            (identical(other.isWeekend, isWeekend) ||
                other.isWeekend == isWeekend) &&
            (identical(other.daysInMonth, daysInMonth) ||
                other.daysInMonth == daysInMonth));
  }

  @JsonKey(includeFromJson: false, includeToJson: false)
  @override
  int get hashCode => Object.hash(
      runtimeType,
      formattedDate,
      formattedTime,
      dayOfWeek,
      dayOfWeekItalian,
      weekNumber,
      monthName,
      monthNameItalian,
      unixTimestamp,
      isoDate,
      isoTime,
      quarter,
      isWeekend,
      daysInMonth);

  @override
  String toString() {
    return 'TimeDebugInfo(formattedDate: $formattedDate, formattedTime: $formattedTime, dayOfWeek: $dayOfWeek, dayOfWeekItalian: $dayOfWeekItalian, weekNumber: $weekNumber, monthName: $monthName, monthNameItalian: $monthNameItalian, unixTimestamp: $unixTimestamp, isoDate: $isoDate, isoTime: $isoTime, quarter: $quarter, isWeekend: $isWeekend, daysInMonth: $daysInMonth)';
  }
}

/// @nodoc
abstract mixin class _$TimeDebugInfoCopyWith<$Res>
    implements $TimeDebugInfoCopyWith<$Res> {
  factory _$TimeDebugInfoCopyWith(
          _TimeDebugInfo value, $Res Function(_TimeDebugInfo) _then) =
      __$TimeDebugInfoCopyWithImpl;
  @override
  @useResult
  $Res call(
      {@JsonKey(name: 'formatted_date') String formattedDate,
      @JsonKey(name: 'formatted_time') String formattedTime,
      @JsonKey(name: 'day_of_week') String dayOfWeek,
      @JsonKey(name: 'day_of_week_italian') String dayOfWeekItalian,
      @JsonKey(name: 'week_number') int weekNumber,
      @JsonKey(name: 'month_name') String monthName,
      @JsonKey(name: 'month_name_italian') String monthNameItalian,
      @JsonKey(name: 'unix_timestamp') int unixTimestamp,
      @JsonKey(name: 'iso_date') String isoDate,
      @JsonKey(name: 'iso_time') String isoTime,
      @JsonKey(name: 'quarter') int quarter,
      @JsonKey(name: 'is_weekend') bool isWeekend,
      @JsonKey(name: 'days_in_month') int daysInMonth});
}

/// @nodoc
class __$TimeDebugInfoCopyWithImpl<$Res>
    implements _$TimeDebugInfoCopyWith<$Res> {
  __$TimeDebugInfoCopyWithImpl(this._self, this._then);

  final _TimeDebugInfo _self;
  final $Res Function(_TimeDebugInfo) _then;

  /// Create a copy of TimeDebugInfo
  /// with the given fields replaced by the non-null parameter values.
  @override
  @pragma('vm:prefer-inline')
  $Res call({
    Object? formattedDate = null,
    Object? formattedTime = null,
    Object? dayOfWeek = null,
    Object? dayOfWeekItalian = null,
    Object? weekNumber = null,
    Object? monthName = null,
    Object? monthNameItalian = null,
    Object? unixTimestamp = null,
    Object? isoDate = null,
    Object? isoTime = null,
    Object? quarter = null,
    Object? isWeekend = null,
    Object? daysInMonth = null,
  }) {
    return _then(_TimeDebugInfo(
      formattedDate: null == formattedDate
          ? _self.formattedDate
          : formattedDate // ignore: cast_nullable_to_non_nullable
              as String,
      formattedTime: null == formattedTime
          ? _self.formattedTime
          : formattedTime // ignore: cast_nullable_to_non_nullable
              as String,
      dayOfWeek: null == dayOfWeek
          ? _self.dayOfWeek
          : dayOfWeek // ignore: cast_nullable_to_non_nullable
              as String,
      dayOfWeekItalian: null == dayOfWeekItalian
          ? _self.dayOfWeekItalian
          : dayOfWeekItalian // ignore: cast_nullable_to_non_nullable
              as String,
      weekNumber: null == weekNumber
          ? _self.weekNumber
          : weekNumber // ignore: cast_nullable_to_non_nullable
              as int,
      monthName: null == monthName
          ? _self.monthName
          : monthName // ignore: cast_nullable_to_non_nullable
              as String,
      monthNameItalian: null == monthNameItalian
          ? _self.monthNameItalian
          : monthNameItalian // ignore: cast_nullable_to_non_nullable
              as String,
      unixTimestamp: null == unixTimestamp
          ? _self.unixTimestamp
          : unixTimestamp // ignore: cast_nullable_to_non_nullable
              as int,
      isoDate: null == isoDate
          ? _self.isoDate
          : isoDate // ignore: cast_nullable_to_non_nullable
              as String,
      isoTime: null == isoTime
          ? _self.isoTime
          : isoTime // ignore: cast_nullable_to_non_nullable
              as String,
      quarter: null == quarter
          ? _self.quarter
          : quarter // ignore: cast_nullable_to_non_nullable
              as int,
      isWeekend: null == isWeekend
          ? _self.isWeekend
          : isWeekend // ignore: cast_nullable_to_non_nullable
              as bool,
      daysInMonth: null == daysInMonth
          ? _self.daysInMonth
          : daysInMonth // ignore: cast_nullable_to_non_nullable
              as int,
    ));
  }
}

/// @nodoc
mixin _$ServerInfo {
  @JsonKey(name: 'php_timezone')
  String get phpTimezone;
  @JsonKey(name: 'server_name')
  String get serverName;
  @JsonKey(name: 'php_version')
  String get phpVersion;
  @JsonKey(name: 'laravel_version')
  String get laravelVersion;

  /// Create a copy of ServerInfo
  /// with the given fields replaced by the non-null parameter values.
  @JsonKey(includeFromJson: false, includeToJson: false)
  @pragma('vm:prefer-inline')
  $ServerInfoCopyWith<ServerInfo> get copyWith =>
      _$ServerInfoCopyWithImpl<ServerInfo>(this as ServerInfo, _$identity);

  /// Serializes this ServerInfo to a JSON map.
  Map<String, dynamic> toJson();

  @override
  bool operator ==(Object other) {
    return identical(this, other) ||
        (other.runtimeType == runtimeType &&
            other is ServerInfo &&
            (identical(other.phpTimezone, phpTimezone) ||
                other.phpTimezone == phpTimezone) &&
            (identical(other.serverName, serverName) ||
                other.serverName == serverName) &&
            (identical(other.phpVersion, phpVersion) ||
                other.phpVersion == phpVersion) &&
            (identical(other.laravelVersion, laravelVersion) ||
                other.laravelVersion == laravelVersion));
  }

  @JsonKey(includeFromJson: false, includeToJson: false)
  @override
  int get hashCode => Object.hash(
      runtimeType, phpTimezone, serverName, phpVersion, laravelVersion);

  @override
  String toString() {
    return 'ServerInfo(phpTimezone: $phpTimezone, serverName: $serverName, phpVersion: $phpVersion, laravelVersion: $laravelVersion)';
  }
}

/// @nodoc
abstract mixin class $ServerInfoCopyWith<$Res> {
  factory $ServerInfoCopyWith(
          ServerInfo value, $Res Function(ServerInfo) _then) =
      _$ServerInfoCopyWithImpl;
  @useResult
  $Res call(
      {@JsonKey(name: 'php_timezone') String phpTimezone,
      @JsonKey(name: 'server_name') String serverName,
      @JsonKey(name: 'php_version') String phpVersion,
      @JsonKey(name: 'laravel_version') String laravelVersion});
}

/// @nodoc
class _$ServerInfoCopyWithImpl<$Res> implements $ServerInfoCopyWith<$Res> {
  _$ServerInfoCopyWithImpl(this._self, this._then);

  final ServerInfo _self;
  final $Res Function(ServerInfo) _then;

  /// Create a copy of ServerInfo
  /// with the given fields replaced by the non-null parameter values.
  @pragma('vm:prefer-inline')
  @override
  $Res call({
    Object? phpTimezone = null,
    Object? serverName = null,
    Object? phpVersion = null,
    Object? laravelVersion = null,
  }) {
    return _then(_self.copyWith(
      phpTimezone: null == phpTimezone
          ? _self.phpTimezone
          : phpTimezone // ignore: cast_nullable_to_non_nullable
              as String,
      serverName: null == serverName
          ? _self.serverName
          : serverName // ignore: cast_nullable_to_non_nullable
              as String,
      phpVersion: null == phpVersion
          ? _self.phpVersion
          : phpVersion // ignore: cast_nullable_to_non_nullable
              as String,
      laravelVersion: null == laravelVersion
          ? _self.laravelVersion
          : laravelVersion // ignore: cast_nullable_to_non_nullable
              as String,
    ));
  }
}

/// Adds pattern-matching-related methods to [ServerInfo].
extension ServerInfoPatterns on ServerInfo {
  /// A variant of `map` that fallback to returning `orElse`.
  ///
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case final Subclass value:
  ///     return ...;
  ///   case _:
  ///     return orElse();
  /// }
  /// ```

  @optionalTypeArgs
  TResult maybeMap<TResult extends Object?>(
    TResult Function(_ServerInfo value)? $default, {
    required TResult orElse(),
  }) {
    final _that = this;
    switch (_that) {
      case _ServerInfo() when $default != null:
        return $default(_that);
      case _:
        return orElse();
    }
  }

  /// A `switch`-like method, using callbacks.
  ///
  /// Callbacks receives the raw object, upcasted.
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case final Subclass value:
  ///     return ...;
  ///   case final Subclass2 value:
  ///     return ...;
  /// }
  /// ```

  @optionalTypeArgs
  TResult map<TResult extends Object?>(
    TResult Function(_ServerInfo value) $default,
  ) {
    final _that = this;
    switch (_that) {
      case _ServerInfo():
        return $default(_that);
      case _:
        throw StateError('Unexpected subclass');
    }
  }

  /// A variant of `map` that fallback to returning `null`.
  ///
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case final Subclass value:
  ///     return ...;
  ///   case _:
  ///     return null;
  /// }
  /// ```

  @optionalTypeArgs
  TResult? mapOrNull<TResult extends Object?>(
    TResult? Function(_ServerInfo value)? $default,
  ) {
    final _that = this;
    switch (_that) {
      case _ServerInfo() when $default != null:
        return $default(_that);
      case _:
        return null;
    }
  }

  /// A variant of `when` that fallback to an `orElse` callback.
  ///
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case Subclass(:final field):
  ///     return ...;
  ///   case _:
  ///     return orElse();
  /// }
  /// ```

  @optionalTypeArgs
  TResult maybeWhen<TResult extends Object?>(
    TResult Function(
            @JsonKey(name: 'php_timezone') String phpTimezone,
            @JsonKey(name: 'server_name') String serverName,
            @JsonKey(name: 'php_version') String phpVersion,
            @JsonKey(name: 'laravel_version') String laravelVersion)?
        $default, {
    required TResult orElse(),
  }) {
    final _that = this;
    switch (_that) {
      case _ServerInfo() when $default != null:
        return $default(_that.phpTimezone, _that.serverName, _that.phpVersion,
            _that.laravelVersion);
      case _:
        return orElse();
    }
  }

  /// A `switch`-like method, using callbacks.
  ///
  /// As opposed to `map`, this offers destructuring.
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case Subclass(:final field):
  ///     return ...;
  ///   case Subclass2(:final field2):
  ///     return ...;
  /// }
  /// ```

  @optionalTypeArgs
  TResult when<TResult extends Object?>(
    TResult Function(
            @JsonKey(name: 'php_timezone') String phpTimezone,
            @JsonKey(name: 'server_name') String serverName,
            @JsonKey(name: 'php_version') String phpVersion,
            @JsonKey(name: 'laravel_version') String laravelVersion)
        $default,
  ) {
    final _that = this;
    switch (_that) {
      case _ServerInfo():
        return $default(_that.phpTimezone, _that.serverName, _that.phpVersion,
            _that.laravelVersion);
      case _:
        throw StateError('Unexpected subclass');
    }
  }

  /// A variant of `when` that fallback to returning `null`
  ///
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case Subclass(:final field):
  ///     return ...;
  ///   case _:
  ///     return null;
  /// }
  /// ```

  @optionalTypeArgs
  TResult? whenOrNull<TResult extends Object?>(
    TResult? Function(
            @JsonKey(name: 'php_timezone') String phpTimezone,
            @JsonKey(name: 'server_name') String serverName,
            @JsonKey(name: 'php_version') String phpVersion,
            @JsonKey(name: 'laravel_version') String laravelVersion)?
        $default,
  ) {
    final _that = this;
    switch (_that) {
      case _ServerInfo() when $default != null:
        return $default(_that.phpTimezone, _that.serverName, _that.phpVersion,
            _that.laravelVersion);
      case _:
        return null;
    }
  }
}

/// @nodoc
@JsonSerializable()
class _ServerInfo implements ServerInfo {
  const _ServerInfo(
      {@JsonKey(name: 'php_timezone') required this.phpTimezone,
      @JsonKey(name: 'server_name') required this.serverName,
      @JsonKey(name: 'php_version') required this.phpVersion,
      @JsonKey(name: 'laravel_version') required this.laravelVersion});
  factory _ServerInfo.fromJson(Map<String, dynamic> json) =>
      _$ServerInfoFromJson(json);

  @override
  @JsonKey(name: 'php_timezone')
  final String phpTimezone;
  @override
  @JsonKey(name: 'server_name')
  final String serverName;
  @override
  @JsonKey(name: 'php_version')
  final String phpVersion;
  @override
  @JsonKey(name: 'laravel_version')
  final String laravelVersion;

  /// Create a copy of ServerInfo
  /// with the given fields replaced by the non-null parameter values.
  @override
  @JsonKey(includeFromJson: false, includeToJson: false)
  @pragma('vm:prefer-inline')
  _$ServerInfoCopyWith<_ServerInfo> get copyWith =>
      __$ServerInfoCopyWithImpl<_ServerInfo>(this, _$identity);

  @override
  Map<String, dynamic> toJson() {
    return _$ServerInfoToJson(
      this,
    );
  }

  @override
  bool operator ==(Object other) {
    return identical(this, other) ||
        (other.runtimeType == runtimeType &&
            other is _ServerInfo &&
            (identical(other.phpTimezone, phpTimezone) ||
                other.phpTimezone == phpTimezone) &&
            (identical(other.serverName, serverName) ||
                other.serverName == serverName) &&
            (identical(other.phpVersion, phpVersion) ||
                other.phpVersion == phpVersion) &&
            (identical(other.laravelVersion, laravelVersion) ||
                other.laravelVersion == laravelVersion));
  }

  @JsonKey(includeFromJson: false, includeToJson: false)
  @override
  int get hashCode => Object.hash(
      runtimeType, phpTimezone, serverName, phpVersion, laravelVersion);

  @override
  String toString() {
    return 'ServerInfo(phpTimezone: $phpTimezone, serverName: $serverName, phpVersion: $phpVersion, laravelVersion: $laravelVersion)';
  }
}

/// @nodoc
abstract mixin class _$ServerInfoCopyWith<$Res>
    implements $ServerInfoCopyWith<$Res> {
  factory _$ServerInfoCopyWith(
          _ServerInfo value, $Res Function(_ServerInfo) _then) =
      __$ServerInfoCopyWithImpl;
  @override
  @useResult
  $Res call(
      {@JsonKey(name: 'php_timezone') String phpTimezone,
      @JsonKey(name: 'server_name') String serverName,
      @JsonKey(name: 'php_version') String phpVersion,
      @JsonKey(name: 'laravel_version') String laravelVersion});
}

/// @nodoc
class __$ServerInfoCopyWithImpl<$Res> implements _$ServerInfoCopyWith<$Res> {
  __$ServerInfoCopyWithImpl(this._self, this._then);

  final _ServerInfo _self;
  final $Res Function(_ServerInfo) _then;

  /// Create a copy of ServerInfo
  /// with the given fields replaced by the non-null parameter values.
  @override
  @pragma('vm:prefer-inline')
  $Res call({
    Object? phpTimezone = null,
    Object? serverName = null,
    Object? phpVersion = null,
    Object? laravelVersion = null,
  }) {
    return _then(_ServerInfo(
      phpTimezone: null == phpTimezone
          ? _self.phpTimezone
          : phpTimezone // ignore: cast_nullable_to_non_nullable
              as String,
      serverName: null == serverName
          ? _self.serverName
          : serverName // ignore: cast_nullable_to_non_nullable
              as String,
      phpVersion: null == phpVersion
          ? _self.phpVersion
          : phpVersion // ignore: cast_nullable_to_non_nullable
              as String,
      laravelVersion: null == laravelVersion
          ? _self.laravelVersion
          : laravelVersion // ignore: cast_nullable_to_non_nullable
              as String,
    ));
  }
}

/// @nodoc
mixin _$TimeCompareResult {
// Base uniforme (server)
  @JsonKey(name: 'server_time')
  String get serverTime;
  @JsonKey(name: 'timezone')
  String get timezone;
  @JsonKey(name: 'is_dst')
  bool get isDst;
  @JsonKey(name: 'offset')
  String get offset;
  @JsonKey(name: 'server_timestamp')
  String get serverTimestamp; // Specifici di confronto
  @JsonKey(name: 'client_time')
  String get clientTime; // ISO8601
  @JsonKey(name: 'difference_seconds')
  int get differenceSeconds;
  @JsonKey(name: 'difference_minutes')
  double get differenceMinutes;
  @JsonKey(name: 'is_synced')
  bool get isSynced;
  @JsonKey(name: 'sync_threshold_seconds')
  int get syncThresholdSeconds;
  @JsonKey(name: 'client_ahead')
  bool get clientAhead;

  /// Create a copy of TimeCompareResult
  /// with the given fields replaced by the non-null parameter values.
  @JsonKey(includeFromJson: false, includeToJson: false)
  @pragma('vm:prefer-inline')
  $TimeCompareResultCopyWith<TimeCompareResult> get copyWith =>
      _$TimeCompareResultCopyWithImpl<TimeCompareResult>(
          this as TimeCompareResult, _$identity);

  /// Serializes this TimeCompareResult to a JSON map.
  Map<String, dynamic> toJson();

  @override
  bool operator ==(Object other) {
    return identical(this, other) ||
        (other.runtimeType == runtimeType &&
            other is TimeCompareResult &&
            (identical(other.serverTime, serverTime) ||
                other.serverTime == serverTime) &&
            (identical(other.timezone, timezone) ||
                other.timezone == timezone) &&
            (identical(other.isDst, isDst) || other.isDst == isDst) &&
            (identical(other.offset, offset) || other.offset == offset) &&
            (identical(other.serverTimestamp, serverTimestamp) ||
                other.serverTimestamp == serverTimestamp) &&
            (identical(other.clientTime, clientTime) ||
                other.clientTime == clientTime) &&
            (identical(other.differenceSeconds, differenceSeconds) ||
                other.differenceSeconds == differenceSeconds) &&
            (identical(other.differenceMinutes, differenceMinutes) ||
                other.differenceMinutes == differenceMinutes) &&
            (identical(other.isSynced, isSynced) ||
                other.isSynced == isSynced) &&
            (identical(other.syncThresholdSeconds, syncThresholdSeconds) ||
                other.syncThresholdSeconds == syncThresholdSeconds) &&
            (identical(other.clientAhead, clientAhead) ||
                other.clientAhead == clientAhead));
  }

  @JsonKey(includeFromJson: false, includeToJson: false)
  @override
  int get hashCode => Object.hash(
      runtimeType,
      serverTime,
      timezone,
      isDst,
      offset,
      serverTimestamp,
      clientTime,
      differenceSeconds,
      differenceMinutes,
      isSynced,
      syncThresholdSeconds,
      clientAhead);

  @override
  String toString() {
    return 'TimeCompareResult(serverTime: $serverTime, timezone: $timezone, isDst: $isDst, offset: $offset, serverTimestamp: $serverTimestamp, clientTime: $clientTime, differenceSeconds: $differenceSeconds, differenceMinutes: $differenceMinutes, isSynced: $isSynced, syncThresholdSeconds: $syncThresholdSeconds, clientAhead: $clientAhead)';
  }
}

/// @nodoc
abstract mixin class $TimeCompareResultCopyWith<$Res> {
  factory $TimeCompareResultCopyWith(
          TimeCompareResult value, $Res Function(TimeCompareResult) _then) =
      _$TimeCompareResultCopyWithImpl;
  @useResult
  $Res call(
      {@JsonKey(name: 'server_time') String serverTime,
      @JsonKey(name: 'timezone') String timezone,
      @JsonKey(name: 'is_dst') bool isDst,
      @JsonKey(name: 'offset') String offset,
      @JsonKey(name: 'server_timestamp') String serverTimestamp,
      @JsonKey(name: 'client_time') String clientTime,
      @JsonKey(name: 'difference_seconds') int differenceSeconds,
      @JsonKey(name: 'difference_minutes') double differenceMinutes,
      @JsonKey(name: 'is_synced') bool isSynced,
      @JsonKey(name: 'sync_threshold_seconds') int syncThresholdSeconds,
      @JsonKey(name: 'client_ahead') bool clientAhead});
}

/// @nodoc
class _$TimeCompareResultCopyWithImpl<$Res>
    implements $TimeCompareResultCopyWith<$Res> {
  _$TimeCompareResultCopyWithImpl(this._self, this._then);

  final TimeCompareResult _self;
  final $Res Function(TimeCompareResult) _then;

  /// Create a copy of TimeCompareResult
  /// with the given fields replaced by the non-null parameter values.
  @pragma('vm:prefer-inline')
  @override
  $Res call({
    Object? serverTime = null,
    Object? timezone = null,
    Object? isDst = null,
    Object? offset = null,
    Object? serverTimestamp = null,
    Object? clientTime = null,
    Object? differenceSeconds = null,
    Object? differenceMinutes = null,
    Object? isSynced = null,
    Object? syncThresholdSeconds = null,
    Object? clientAhead = null,
  }) {
    return _then(_self.copyWith(
      serverTime: null == serverTime
          ? _self.serverTime
          : serverTime // ignore: cast_nullable_to_non_nullable
              as String,
      timezone: null == timezone
          ? _self.timezone
          : timezone // ignore: cast_nullable_to_non_nullable
              as String,
      isDst: null == isDst
          ? _self.isDst
          : isDst // ignore: cast_nullable_to_non_nullable
              as bool,
      offset: null == offset
          ? _self.offset
          : offset // ignore: cast_nullable_to_non_nullable
              as String,
      serverTimestamp: null == serverTimestamp
          ? _self.serverTimestamp
          : serverTimestamp // ignore: cast_nullable_to_non_nullable
              as String,
      clientTime: null == clientTime
          ? _self.clientTime
          : clientTime // ignore: cast_nullable_to_non_nullable
              as String,
      differenceSeconds: null == differenceSeconds
          ? _self.differenceSeconds
          : differenceSeconds // ignore: cast_nullable_to_non_nullable
              as int,
      differenceMinutes: null == differenceMinutes
          ? _self.differenceMinutes
          : differenceMinutes // ignore: cast_nullable_to_non_nullable
              as double,
      isSynced: null == isSynced
          ? _self.isSynced
          : isSynced // ignore: cast_nullable_to_non_nullable
              as bool,
      syncThresholdSeconds: null == syncThresholdSeconds
          ? _self.syncThresholdSeconds
          : syncThresholdSeconds // ignore: cast_nullable_to_non_nullable
              as int,
      clientAhead: null == clientAhead
          ? _self.clientAhead
          : clientAhead // ignore: cast_nullable_to_non_nullable
              as bool,
    ));
  }
}

/// Adds pattern-matching-related methods to [TimeCompareResult].
extension TimeCompareResultPatterns on TimeCompareResult {
  /// A variant of `map` that fallback to returning `orElse`.
  ///
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case final Subclass value:
  ///     return ...;
  ///   case _:
  ///     return orElse();
  /// }
  /// ```

  @optionalTypeArgs
  TResult maybeMap<TResult extends Object?>(
    TResult Function(_TimeCompareResult value)? $default, {
    required TResult orElse(),
  }) {
    final _that = this;
    switch (_that) {
      case _TimeCompareResult() when $default != null:
        return $default(_that);
      case _:
        return orElse();
    }
  }

  /// A `switch`-like method, using callbacks.
  ///
  /// Callbacks receives the raw object, upcasted.
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case final Subclass value:
  ///     return ...;
  ///   case final Subclass2 value:
  ///     return ...;
  /// }
  /// ```

  @optionalTypeArgs
  TResult map<TResult extends Object?>(
    TResult Function(_TimeCompareResult value) $default,
  ) {
    final _that = this;
    switch (_that) {
      case _TimeCompareResult():
        return $default(_that);
      case _:
        throw StateError('Unexpected subclass');
    }
  }

  /// A variant of `map` that fallback to returning `null`.
  ///
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case final Subclass value:
  ///     return ...;
  ///   case _:
  ///     return null;
  /// }
  /// ```

  @optionalTypeArgs
  TResult? mapOrNull<TResult extends Object?>(
    TResult? Function(_TimeCompareResult value)? $default,
  ) {
    final _that = this;
    switch (_that) {
      case _TimeCompareResult() when $default != null:
        return $default(_that);
      case _:
        return null;
    }
  }

  /// A variant of `when` that fallback to an `orElse` callback.
  ///
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case Subclass(:final field):
  ///     return ...;
  ///   case _:
  ///     return orElse();
  /// }
  /// ```

  @optionalTypeArgs
  TResult maybeWhen<TResult extends Object?>(
    TResult Function(
            @JsonKey(name: 'server_time') String serverTime,
            @JsonKey(name: 'timezone') String timezone,
            @JsonKey(name: 'is_dst') bool isDst,
            @JsonKey(name: 'offset') String offset,
            @JsonKey(name: 'server_timestamp') String serverTimestamp,
            @JsonKey(name: 'client_time') String clientTime,
            @JsonKey(name: 'difference_seconds') int differenceSeconds,
            @JsonKey(name: 'difference_minutes') double differenceMinutes,
            @JsonKey(name: 'is_synced') bool isSynced,
            @JsonKey(name: 'sync_threshold_seconds') int syncThresholdSeconds,
            @JsonKey(name: 'client_ahead') bool clientAhead)?
        $default, {
    required TResult orElse(),
  }) {
    final _that = this;
    switch (_that) {
      case _TimeCompareResult() when $default != null:
        return $default(
            _that.serverTime,
            _that.timezone,
            _that.isDst,
            _that.offset,
            _that.serverTimestamp,
            _that.clientTime,
            _that.differenceSeconds,
            _that.differenceMinutes,
            _that.isSynced,
            _that.syncThresholdSeconds,
            _that.clientAhead);
      case _:
        return orElse();
    }
  }

  /// A `switch`-like method, using callbacks.
  ///
  /// As opposed to `map`, this offers destructuring.
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case Subclass(:final field):
  ///     return ...;
  ///   case Subclass2(:final field2):
  ///     return ...;
  /// }
  /// ```

  @optionalTypeArgs
  TResult when<TResult extends Object?>(
    TResult Function(
            @JsonKey(name: 'server_time') String serverTime,
            @JsonKey(name: 'timezone') String timezone,
            @JsonKey(name: 'is_dst') bool isDst,
            @JsonKey(name: 'offset') String offset,
            @JsonKey(name: 'server_timestamp') String serverTimestamp,
            @JsonKey(name: 'client_time') String clientTime,
            @JsonKey(name: 'difference_seconds') int differenceSeconds,
            @JsonKey(name: 'difference_minutes') double differenceMinutes,
            @JsonKey(name: 'is_synced') bool isSynced,
            @JsonKey(name: 'sync_threshold_seconds') int syncThresholdSeconds,
            @JsonKey(name: 'client_ahead') bool clientAhead)
        $default,
  ) {
    final _that = this;
    switch (_that) {
      case _TimeCompareResult():
        return $default(
            _that.serverTime,
            _that.timezone,
            _that.isDst,
            _that.offset,
            _that.serverTimestamp,
            _that.clientTime,
            _that.differenceSeconds,
            _that.differenceMinutes,
            _that.isSynced,
            _that.syncThresholdSeconds,
            _that.clientAhead);
      case _:
        throw StateError('Unexpected subclass');
    }
  }

  /// A variant of `when` that fallback to returning `null`
  ///
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case Subclass(:final field):
  ///     return ...;
  ///   case _:
  ///     return null;
  /// }
  /// ```

  @optionalTypeArgs
  TResult? whenOrNull<TResult extends Object?>(
    TResult? Function(
            @JsonKey(name: 'server_time') String serverTime,
            @JsonKey(name: 'timezone') String timezone,
            @JsonKey(name: 'is_dst') bool isDst,
            @JsonKey(name: 'offset') String offset,
            @JsonKey(name: 'server_timestamp') String serverTimestamp,
            @JsonKey(name: 'client_time') String clientTime,
            @JsonKey(name: 'difference_seconds') int differenceSeconds,
            @JsonKey(name: 'difference_minutes') double differenceMinutes,
            @JsonKey(name: 'is_synced') bool isSynced,
            @JsonKey(name: 'sync_threshold_seconds') int syncThresholdSeconds,
            @JsonKey(name: 'client_ahead') bool clientAhead)?
        $default,
  ) {
    final _that = this;
    switch (_that) {
      case _TimeCompareResult() when $default != null:
        return $default(
            _that.serverTime,
            _that.timezone,
            _that.isDst,
            _that.offset,
            _that.serverTimestamp,
            _that.clientTime,
            _that.differenceSeconds,
            _that.differenceMinutes,
            _that.isSynced,
            _that.syncThresholdSeconds,
            _that.clientAhead);
      case _:
        return null;
    }
  }
}

/// @nodoc
@JsonSerializable()
class _TimeCompareResult implements TimeCompareResult {
  const _TimeCompareResult(
      {@JsonKey(name: 'server_time') required this.serverTime,
      @JsonKey(name: 'timezone') required this.timezone,
      @JsonKey(name: 'is_dst') required this.isDst,
      @JsonKey(name: 'offset') required this.offset,
      @JsonKey(name: 'server_timestamp') required this.serverTimestamp,
      @JsonKey(name: 'client_time') required this.clientTime,
      @JsonKey(name: 'difference_seconds') required this.differenceSeconds,
      @JsonKey(name: 'difference_minutes') required this.differenceMinutes,
      @JsonKey(name: 'is_synced') required this.isSynced,
      @JsonKey(name: 'sync_threshold_seconds')
      required this.syncThresholdSeconds,
      @JsonKey(name: 'client_ahead') required this.clientAhead});
  factory _TimeCompareResult.fromJson(Map<String, dynamic> json) =>
      _$TimeCompareResultFromJson(json);

// Base uniforme (server)
  @override
  @JsonKey(name: 'server_time')
  final String serverTime;
  @override
  @JsonKey(name: 'timezone')
  final String timezone;
  @override
  @JsonKey(name: 'is_dst')
  final bool isDst;
  @override
  @JsonKey(name: 'offset')
  final String offset;
  @override
  @JsonKey(name: 'server_timestamp')
  final String serverTimestamp;
// Specifici di confronto
  @override
  @JsonKey(name: 'client_time')
  final String clientTime;
// ISO8601
  @override
  @JsonKey(name: 'difference_seconds')
  final int differenceSeconds;
  @override
  @JsonKey(name: 'difference_minutes')
  final double differenceMinutes;
  @override
  @JsonKey(name: 'is_synced')
  final bool isSynced;
  @override
  @JsonKey(name: 'sync_threshold_seconds')
  final int syncThresholdSeconds;
  @override
  @JsonKey(name: 'client_ahead')
  final bool clientAhead;

  /// Create a copy of TimeCompareResult
  /// with the given fields replaced by the non-null parameter values.
  @override
  @JsonKey(includeFromJson: false, includeToJson: false)
  @pragma('vm:prefer-inline')
  _$TimeCompareResultCopyWith<_TimeCompareResult> get copyWith =>
      __$TimeCompareResultCopyWithImpl<_TimeCompareResult>(this, _$identity);

  @override
  Map<String, dynamic> toJson() {
    return _$TimeCompareResultToJson(
      this,
    );
  }

  @override
  bool operator ==(Object other) {
    return identical(this, other) ||
        (other.runtimeType == runtimeType &&
            other is _TimeCompareResult &&
            (identical(other.serverTime, serverTime) ||
                other.serverTime == serverTime) &&
            (identical(other.timezone, timezone) ||
                other.timezone == timezone) &&
            (identical(other.isDst, isDst) || other.isDst == isDst) &&
            (identical(other.offset, offset) || other.offset == offset) &&
            (identical(other.serverTimestamp, serverTimestamp) ||
                other.serverTimestamp == serverTimestamp) &&
            (identical(other.clientTime, clientTime) ||
                other.clientTime == clientTime) &&
            (identical(other.differenceSeconds, differenceSeconds) ||
                other.differenceSeconds == differenceSeconds) &&
            (identical(other.differenceMinutes, differenceMinutes) ||
                other.differenceMinutes == differenceMinutes) &&
            (identical(other.isSynced, isSynced) ||
                other.isSynced == isSynced) &&
            (identical(other.syncThresholdSeconds, syncThresholdSeconds) ||
                other.syncThresholdSeconds == syncThresholdSeconds) &&
            (identical(other.clientAhead, clientAhead) ||
                other.clientAhead == clientAhead));
  }

  @JsonKey(includeFromJson: false, includeToJson: false)
  @override
  int get hashCode => Object.hash(
      runtimeType,
      serverTime,
      timezone,
      isDst,
      offset,
      serverTimestamp,
      clientTime,
      differenceSeconds,
      differenceMinutes,
      isSynced,
      syncThresholdSeconds,
      clientAhead);

  @override
  String toString() {
    return 'TimeCompareResult(serverTime: $serverTime, timezone: $timezone, isDst: $isDst, offset: $offset, serverTimestamp: $serverTimestamp, clientTime: $clientTime, differenceSeconds: $differenceSeconds, differenceMinutes: $differenceMinutes, isSynced: $isSynced, syncThresholdSeconds: $syncThresholdSeconds, clientAhead: $clientAhead)';
  }
}

/// @nodoc
abstract mixin class _$TimeCompareResultCopyWith<$Res>
    implements $TimeCompareResultCopyWith<$Res> {
  factory _$TimeCompareResultCopyWith(
          _TimeCompareResult value, $Res Function(_TimeCompareResult) _then) =
      __$TimeCompareResultCopyWithImpl;
  @override
  @useResult
  $Res call(
      {@JsonKey(name: 'server_time') String serverTime,
      @JsonKey(name: 'timezone') String timezone,
      @JsonKey(name: 'is_dst') bool isDst,
      @JsonKey(name: 'offset') String offset,
      @JsonKey(name: 'server_timestamp') String serverTimestamp,
      @JsonKey(name: 'client_time') String clientTime,
      @JsonKey(name: 'difference_seconds') int differenceSeconds,
      @JsonKey(name: 'difference_minutes') double differenceMinutes,
      @JsonKey(name: 'is_synced') bool isSynced,
      @JsonKey(name: 'sync_threshold_seconds') int syncThresholdSeconds,
      @JsonKey(name: 'client_ahead') bool clientAhead});
}

/// @nodoc
class __$TimeCompareResultCopyWithImpl<$Res>
    implements _$TimeCompareResultCopyWith<$Res> {
  __$TimeCompareResultCopyWithImpl(this._self, this._then);

  final _TimeCompareResult _self;
  final $Res Function(_TimeCompareResult) _then;

  /// Create a copy of TimeCompareResult
  /// with the given fields replaced by the non-null parameter values.
  @override
  @pragma('vm:prefer-inline')
  $Res call({
    Object? serverTime = null,
    Object? timezone = null,
    Object? isDst = null,
    Object? offset = null,
    Object? serverTimestamp = null,
    Object? clientTime = null,
    Object? differenceSeconds = null,
    Object? differenceMinutes = null,
    Object? isSynced = null,
    Object? syncThresholdSeconds = null,
    Object? clientAhead = null,
  }) {
    return _then(_TimeCompareResult(
      serverTime: null == serverTime
          ? _self.serverTime
          : serverTime // ignore: cast_nullable_to_non_nullable
              as String,
      timezone: null == timezone
          ? _self.timezone
          : timezone // ignore: cast_nullable_to_non_nullable
              as String,
      isDst: null == isDst
          ? _self.isDst
          : isDst // ignore: cast_nullable_to_non_nullable
              as bool,
      offset: null == offset
          ? _self.offset
          : offset // ignore: cast_nullable_to_non_nullable
              as String,
      serverTimestamp: null == serverTimestamp
          ? _self.serverTimestamp
          : serverTimestamp // ignore: cast_nullable_to_non_nullable
              as String,
      clientTime: null == clientTime
          ? _self.clientTime
          : clientTime // ignore: cast_nullable_to_non_nullable
              as String,
      differenceSeconds: null == differenceSeconds
          ? _self.differenceSeconds
          : differenceSeconds // ignore: cast_nullable_to_non_nullable
              as int,
      differenceMinutes: null == differenceMinutes
          ? _self.differenceMinutes
          : differenceMinutes // ignore: cast_nullable_to_non_nullable
              as double,
      isSynced: null == isSynced
          ? _self.isSynced
          : isSynced // ignore: cast_nullable_to_non_nullable
              as bool,
      syncThresholdSeconds: null == syncThresholdSeconds
          ? _self.syncThresholdSeconds
          : syncThresholdSeconds // ignore: cast_nullable_to_non_nullable
              as int,
      clientAhead: null == clientAhead
          ? _self.clientAhead
          : clientAhead // ignore: cast_nullable_to_non_nullable
              as bool,
    ));
  }
}

/// @nodoc
mixin _$TimeHealth {
// Base uniforme
  @JsonKey(name: 'server_time')
  String get serverTime;
  @JsonKey(name: 'timezone')
  String get timezone;
  @JsonKey(name: 'is_dst')
  bool get isDst;
  @JsonKey(name: 'offset')
  String get offset;
  @JsonKey(name: 'server_timestamp')
  String get serverTimestamp; // Health
  @JsonKey(name: 'status')
  String get status; // "healthy" | ...
  @JsonKey(name: 'uptime')
  String? get uptime;
  @JsonKey(name: 'version')
  String get version;

  /// Create a copy of TimeHealth
  /// with the given fields replaced by the non-null parameter values.
  @JsonKey(includeFromJson: false, includeToJson: false)
  @pragma('vm:prefer-inline')
  $TimeHealthCopyWith<TimeHealth> get copyWith =>
      _$TimeHealthCopyWithImpl<TimeHealth>(this as TimeHealth, _$identity);

  /// Serializes this TimeHealth to a JSON map.
  Map<String, dynamic> toJson();

  @override
  bool operator ==(Object other) {
    return identical(this, other) ||
        (other.runtimeType == runtimeType &&
            other is TimeHealth &&
            (identical(other.serverTime, serverTime) ||
                other.serverTime == serverTime) &&
            (identical(other.timezone, timezone) ||
                other.timezone == timezone) &&
            (identical(other.isDst, isDst) || other.isDst == isDst) &&
            (identical(other.offset, offset) || other.offset == offset) &&
            (identical(other.serverTimestamp, serverTimestamp) ||
                other.serverTimestamp == serverTimestamp) &&
            (identical(other.status, status) || other.status == status) &&
            (identical(other.uptime, uptime) || other.uptime == uptime) &&
            (identical(other.version, version) || other.version == version));
  }

  @JsonKey(includeFromJson: false, includeToJson: false)
  @override
  int get hashCode => Object.hash(runtimeType, serverTime, timezone, isDst,
      offset, serverTimestamp, status, uptime, version);

  @override
  String toString() {
    return 'TimeHealth(serverTime: $serverTime, timezone: $timezone, isDst: $isDst, offset: $offset, serverTimestamp: $serverTimestamp, status: $status, uptime: $uptime, version: $version)';
  }
}

/// @nodoc
abstract mixin class $TimeHealthCopyWith<$Res> {
  factory $TimeHealthCopyWith(
          TimeHealth value, $Res Function(TimeHealth) _then) =
      _$TimeHealthCopyWithImpl;
  @useResult
  $Res call(
      {@JsonKey(name: 'server_time') String serverTime,
      @JsonKey(name: 'timezone') String timezone,
      @JsonKey(name: 'is_dst') bool isDst,
      @JsonKey(name: 'offset') String offset,
      @JsonKey(name: 'server_timestamp') String serverTimestamp,
      @JsonKey(name: 'status') String status,
      @JsonKey(name: 'uptime') String? uptime,
      @JsonKey(name: 'version') String version});
}

/// @nodoc
class _$TimeHealthCopyWithImpl<$Res> implements $TimeHealthCopyWith<$Res> {
  _$TimeHealthCopyWithImpl(this._self, this._then);

  final TimeHealth _self;
  final $Res Function(TimeHealth) _then;

  /// Create a copy of TimeHealth
  /// with the given fields replaced by the non-null parameter values.
  @pragma('vm:prefer-inline')
  @override
  $Res call({
    Object? serverTime = null,
    Object? timezone = null,
    Object? isDst = null,
    Object? offset = null,
    Object? serverTimestamp = null,
    Object? status = null,
    Object? uptime = freezed,
    Object? version = null,
  }) {
    return _then(_self.copyWith(
      serverTime: null == serverTime
          ? _self.serverTime
          : serverTime // ignore: cast_nullable_to_non_nullable
              as String,
      timezone: null == timezone
          ? _self.timezone
          : timezone // ignore: cast_nullable_to_non_nullable
              as String,
      isDst: null == isDst
          ? _self.isDst
          : isDst // ignore: cast_nullable_to_non_nullable
              as bool,
      offset: null == offset
          ? _self.offset
          : offset // ignore: cast_nullable_to_non_nullable
              as String,
      serverTimestamp: null == serverTimestamp
          ? _self.serverTimestamp
          : serverTimestamp // ignore: cast_nullable_to_non_nullable
              as String,
      status: null == status
          ? _self.status
          : status // ignore: cast_nullable_to_non_nullable
              as String,
      uptime: freezed == uptime
          ? _self.uptime
          : uptime // ignore: cast_nullable_to_non_nullable
              as String?,
      version: null == version
          ? _self.version
          : version // ignore: cast_nullable_to_non_nullable
              as String,
    ));
  }
}

/// Adds pattern-matching-related methods to [TimeHealth].
extension TimeHealthPatterns on TimeHealth {
  /// A variant of `map` that fallback to returning `orElse`.
  ///
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case final Subclass value:
  ///     return ...;
  ///   case _:
  ///     return orElse();
  /// }
  /// ```

  @optionalTypeArgs
  TResult maybeMap<TResult extends Object?>(
    TResult Function(_TimeHealth value)? $default, {
    required TResult orElse(),
  }) {
    final _that = this;
    switch (_that) {
      case _TimeHealth() when $default != null:
        return $default(_that);
      case _:
        return orElse();
    }
  }

  /// A `switch`-like method, using callbacks.
  ///
  /// Callbacks receives the raw object, upcasted.
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case final Subclass value:
  ///     return ...;
  ///   case final Subclass2 value:
  ///     return ...;
  /// }
  /// ```

  @optionalTypeArgs
  TResult map<TResult extends Object?>(
    TResult Function(_TimeHealth value) $default,
  ) {
    final _that = this;
    switch (_that) {
      case _TimeHealth():
        return $default(_that);
      case _:
        throw StateError('Unexpected subclass');
    }
  }

  /// A variant of `map` that fallback to returning `null`.
  ///
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case final Subclass value:
  ///     return ...;
  ///   case _:
  ///     return null;
  /// }
  /// ```

  @optionalTypeArgs
  TResult? mapOrNull<TResult extends Object?>(
    TResult? Function(_TimeHealth value)? $default,
  ) {
    final _that = this;
    switch (_that) {
      case _TimeHealth() when $default != null:
        return $default(_that);
      case _:
        return null;
    }
  }

  /// A variant of `when` that fallback to an `orElse` callback.
  ///
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case Subclass(:final field):
  ///     return ...;
  ///   case _:
  ///     return orElse();
  /// }
  /// ```

  @optionalTypeArgs
  TResult maybeWhen<TResult extends Object?>(
    TResult Function(
            @JsonKey(name: 'server_time') String serverTime,
            @JsonKey(name: 'timezone') String timezone,
            @JsonKey(name: 'is_dst') bool isDst,
            @JsonKey(name: 'offset') String offset,
            @JsonKey(name: 'server_timestamp') String serverTimestamp,
            @JsonKey(name: 'status') String status,
            @JsonKey(name: 'uptime') String? uptime,
            @JsonKey(name: 'version') String version)?
        $default, {
    required TResult orElse(),
  }) {
    final _that = this;
    switch (_that) {
      case _TimeHealth() when $default != null:
        return $default(
            _that.serverTime,
            _that.timezone,
            _that.isDst,
            _that.offset,
            _that.serverTimestamp,
            _that.status,
            _that.uptime,
            _that.version);
      case _:
        return orElse();
    }
  }

  /// A `switch`-like method, using callbacks.
  ///
  /// As opposed to `map`, this offers destructuring.
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case Subclass(:final field):
  ///     return ...;
  ///   case Subclass2(:final field2):
  ///     return ...;
  /// }
  /// ```

  @optionalTypeArgs
  TResult when<TResult extends Object?>(
    TResult Function(
            @JsonKey(name: 'server_time') String serverTime,
            @JsonKey(name: 'timezone') String timezone,
            @JsonKey(name: 'is_dst') bool isDst,
            @JsonKey(name: 'offset') String offset,
            @JsonKey(name: 'server_timestamp') String serverTimestamp,
            @JsonKey(name: 'status') String status,
            @JsonKey(name: 'uptime') String? uptime,
            @JsonKey(name: 'version') String version)
        $default,
  ) {
    final _that = this;
    switch (_that) {
      case _TimeHealth():
        return $default(
            _that.serverTime,
            _that.timezone,
            _that.isDst,
            _that.offset,
            _that.serverTimestamp,
            _that.status,
            _that.uptime,
            _that.version);
      case _:
        throw StateError('Unexpected subclass');
    }
  }

  /// A variant of `when` that fallback to returning `null`
  ///
  /// It is equivalent to doing:
  /// ```dart
  /// switch (sealedClass) {
  ///   case Subclass(:final field):
  ///     return ...;
  ///   case _:
  ///     return null;
  /// }
  /// ```

  @optionalTypeArgs
  TResult? whenOrNull<TResult extends Object?>(
    TResult? Function(
            @JsonKey(name: 'server_time') String serverTime,
            @JsonKey(name: 'timezone') String timezone,
            @JsonKey(name: 'is_dst') bool isDst,
            @JsonKey(name: 'offset') String offset,
            @JsonKey(name: 'server_timestamp') String serverTimestamp,
            @JsonKey(name: 'status') String status,
            @JsonKey(name: 'uptime') String? uptime,
            @JsonKey(name: 'version') String version)?
        $default,
  ) {
    final _that = this;
    switch (_that) {
      case _TimeHealth() when $default != null:
        return $default(
            _that.serverTime,
            _that.timezone,
            _that.isDst,
            _that.offset,
            _that.serverTimestamp,
            _that.status,
            _that.uptime,
            _that.version);
      case _:
        return null;
    }
  }
}

/// @nodoc
@JsonSerializable()
class _TimeHealth implements TimeHealth {
  const _TimeHealth(
      {@JsonKey(name: 'server_time') required this.serverTime,
      @JsonKey(name: 'timezone') required this.timezone,
      @JsonKey(name: 'is_dst') required this.isDst,
      @JsonKey(name: 'offset') required this.offset,
      @JsonKey(name: 'server_timestamp') required this.serverTimestamp,
      @JsonKey(name: 'status') required this.status,
      @JsonKey(name: 'uptime') this.uptime,
      @JsonKey(name: 'version') required this.version});
  factory _TimeHealth.fromJson(Map<String, dynamic> json) =>
      _$TimeHealthFromJson(json);

// Base uniforme
  @override
  @JsonKey(name: 'server_time')
  final String serverTime;
  @override
  @JsonKey(name: 'timezone')
  final String timezone;
  @override
  @JsonKey(name: 'is_dst')
  final bool isDst;
  @override
  @JsonKey(name: 'offset')
  final String offset;
  @override
  @JsonKey(name: 'server_timestamp')
  final String serverTimestamp;
// Health
  @override
  @JsonKey(name: 'status')
  final String status;
// "healthy" | ...
  @override
  @JsonKey(name: 'uptime')
  final String? uptime;
  @override
  @JsonKey(name: 'version')
  final String version;

  /// Create a copy of TimeHealth
  /// with the given fields replaced by the non-null parameter values.
  @override
  @JsonKey(includeFromJson: false, includeToJson: false)
  @pragma('vm:prefer-inline')
  _$TimeHealthCopyWith<_TimeHealth> get copyWith =>
      __$TimeHealthCopyWithImpl<_TimeHealth>(this, _$identity);

  @override
  Map<String, dynamic> toJson() {
    return _$TimeHealthToJson(
      this,
    );
  }

  @override
  bool operator ==(Object other) {
    return identical(this, other) ||
        (other.runtimeType == runtimeType &&
            other is _TimeHealth &&
            (identical(other.serverTime, serverTime) ||
                other.serverTime == serverTime) &&
            (identical(other.timezone, timezone) ||
                other.timezone == timezone) &&
            (identical(other.isDst, isDst) || other.isDst == isDst) &&
            (identical(other.offset, offset) || other.offset == offset) &&
            (identical(other.serverTimestamp, serverTimestamp) ||
                other.serverTimestamp == serverTimestamp) &&
            (identical(other.status, status) || other.status == status) &&
            (identical(other.uptime, uptime) || other.uptime == uptime) &&
            (identical(other.version, version) || other.version == version));
  }

  @JsonKey(includeFromJson: false, includeToJson: false)
  @override
  int get hashCode => Object.hash(runtimeType, serverTime, timezone, isDst,
      offset, serverTimestamp, status, uptime, version);

  @override
  String toString() {
    return 'TimeHealth(serverTime: $serverTime, timezone: $timezone, isDst: $isDst, offset: $offset, serverTimestamp: $serverTimestamp, status: $status, uptime: $uptime, version: $version)';
  }
}

/// @nodoc
abstract mixin class _$TimeHealthCopyWith<$Res>
    implements $TimeHealthCopyWith<$Res> {
  factory _$TimeHealthCopyWith(
          _TimeHealth value, $Res Function(_TimeHealth) _then) =
      __$TimeHealthCopyWithImpl;
  @override
  @useResult
  $Res call(
      {@JsonKey(name: 'server_time') String serverTime,
      @JsonKey(name: 'timezone') String timezone,
      @JsonKey(name: 'is_dst') bool isDst,
      @JsonKey(name: 'offset') String offset,
      @JsonKey(name: 'server_timestamp') String serverTimestamp,
      @JsonKey(name: 'status') String status,
      @JsonKey(name: 'uptime') String? uptime,
      @JsonKey(name: 'version') String version});
}

/// @nodoc
class __$TimeHealthCopyWithImpl<$Res> implements _$TimeHealthCopyWith<$Res> {
  __$TimeHealthCopyWithImpl(this._self, this._then);

  final _TimeHealth _self;
  final $Res Function(_TimeHealth) _then;

  /// Create a copy of TimeHealth
  /// with the given fields replaced by the non-null parameter values.
  @override
  @pragma('vm:prefer-inline')
  $Res call({
    Object? serverTime = null,
    Object? timezone = null,
    Object? isDst = null,
    Object? offset = null,
    Object? serverTimestamp = null,
    Object? status = null,
    Object? uptime = freezed,
    Object? version = null,
  }) {
    return _then(_TimeHealth(
      serverTime: null == serverTime
          ? _self.serverTime
          : serverTime // ignore: cast_nullable_to_non_nullable
              as String,
      timezone: null == timezone
          ? _self.timezone
          : timezone // ignore: cast_nullable_to_non_nullable
              as String,
      isDst: null == isDst
          ? _self.isDst
          : isDst // ignore: cast_nullable_to_non_nullable
              as bool,
      offset: null == offset
          ? _self.offset
          : offset // ignore: cast_nullable_to_non_nullable
              as String,
      serverTimestamp: null == serverTimestamp
          ? _self.serverTimestamp
          : serverTimestamp // ignore: cast_nullable_to_non_nullable
              as String,
      status: null == status
          ? _self.status
          : status // ignore: cast_nullable_to_non_nullable
              as String,
      uptime: freezed == uptime
          ? _self.uptime
          : uptime // ignore: cast_nullable_to_non_nullable
              as String?,
      version: null == version
          ? _self.version
          : version // ignore: cast_nullable_to_non_nullable
              as String,
    ));
  }
}

// dart format on
