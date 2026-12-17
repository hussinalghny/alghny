import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../core/i18n.dart';
import '../data/models.dart';
import '../state/providers.dart';
import '../widgets/common.dart';

class SearchScreen extends ConsumerStatefulWidget {
  const SearchScreen({super.key});
  @override
  ConsumerState<SearchScreen> createState() => _SearchScreenState();
}

class _SearchScreenState extends ConsumerState<SearchScreen> {
  Timer? _deb;
  String _q = '';
  bool _loading = false;
  (List<Video>, List<Program>, List<Article>)? _res;

  void _onChanged(String q) {
    _deb?.cancel();
    _deb = Timer(const Duration(milliseconds: 350), () => _run(q.trim()));
  }

  Future<void> _run(String q) async {
    setState(() => _q = q);
    if (q.length < 2) {
      setState(() => _res = null);
      return;
    }
    setState(() => _loading = true);
    try {
      final r = await ref.read(apiProvider).search(q);
      if (mounted && q == _q) setState(() => _res = r);
    } catch (e) {
      if (mounted) snack(context, errText(context, e));
    }
    if (mounted) setState(() => _loading = false);
  }

  @override
  void dispose() {
    _deb?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final r = _res;
    final empty = r != null && r.$1.isEmpty && r.$2.isEmpty && r.$3.isEmpty;
    return Scaffold(
      appBar: AppBar(
        titleSpacing: 0,
        title: Padding(
          padding: const EdgeInsetsDirectional.only(end: 16),
          child: TextField(autofocus: true, textInputAction: TextInputAction.search, onChanged: _onChanged, onSubmitted: (q) => _run(q.trim()), decoration: InputDecoration(hintText: context.t('search_hint'), prefixIcon: const Icon(Icons.search_rounded), isDense: true)),
        ),
      ),
      body: _loading && r == null
          ? const Center(child: CircularProgressIndicator(strokeWidth: 2))
          : r == null
              ? const SizedBox.shrink()
              : empty
                  ? EmptyView(text: context.t('no_results'))
                  : ListView(padding: const EdgeInsets.only(bottom: 30), children: [
                      if (r.$2.isNotEmpty) ...[
                        SectionHeader(context.t('programs')),
                        SizedBox(height: 205, child: ListView.separated(scrollDirection: Axis.horizontal, padding: const EdgeInsets.symmetric(horizontal: 18), itemCount: r.$2.length, separatorBuilder: (_, __) => const SizedBox(width: 12), itemBuilder: (_, i) => ProgramCard(r.$2[i], width: 150))),
                      ],
                      if (r.$1.isNotEmpty) ...[
                        SectionHeader(context.t('videos')),
                        for (final v in r.$1) Padding(padding: const EdgeInsets.fromLTRB(18, 0, 18, 20), child: VideoCard(v)),
                      ],
                      if (r.$3.isNotEmpty) ...[
                        SectionHeader(context.t('articles')),
                        Padding(padding: const EdgeInsets.symmetric(horizontal: 18), child: Column(children: [for (final a in r.$3) ...[ArticleTile(a), const Divider()]])),
                      ],
                    ]),
    );
  }
}
