import 'dart:io';
import 'dart:typed_data';

import 'package:path_provider/path_provider.dart';

final class PendingEvidenceFile {
  const PendingEvidenceFile({
    required this.path,
    required this.sizeBytes,
  });

  final String path;
  final int sizeBytes;
}

class EvidenceFileStore {
  const EvidenceFileStore();

  Future<PendingEvidenceFile> save({
    required Uint8List bytes,
    required String fileName,
  }) async {
    final directory = await _directory();
    await directory.create(recursive: true);

    final safeName =
        '${DateTime.now().millisecondsSinceEpoch}_${fileName.replaceAll(RegExp(r'[^a-zA-Z0-9._-]'), '_')}';
    final file = File('${directory.path}/$safeName');
    await file.writeAsBytes(bytes, flush: true);

    return PendingEvidenceFile(
      path: file.path,
      sizeBytes: bytes.length,
    );
  }

  Future<Uint8List> read(String path) async {
    return File(path).readAsBytes();
  }

  Future<void> delete(String path) async {
    final file = File(path);
    if (await file.exists()) {
      await file.delete();
    }
  }

  Future<void> prune({
    required Set<String> retainedPaths,
    required Duration maxAge,
  }) async {
    final directory = await _directory();
    if (!await directory.exists()) {
      return;
    }

    final threshold = DateTime.now().subtract(maxAge);
    await for (final entity in directory.list()) {
      if (entity is! File) {
        continue;
      }

      final path = entity.path;
      if (retainedPaths.contains(path)) {
        continue;
      }

      final stat = await entity.stat();
      if (stat.modified.isBefore(threshold)) {
        await entity.delete();
      }
    }
  }

  Future<Directory> _directory() async {
    final base = await getApplicationDocumentsDirectory();
    return Directory('${base.path}/pending_shift_evidence');
  }
}
