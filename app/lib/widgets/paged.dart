import 'package:flutter/material.dart';
import '../data/models.dart';
import 'common.dart';

/// Infinite list with pull-to-refresh.
class PagedList<T> extends StatefulWidget {
  const PagedList({super.key, required this.load, required this.itemBuilder, this.header, this.grid = false, this.padding = const EdgeInsets.fromLTRB(18, 8, 18, 24), this.emptyText, this.separator = true});
  final Future<Paged<T>> Function(int page) load;
  final Widget Function(BuildContext, T) itemBuilder;
  final Widget? header;
  final bool grid;
  final EdgeInsets padding;
  final String? emptyText;
  final bool separator;
  @override
  State<PagedList<T>> createState() => _PagedListState<T>();
}

class _PagedListState<T> extends State<PagedList<T>> {
  final _items = <T>[];
  int _page = 0;
  bool _more = true;
  bool _loading = false;
  Object? _error;

  @override
  void initState() {
    super.initState();
    _next();
  }

  Future<void> _next({bool reset = false}) async {
    if (_loading) return;
    if (reset) {
      _page = 0;
      _more = true;
    }
    if (!_more) return;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final r = await widget.load(_page + 1);
      setState(() {
        if (reset) _items.clear();
        _items.addAll(r.items);
        _page++;
        _more = r.hasMore;
      });
    } catch (e) {
      setState(() => _error = e);
    }
    if (mounted) setState(() => _loading = false);
  }

  @override
  Widget build(BuildContext context) {
    if (_items.isEmpty && _loading) return const Skeleton();
    if (_items.isEmpty && _error != null) return ErrorView(error: _error!, onRetry: () => _next(reset: true));
    return RefreshIndicator(
      onRefresh: () => _next(reset: true),
      child: NotificationListener<ScrollNotification>(
        onNotification: (n) {
          if (n.metrics.pixels > n.metrics.maxScrollExtent - 600) _next();
          return false;
        },
        child: CustomScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          slivers: [
            if (widget.header != null) SliverToBoxAdapter(child: widget.header),
            if (_items.isEmpty)
              SliverFillRemaining(hasScrollBody: false, child: EmptyView(text: widget.emptyText))
            else if (widget.grid)
              SliverPadding(
                padding: widget.padding,
                sliver: SliverGrid(
                  gridDelegate: const SliverGridDelegateWithMaxCrossAxisExtent(maxCrossAxisExtent: 200, mainAxisSpacing: 12, crossAxisSpacing: 12, childAspectRatio: 9 / 16),
                  delegate: SliverChildBuilderDelegate((c, i) => FadeIn(delay: Duration(milliseconds: 30 * (i % 6)), child: widget.itemBuilder(c, _items[i])), childCount: _items.length),
                ),
              )
            else
              SliverPadding(
                padding: widget.padding,
                sliver: SliverList.separated(
                  itemCount: _items.length,
                  itemBuilder: (c, i) => FadeIn(delay: Duration(milliseconds: 30 * (i % 6)), child: widget.itemBuilder(c, _items[i])),
                  separatorBuilder: (_, __) => widget.separator ? const Divider() : const SizedBox(height: 22),
                ),
              ),
            SliverToBoxAdapter(
              child: _loading && _items.isNotEmpty ? const Padding(padding: EdgeInsets.all(20), child: Center(child: CircularProgressIndicator(strokeWidth: 2))) : const SizedBox(height: 20),
            ),
          ],
        ),
      ),
    );
  }
}
