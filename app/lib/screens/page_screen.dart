import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../state/providers.dart';
import '../widgets/common.dart';

final _pageProvider = FutureProvider.autoDispose.family<Map<String, dynamic>, String>((ref, slug) => ref.watch(apiProvider).page(slug));

/// Privacy policy, terms, guidelines, about, support — loaded from the server.
class PageScreen extends ConsumerWidget {
  const PageScreen({super.key, required this.slug});
  final String slug;
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final data = ref.watch(_pageProvider(slug));
    return Scaffold(
      appBar: AppBar(title: Text(data.valueOrNull?['title']?.toString() ?? '')),
      body: data.when(
        loading: () => const Center(child: CircularProgressIndicator(strokeWidth: 2)),
        error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(_pageProvider(slug))),
        data: (p) => ListView(padding: const EdgeInsets.fromLTRB(20, 8, 20, 40), children: [MarkdownLite('${p['body'] ?? ''}', fontSize: 16)]),
      ),
    );
  }
}
