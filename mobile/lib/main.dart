import 'package:flutter/material.dart';

import 'app.dart';
import 'core/state/app_state.dart';
import 'core/storage/settings_store.dart';
import 'core/storage/token_store.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  final state = AppState(settings: SettingsStore(), tokens: TokenStore());
  await state.init();
  runApp(KarakasaApp(state: state));
}
