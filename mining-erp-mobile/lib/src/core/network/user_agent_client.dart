import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;
import 'package:http/io_client.dart';

/// HTTP client tuned for the staging host in front of the backend.
///
/// It solves three device-only failures that do not reproduce from a desktop:
///
///  1. **WAF User-Agent block.** cPanel + ModSecurity reject the default Dart
///     `dart:io` User-Agent with `406 Not Acceptable`, so every request presents
///     a conventional browser User-Agent instead.
///
///  2. **Broken system / Private DNS.** When the device has a failing Private
///     DNS (DNS-over-TLS) or a resolver that will not answer for the host, the
///     system resolver throws `SocketException: No address associated with
///     hostname` on every network — while browsers keep working because they run
///     their own secure DNS. We resolve the host ourselves over DNS-over-HTTPS
///     (Cloudflare, reached by literal IP so no system DNS is involved) and then
///     connect to the resolved address, mirroring the browser.
///
///  3. **Broken-IPv6 networks.** Resolution prefers IPv4 so links that advertise
///     but cannot route IPv6 behave like the browser's Happy Eyeballs fallback.
class UserAgentClient extends http.BaseClient {
  UserAgentClient([http.Client? inner]) : _inner = inner ?? _buildDefault();

  static const String userAgent =
      'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 '
      '(KHTML, like Gecko) Chrome/124.0.0.0 Mobile Safari/537.36 MineOSMobile';

  final http.Client _inner;

  static http.Client _buildDefault() {
    final httpClient = HttpClient()
      ..userAgent = userAgent
      ..connectionFactory = (uri, proxyHost, proxyPort) async {
        final host = proxyHost ?? uri.host;
        final port = proxyPort ?? uri.port;
        final address = await _resolve(host);

        return Socket.startConnect(address ?? host, port);
      };

    return IOClient(httpClient);
  }

  /// Returns a concrete [InternetAddress] for [host], or `null` to let the OS
  /// try the hostname directly as a last resort.
  static Future<Object?> _resolve(String host) async {
    final literal = InternetAddress.tryParse(host);
    if (literal != null) {
      return literal;
    }

    // 1. System resolver — the fast path on healthy networks (IPv4 preferred).
    try {
      final addresses = await InternetAddress.lookup(host)
          .timeout(const Duration(seconds: 3));
      if (addresses.isNotEmpty) {
        addresses.sort(
          (a, b) => (a.type == InternetAddressType.IPv4 ? 0 : 1)
              .compareTo(b.type == InternetAddressType.IPv4 ? 0 : 1),
        );
        return addresses.first;
      }
    } catch (_) {
      // Fall back to DoH when the system / Private DNS resolver fails.
    }

    // 2. DNS-over-HTTPS via Cloudflare. `1.1.1.1` is a literal IP, so reaching
    //    it needs no name resolution and bypasses a broken Private DNS entirely.
    try {
      return await _resolveViaDoH(host).timeout(const Duration(seconds: 6));
    } catch (_) {
      return null;
    }
  }

  static Future<InternetAddress?> _resolveViaDoH(String host) async {
    final client = HttpClient();
    try {
      final request = await client.getUrl(
        Uri.parse('https://1.1.1.1/dns-query?name=$host&type=A'),
      );
      request.headers.set(HttpHeaders.acceptHeader, 'application/dns-json');
      final response = await request.close();
      final body = await response.transform(utf8.decoder).join();
      final decoded = jsonDecode(body) as Map<String, dynamic>;
      final answers = (decoded['Answer'] as List<dynamic>?) ?? const [];

      for (final answer in answers) {
        if (answer is Map && answer['type'] == 1) {
          final data = answer['data'];
          if (data is String) {
            final parsed = InternetAddress.tryParse(data);
            if (parsed != null) {
              return parsed;
            }
          }
        }
      }
    } finally {
      client.close();
    }

    return null;
  }

  @override
  Future<http.StreamedResponse> send(http.BaseRequest request) {
    request.headers.putIfAbsent('User-Agent', () => userAgent);
    return _inner.send(request);
  }

  @override
  void close() => _inner.close();
}
