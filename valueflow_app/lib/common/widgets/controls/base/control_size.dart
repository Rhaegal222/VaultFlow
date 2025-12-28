enum ControlSize {
  full(null),
  half(null),
  flexible(null),
  value(null);

  final double? customWidth;

  const ControlSize(this.customWidth);

  // Factory per creare un size con valore custom
  static ControlSize custom(double width) => value;
}
