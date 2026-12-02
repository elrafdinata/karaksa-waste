import 'package:flutter/material.dart';
import 'package:file_selector/file_selector.dart';
import 'package:flutter/services.dart';
import 'package:image_picker/image_picker.dart';
import 'package:webview_flutter/webview_flutter.dart';
import 'package:webview_flutter_android/webview_flutter_android.dart';

import '../../core/api/api_client.dart';
import '../../core/api/api_exception.dart';
import '../../core/config/app_config.dart';
import '../../core/contact/app_contact.dart';
import '../../core/permissions/app_permissions.dart';
import '../../core/state/app_state.dart';
import '../../core/ui/kw_art.dart';
import '../settings/server_settings_screen.dart';

/// Penanda di user-agent agar server tahu halaman dibuka dari aplikasi
/// (tampilan tetap sama; hanya tombol Keluar diteruskan ke aplikasi).
const String embeddedUserAgentMarker = 'KarakasaApp/1 KWBuild/${AppConfig.appBuild}';

/// Alamat halaman web untuk sebuah jalur, atau null bila alamat server tidak sah.
Uri? webMenuUri(String serverUrl, [String path = '/dashboard']) {
  final uri = Uri.tryParse(serverUrl.trim());
  if (uri == null || uri.host.isEmpty) {
    return null;
  }
  if (uri.scheme != 'http' && uri.scheme != 'https') {
    return null;
  }
  return Uri(
    scheme: uri.scheme,
    host: uri.host,
    port: uri.hasPort ? uri.port : null,
    path: path.startsWith('/') ? path : '/$path',
  );
}

/// Jalur web yang berarti sesi sudah berakhir (halaman depan publik atau login web).
bool isWebExitPath(String path) {
  final p = path.length > 1 && path.endsWith('/') ? path.substring(0, path.length - 1) : path;
  return p == '' || p == '/' || p == '/login' || p == '/logout' || p == '/toko';
}

/// Menangkap semua formulir ke /logout lalu meneruskannya ke aplikasi.
const String _logoutHook = '''
(function(){
  if (window.__kwLogoutHook) { return; }
  window.__kwLogoutHook = true;
  document.addEventListener('submit', function(e){
    var f = e.target, a = (f && f.getAttribute && f.getAttribute('action')) || '';
    if (/\\/logout\\/?\$/.test(a)) {
      e.preventDefault(); e.stopPropagation();
      if (window.KarakasaApp) { window.KarakasaApp.postMessage('logout'); }
    }
  }, true);
})();
''';

/// Di formulir titik fasilitas (ada isian latitude dan longitude), tambahkan tombol "Gunakan lokasi saya".
const String _geoHook = '''
(function(){
  var la=document.querySelector('input[name="latitude"]'), lo=document.querySelector('input[name="longitude"]');
  if(!la||!lo||document.getElementById('kw-geo-btn')){return;}
  var wrap=document.createElement('div'); wrap.style.cssText='margin:10px 0;display:flex;flex-direction:column;gap:6px';
  var b=document.createElement('button'); b.type='button'; b.id='kw-geo-btn'; b.className='kw-btn'; b.textContent='Gunakan lokasi saya';
  var m=document.createElement('p'); m.style.cssText='font-size:13px;opacity:.8;margin:0';
  function fire(el){el.dispatchEvent(new Event('input',{bubbles:true}));el.dispatchEvent(new Event('change',{bubbles:true}));}
  b.onclick=function(){
    if(!navigator.geolocation){m.textContent='Lokasi tidak tersedia di perangkat ini.';return;}
    m.textContent='Mencari lokasi\u2026'; b.disabled=true;
    navigator.geolocation.getCurrentPosition(function(p){
      la.value=p.coords.latitude.toFixed(7); lo.value=p.coords.longitude.toFixed(7); fire(la); fire(lo);
      m.textContent='Koordinat terisi (akurasi \u00b1'+Math.round(p.coords.accuracy)+' m).'; b.disabled=false;
    },function(){m.textContent='Lokasi tidak bisa dibaca. Pastikan izin lokasi dan GPS aktif.'; b.disabled=false;},
    {enableHighAccuracy:true,timeout:15000,maximumAge:0});
  };
  wrap.appendChild(b); wrap.appendChild(m);
  var host=lo.parentElement; host.parentElement.insertBefore(wrap, host.nextSibling);
})();
''';

