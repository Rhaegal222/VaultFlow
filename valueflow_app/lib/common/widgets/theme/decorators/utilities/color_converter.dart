// utilities/color_converter.dart (SPOSTATO da core)
import 'package:flutter/material.dart';
import 'package:json_annotation/json_annotation.dart';

class ColorConverter implements JsonConverter<Color?, int?> {
  const ColorConverter();

  @override
  Color? fromJson(int? json) => json == null ? null : Color(json);

  @override
  int? toJson(Color? object) => object?.toARGB32();
}

class ColorListConverter implements JsonConverter<List<Color>?, List<int>?> {
  const ColorListConverter();

  @override
  List<Color>? fromJson(List<int>? json) => json?.map((e) => Color(e)).toList();

  @override
  List<int>? toJson(List<Color>? object) =>
      object?.map((e) => e.toARGB32()).toList();
}
