class AppPermissions {
  static const debug = _Debug();
  static const users = _Users();
  static const roles = _Roles();
  static const assets = _Assets();
  static const funds = _Funds();
  static const garage = _Garage();
  static const transactions = _Transactions();
  static const sync = _Sync();
}

class _Debug {
  const _Debug();
  final read = 'read-debug';
}

class _Users {
  const _Users();
  final create = 'create-users';
  final update = 'update-users';
  final delete = 'delete-users';
  final read = 'read-users';
  final lock = 'lock-users';
}

class _Roles {
  const _Roles();
  final assign = 'assign-roles';
  final read = 'read-roles';
  final create = 'create-roles';
}

class _Assets {
  const _Assets();
  final read = 'read-assets';
  final create = 'create-asset';
  final update = 'update-asset';
  final delete = 'delete-asset';
}

class _Funds {
  const _Funds();
  final read = 'read-funds';
  final create = 'create-fund';
  final update = 'update-fund';
  final delete = 'delete-fund';
}

class _Garage {
  const _Garage();
  final read = 'read-garage';
  final create = 'create-vehicle';
  final update = 'update-vehicle';
  final delete = 'delete-vehicle';
}

class _Transactions {
  const _Transactions();
  final read = 'read-transactions';
  final create = 'create-transaction';
  final update = 'update-transaction';
  final delete = 'delete-transaction';
}

class _Sync {
  const _Sync();
  final read = 'read-sync';
  final execute = 'execute-sync';
}