/// Alamat masuk-otomatis: [relative] (mis. "/app-login?ticket=...") diselesaikan terhadap server yang sama.
Uri? webTicketUri(String serverUrl, String relative) {
  final base = webMenuUri(serverUrl, '/');
  final rel = Uri.tryParse(relative);
  if (base == null || rel == null || rel.hasScheme || rel.hasAuthority) {
    return null;
  }
  return base.resolveUri(rel);
}

/// true bila [target] berada di server yang sama dengan [base] (alamat luar tidak dibuka di sini).
bool isSameServer(Uri base, Uri target) {
  return target.scheme == base.scheme && target.host == base.host && target.port == base.port;
}

/// Menampilkan halaman web KARAKSA WASTE di dalam aplikasi.
/// Masuk otomatis: aplikasi meminta tiket sekali pakai ke server (memakai token login aplikasi),
/// lalu WebView menukarnya menjadi sesi web biasa. Tidak ada login kedua.
/// Mode [shell]: layar penuh tanpa bilah atas aplikasi (sidebar dan header milik web sendiri).
class WebMenuScreen extends StatefulWidget {
  const WebMenuScreen({super.key, this.title = '', required this.path, this.shell = false});

  final String title;
  final String path;
  final bool shell;

  @override
  State<WebMenuScreen> createState() => _WebMenuScreenState();
}

