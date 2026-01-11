# Sistema di Policy per il Controllo degli Accessi

## Panoramica

Il sistema **Policy** permette di mostrare o nascondere widget in base ai permessi e ruoli dell'utente. Include:

- **Policy**: Interfaccia per definire regole di accesso
- **PolicyGate**: Widget che applica le policy
- **Widget Extensions**: Metodi comodi per applicare policy con sintassi "decorator"

---

## Componenti Implementati

### 1. Policy (Domain Layer)

**File**: [policy.dart](file:///Users/macmini/Desktop/git/vaultflow_app/lib/features/auth/domain/entities/policy.dart)

#### Policy Base

```dart
abstract class Policy extends Equatable {
  bool check(UserEntity user);
}
```

#### Policy Implementate

- **`PermissionPolicy(String permission)`**: Verifica se l'utente ha un permesso specifico
- **`RolePolicy(String role)`**: Verifica se l'utente ha un ruolo specifico
- **`AnyPolicy(List<Policy> policies)`**: Soddisfatta se ALMENO UNA delle policy è vera (logica OR)
- **`AllPolicy(List<Policy> policies)`**: Soddisfatta solo se TUTTE le policy sono vere (logica AND)
- **`AlwaysAllowPolicy()`**: Sempre soddisfatta
- **`AlwaysDenyPolicy()`**: Mai soddisfatta

### 2. PolicyGate Widget

**File**: [policy_gate.dart](file:///Users/macmini/Desktop/git/vaultflow_app/lib/common/widgets/access/policy_gate.dart)

Widget che renderizza condizionalmente il `child` in base alla policy:

```dart
PolicyGate(
  policy: PermissionPolicy('edit-users'),
  child: EditButton(),
  fallback: SizedBox.shrink(), // Opzionale, default nasconde
)
```

### 3. Widget Extensions

**File**: [widget_policy_extension.dart](file:///Users/macmini/Desktop/git/vaultflow_app/lib/common/extensions/widget_policy_extension.dart)

Estensioni su `Widget` per sintassi decorator:

```dart
extension WidgetPolicyExtension on Widget {
  Widget withPermission(String permission, {Widget fallback})
  Widget withRole(String role, {Widget fallback})
  Widget withPolicy(Policy policy, {Widget fallback})
  Widget withAnyPolicy(List<Policy> policies, {Widget fallback})
  Widget withAllPolicy(List<Policy> policies, {Widget fallback})
}
```

### 4. Integrazione in ModernAppBar

**File**: [modern_app_bar.dart](file:///Users/macmini/Desktop/git/vaultflow_app/lib/common/widgets/app_bars/modern_app_bar.dart)

Aggiunto il campo `policy` a `IconButtonSpec`:

```dart
class IconButtonSpec {
  final IconData icon;
  final VoidCallback onPressed;
  final Policy? policy; // ← NUOVO

  const IconButtonSpec({
    required this.icon,
    required this.onPressed,
    this.policy,
  });
}
```

---

## Esempi d'Uso

### Esempio 1: Nascondere un pulsante in base al permesso

```dart
ElevatedButton(
  onPressed: () => deleteUser(),
  child: Text('Elimina'),
).withPermission('delete-users');
```

### Esempio 2: Mostrare contenuto solo agli admin

```dart
AdminPanel().withRole('admin');
```

### Esempio 3: Policy complesse con logica AND/OR

```dart
// Mostra se utente è admin O manager
ManagerialTools().withAnyPolicy([
  RolePolicy('admin'),
  RolePolicy('manager'),
]);

// Mostra solo se utente ha ENTRAMBI i permessi
SensitiveData().withAllPolicy([
  PermissionPolicy('read-sensitive'),
  PermissionPolicy('export-data'),
]);
```

### Esempio 4: Icona in AppBar con policy

```dart
ModernAppBar(
  title: 'Dashboard',
  actions: [
    IconButtonSpec(
      icon: HugeIcons.strokeRoundedMenu01,
      onPressed: () => showMenu(),
      policy: const PermissionPolicy('read-debug'), // ← Solo per chi ha questo permesso
    ),
  ],
)
```

### Esempio 5: Policy personalizzata

```dart
class CustomPolicy extends Policy {
  @override
  bool check(UserEntity user) {
    // Logica personalizzata
    return user.roles.contains('admin') &&
           user.permissions.contains('manage-all');
  }
}

// Uso
Widget().withPolicy(CustomPolicy());
```

---

## Come Funziona Internamente

1. **PolicyGate** ascolta `UserProfileCubit` tramite `BlocBuilder`
2. Quando lo stato è `UserProfileLoaded`, ottiene l'utente corrente
3. Chiama `policy.check(user)` per verificare la condizione
4. Se la policy è soddisfatta → mostra `child`
5. Se non è soddisfatta → mostra `fallback` (default: `SizedBox.shrink()`)

```dart
BlocBuilder<UserProfileCubit, UserProfileState>(
  builder: (context, state) {
    if (state is! UserProfileLoaded) return fallback;

    return policy.check(state.user) ? child : fallback;
  },
)
```

---

## Casi d'Uso Comuni

| Scenario                            | Soluzione                                                        |
| ----------------------------------- | ---------------------------------------------------------------- |
| Nascondere un menu solo per admin   | `.withRole('admin')`                                             |
| Mostrare pulsante solo con permesso | `.withPermission('nome-permesso')`                               |
| Nascondere sezione per utenti base  | `.withAnyPolicy([RolePolicy('admin'), RolePolicy('manager')])`   |
| Icona in app bar condizionale       | Aggiungere `policy: PermissionPolicy('...')` in `IconButtonSpec` |
| Widget condizionale complesso       | Usare `PolicyGate` direttamente con policy personalizzata        |

---

## Note Importanti

⚠️ **Permessi vs Widget**: La policy controlla solo la VISUALIZZAZIONE. La logica di business e le chiamate API devono essere protette anche lato backend.

✅ **Provider Globale**: `UserProfileCubit` è fornito a livello app in `app.dart`, quindi `PolicyGate` funziona ovunque nell'albero dei widget.

🔍 **Fallback**: Se non specifichi un `fallback`, il widget viene semplicemente nascosto (`SizedBox.shrink()`).

---

## Verifica

Il sistema è stato testato con successo:

- ✅ Policy implementate nel domain layer
- ✅ PolicyGate funzionante
- ✅ Widget extensions operative
- ✅ Integrazione in ModernAppBar completata
- ✅ Test pratico: icona menu nascosta per utenti senza permesso `read-debug`