class _WebMenuScreenState extends State<WebMenuScreen> {
  WebViewController? _controller;
  Uri? _start;
  ApiClient? _api;
  AppState? _app;
  String _serverUrl = '';
  int _progress = 0;
  bool _failed = false;
  bool _ready = false;
  bool _overlayGone = false;
  bool _loggingOut = false;
  bool _introShown = false;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (_controller != null || _failed) {
      return;
    }
    final app = context.app;
    _app = app;
    _api = app.api;
    _serverUrl = app.serverUrl;
    final start = webMenuUri(_serverUrl, widget.path);
    _start = start;
    if (start == null) {
      _failed = true;
      return;
    }
    final controller = WebViewController();
    // Bunyi notifikasi dari lonceng web harus bisa diputar tanpa menunggu ketukan pengguna.
    final platform = controller.platform;
    if (platform is AndroidWebViewController) {
      platform.setMediaPlaybackRequiresUserGesture(false);
      // Lokasi dari halaman web (tombol "Gunakan lokasi saya"): jelaskan dulu, baru minta izin sistem.
      platform.setGeolocationPermissionsPromptCallbacks(
        onShowPrompt: (request) async {
          final ok = mounted && await AppPermissions.ensure(context, AppPermission.location);
          return GeolocationPermissionsResponse(allow: ok, retain: ok);
        },
      );
      // Unggah berkas dari halaman web: foto kamera atau berkas, dengan izin kamera yang dijelaskan dulu.
      platform.setOnShowFileSelector(_pickFiles);
    }
    controller
      ..setJavaScriptMode(JavaScriptMode.unrestricted)
      ..addJavaScriptChannel(
        'KarakasaApp',
        onMessageReceived: (message) {
          // Tombol Keluar di web diteruskan ke aplikasi: cabut token, hapus sesi web, kembali ke layar masuk.
          if (message.message == 'logout') {
            _endSession();
          } else if (message.message == 'notify') {
            // Notifikasi baru di lonceng: getar singkat (bunyinya diputar oleh halaman web).
            HapticFeedback.mediumImpact();
          }
        },
      )
      ..setNavigationDelegate(
        NavigationDelegate(
          onNavigationRequest: (request) {
            final target = Uri.tryParse(request.url);
            if (target != null && isExternalLink(target)) {
              openExternal(target);
              return NavigationDecision.prevent;
            }
            if (target == null || !isSameServer(start, target)) {
              return NavigationDecision.prevent;
            }
            // Halaman depan/login web tidak boleh tampil di aplikasi: kembali ke layar masuk native.
            if (isWebExitPath(target.path)) {
              _endSession();
              return NavigationDecision.prevent;
            }
            return NavigationDecision.navigate;
          },
          onPageStarted: (url) {
            if (mounted) {
              setState(() {
                _failed = false;
                _progress = 0;
              });
            }
            _maybeReauth(url);
          },
          onUrlChange: (change) {
            final u = change.url;
            if (u != null) {
              _maybeReauth(u);
            }
          },
          onProgress: (value) {
            if (mounted) {
              setState(() => _progress = value);
            }
          },
          onPageFinished: (_) {
            if (mounted) {
              setState(() {
                _progress = 100;
                _ready = true;
              });
            }
            // Menandai halaman sebagai dibuka dari aplikasi (menyembunyikan bilah loading web).
            controller.runJavaScript("document.documentElement.classList.add('kw-embedded')").catchError((_) {});
            // Semua formulir Keluar langsung diserahkan ke aplikasi (tanpa berpindah halaman web).
            controller.runJavaScript(_logoutHook).catchError((_) {});
            controller.runJavaScript(_geoHook).catchError((_) {});
            if (widget.shell && !_introShown) {
              _introShown = true;
              WidgetsBinding.instance.addPostFrameCallback((_) {
                if (mounted) {
                  AppPermissions.introOnce(context);
                }
              });
            }
            controller.currentUrl().then((u) {
              if (u != null) {
                _maybeReauth(u);
              }
            }).catchError((_) {});
          },
          onWebResourceError: (error) {
            if (error.isForMainFrame == false) {
              return;
            }
            if (mounted) {
              setState(() {
                _failed = true;
                _ready = true;
              });
            }
          },
        ),
      );
    _controller = controller;
    _init(controller);
  }

  /// Menambahkan penanda aplikasi ke user-agent, lalu masuk otomatis dan memuat halaman.
  Future<void> _init(WebViewController controller) async {
    try {
      final base = await controller.getUserAgent();
      await controller.setUserAgent('${base ?? 'Mozilla/5.0'} $embeddedUserAgentMarker');
    } catch (_) {
      // Tanpa penanda tombol Keluar di web hanya mengakhiri sesi web (bukan token aplikasi).
    }
    await _load();
  }

  /// Meminta tiket baru (sekali pakai) dan memuatnya. Bila gagal, buka halaman biasa
  /// (server akan meminta login web).
  Future<void> _load() async {
    final controller = _controller;
    final start = _start;
    final api = _api;
    if (controller == null || start == null || api == null) {
      return;
    }
    Uri entry = start;
    try {
      final res = await api.post('/auth/web-ticket', body: {'path': widget.path}, expireSession: false);
      final data = res.data;
      final url = data is Map ? data['url']?.toString() : null;
      final ticket = url == null ? null : webTicketUri(_serverUrl, url);
      if (ticket != null) {
        entry = ticket;
      }
    } on ApiException catch (e) {
      // Sesi sudah berakhir karena tidak aktif (atau token dicabut): kembali ke layar masuk.
      if (e.kind == ApiErrorKind.unauthorized) {
        await _endSession();
        return;
      }
    } catch (_) {
      // Lanjut tanpa tiket.
    }
    if (!mounted) {
      return;
    }
    await controller.loadRequest(entry);
  }

  /// Halaman login web ditutup. Kalau halaman itu muncul, sesi web sudah berakhir:
  /// kembali ke layar masuk di aplikasi (login + kode email), tanpa masuk-otomatis diam-diam.
  void _maybeReauth(String url) {
    final uri = Uri.tryParse(url);
    if (_loggingOut || uri == null || !isWebExitPath(uri.path)) {
      return;
    }
    _endSession();
  }

  /// Akhiri sesi: kosongkan halaman web dan cookie-nya dulu (supaya tidak ada halaman web yang tersisa
  /// di layar), lalu cabut token dan kembali ke layar masuk native.
  Future<void> _endSession() async {
    if (_loggingOut) {
      return;
    }
    _loggingOut = true;
    try {
      await _controller?.loadRequest(Uri.parse('about:blank'));
      await WebViewCookieManager().clearCookies();
    } catch (_) {
      // Tetap lanjut keluar.
    }
    try {
      await _app?.logout();
    } catch (_) {
      await _app?.signOut();
    }
  }

  /// Pemilih berkas untuk <input type=file>: ambil foto (kamera) atau pilih berkas.
  Future<List<String>> _pickFiles(FileSelectorParams params) async {
    if (!mounted) {
      return const [];
    }
    final types = params.acceptTypes.map((t) => t.toLowerCase()).toList();
    final imagesOnly = types.isNotEmpty && types.every((t) => t.startsWith('image/') || RegExp(r'^\.(jpe?g|png|webp|gif)$').hasMatch(t));
    final imagesAllowed = types.isEmpty || types.any((t) => t.startsWith('image/') || t == '*/*' || RegExp(r'^\.(jpe?g|png|webp)$').hasMatch(t));

    String? choice = params.isCaptureEnabled && imagesAllowed ? 'camera' : null;
    choice ??= await showModalBottomSheet<String>(
      context: context,
      showDragHandle: true,
      builder: (ctx) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            if (imagesAllowed)
              ListTile(
                leading: const Icon(Icons.photo_camera_outlined),
                title: const Text('Ambil foto'),
                onTap: () => Navigator.of(ctx).pop('camera'),
              ),
            ListTile(
              leading: const Icon(Icons.folder_open_outlined),
              title: Text(imagesOnly ? 'Pilih dari galeri' : 'Pilih berkas'),
              onTap: () => Navigator.of(ctx).pop('files'),
            ),
          ],
        ),
      ),
    );
    if (choice == null || !mounted) {
      return const [];
    }

    try {
      if (choice == 'camera') {
        if (!await AppPermissions.ensure(context, AppPermission.camera)) {
          return const [];
        }
        final shot = await ImagePicker().pickImage(source: ImageSource.camera, imageQuality: 85, maxWidth: 2200);
        return shot == null ? const [] : [Uri.file(shot.path).toString()];
      }
      final groups = imagesOnly ? const [XTypeGroup(label: 'Gambar', mimeTypes: ['image/*'])] : const <XTypeGroup>[];
      final files = params.mode == FileSelectorMode.openMultiple
          ? await openFiles(acceptedTypeGroups: groups)
          : [if (await openFile(acceptedTypeGroups: groups) case final f?) f];
      return files.map((f) => Uri.file(f.path).toString()).toList();
    } catch (_) {
      return const [];
    }
  }

  void _retry() {
    setState(() => _failed = false);
    _load();
  }

  Widget _errorPanel(BuildContext context) {
    return KwErrorView(
      message: 'Halaman gagal dimuat. Periksa koneksi internet lalu coba lagi.',
      onRetry: _retry,
      actions: [
        if (widget.shell) ...[
          const SizedBox(height: 6),
          TextButton(
            onPressed: () => Navigator.of(context).push(
              MaterialPageRoute<void>(builder: (_) => const ServerSettingsScreen()),
            ),
            child: Text(context.t('Ubah alamat server'), style: const TextStyle(color: kwAccent)),
          ),
          TextButton(
            onPressed: () => _app?.logout(),
            child: Text(context.t('Keluar'), style: const TextStyle(color: kwMuted)),
          ),
        ],
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final controller = _controller;
    final loading = _progress > 0 && _progress < 100 && !_failed;

    final Widget body;
    if (_failed || controller == null) {
      body = _errorPanel(context);
    } else {
      // Layar pembuka bermerek menutupi WebView sampai halaman pertama selesai dimuat, lalu memudar.
      body = Stack(
        fit: StackFit.expand,
        children: [
          WebViewWidget(controller: controller),
          if (!_overlayGone)
            IgnorePointer(
              ignoring: _ready,
              child: AnimatedOpacity(
                opacity: _ready ? 0 : 1,
                duration: const Duration(milliseconds: 500),
                curve: Curves.easeOut,
                // Setelah memudar, layar pembuka dilepas agar animasinya berhenti (hemat baterai).
                onEnd: () {
                  if (_ready && mounted) {
                    setState(() => _overlayGone = true);
                  }
                },
                child: const KwSplash(message: 'Memuat halaman…'),
              ),
            ),
        ],
      );
    }

    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) async {
        if (didPop) {
          return;
        }
        final navigator = Navigator.of(context);
        if (controller != null && await controller.canGoBack()) {
          await controller.goBack();
        } else if (widget.shell) {
          await SystemNavigator.pop();
        } else {
          navigator.pop();
        }
      },
      child: widget.shell
          ? Scaffold(
              backgroundColor: _overlayGone ? null : kwBg1,
              body: SafeArea(
                child: Column(
                  children: [
                    Expanded(child: body),
                  ],
                ),
              ),
            )
          : Scaffold(
              appBar: AppBar(
                title: Text(widget.title),
                actions: [
                  IconButton(
                    tooltip: context.t('Muat ulang'),
                    icon: const Icon(Icons.refresh),
                    onPressed: controller == null ? null : controller.reload,
                  ),
                ],
                bottom: loading
                    ? PreferredSize(
                        preferredSize: const Size.fromHeight(3),
                        child: LinearProgressIndicator(value: _progress / 100, minHeight: 3),
                      )
                    : null,
              ),
              body: body,
            ),
    );
  }
}
