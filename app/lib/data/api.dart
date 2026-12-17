import 'package:dio/dio.dart';
import '../core/config.dart';
import 'models.dart';

class ApiException implements Exception {
  final String message;
  final Map<String, String> fields;
  final int? status;
  ApiException(this.message, {this.fields = const {}, this.status});

  /// First field error, or the general message.
  String get display => fields.isNotEmpty ? fields.values.first : message;

  @override
  String toString() => display;
}

/// Thin client for the Club Iraqi REST API.
class Api {
  final Dio _dio;
  String? token;

  Api()
      : _dio = Dio(BaseOptions(
          baseUrl: '${AppConfig.apiUrl}/',
          connectTimeout: const Duration(seconds: 15),
          receiveTimeout: const Duration(seconds: 30),
          headers: {'Accept': 'application/json'},
        )) {
    _dio.interceptors.add(InterceptorsWrapper(onRequest: (o, h) {
      if (token != null) o.headers['Authorization'] = 'Bearer $token';
      h.next(o);
    }));
  }

  Future<Map<String, dynamic>> _req(String method, String path, {Object? data, Map<String, dynamic>? query}) async {
    try {
      final r = await _dio.request<dynamic>(path, data: data, queryParameters: query, options: Options(method: method));
      final d = r.data;
      return d is Map<String, dynamic> ? d : <String, dynamic>{};
    } on DioException catch (e) {
      final d = e.response?.data;
      if (d is Map && d['error'] != null) {
        final fields = <String, String>{};
        if (d['fields'] is Map) {
          (d['fields'] as Map).forEach((k, v) => fields['$k'] = '$v');
        }
        final msg = '${d['error']}';
        throw ApiException(msg == 'validation' && fields.isNotEmpty ? fields.values.first : msg, fields: fields, status: e.response?.statusCode);
      }
      throw ApiException('network', status: e.response?.statusCode);
    }
  }

  Future<Map<String, dynamic>> get(String p, [Map<String, dynamic>? q]) => _req('GET', p, query: q);
  Future<Map<String, dynamic>> post(String p, [Object? data]) => _req('POST', p, data: data);

  List<T> _list<T>(dynamic v, T Function(Map<String, dynamic>) f) =>
      (v as List? ?? const []).map((e) => f(Map<String, dynamic>.from(e as Map))).toList();

  // ---------- content ----------
  Future<HomeData> home() async {
    final d = await get('home');
    return HomeData(
      featured: _list(d['featured'], Video.fromJson),
      shorts: _list(d['shorts'], Video.fromJson),
      latest: _list(d['latest_videos'], Video.fromJson),
      trending: _list(d['trending'], Video.fromJson),
      programs: _list(d['programs'], Program.fromJson),
      articles: _list(d['articles'], Article.fromJson),
    );
  }

  Future<Paged<Video>> videos({String? format, int? program, int page = 1}) async {
    final d = await get('videos', {if (format != null) 'format': format, if (program != null) 'program': program, 'page': page});
    return Paged(_list(d['items'], Video.fromJson), d['has_more'] == true);
  }

  Future<(Video, List<Video>)> video(int id) async {
    final d = await get('videos/$id');
    return (Video.fromJson(Map<String, dynamic>.from(d['video'])), _list(d['related'], Video.fromJson));
  }

  Future<List<Program>> programs() async => _list((await get('programs'))['items'], Program.fromJson);

  Future<(Program, List<Video>)> program(int id) async {
    final d = await get('programs/$id');
    return (Program.fromJson(Map<String, dynamic>.from(d['program'])), _list(d['episodes'], Video.fromJson));
  }

  Future<Paged<Article>> articles({int page = 1}) async {
    final d = await get('articles', {'page': page});
    return Paged(_list(d['items'], Article.fromJson), d['has_more'] == true);
  }

  Future<(Article, List<Article>)> article(int id) async {
    final d = await get('articles/$id');
    return (Article.fromJson(Map<String, dynamic>.from(d['article'])), _list(d['more'], Article.fromJson));
  }

  Future<(List<Video>, List<Program>, List<Article>)> search(String q) async {
    final d = await get('search', {'q': q});
    return (_list(d['videos'], Video.fromJson), _list(d['programs'], Program.fromJson), _list(d['articles'], Article.fromJson));
  }

  Future<List<ReportReason>> reportReasons() async {
    final d = await get('config');
    return ((d['site']?['report_reasons'] as List?) ?? const []).map((e) => ReportReason('${e['key']}', '${e['label']}')).toList();
  }

  Future<Map<String, dynamic>> page(String slug) async => Map<String, dynamic>.from((await get('pages/$slug'))['page'] as Map);

  // ---------- interactions ----------
  Future<(bool, int)> toggleLike(String type, int id) async {
    final d = await post('like', {'type': type, 'id': id});
    return (d['liked'] == true, (d['likes'] as num?)?.toInt() ?? 0);
  }

  Future<bool> toggleSave(String type, int id) async => (await post('save', {'type': type, 'id': id}))['saved'] == true;

  Future<(List<Comment>, int?)> comments(String type, int id, {int? before}) async {
    final d = await get('comments', {'type': type, 'id': id, if (before != null) 'before': before});
    return (_list(d['items'], Comment.fromJson), d['has_more'] == true ? (d['next_before'] as num?)?.toInt() : null);
  }

  Future<(Comment, String?)> addComment(String type, int id, String body) async {
    final d = await post('comments', {'type': type, 'id': id, 'body': body});
    return (Comment.fromJson(Map<String, dynamic>.from(d['comment'])), d['pending'] == true ? '${d['message']}' : null);
  }

  Future<void> deleteComment(int id) => post('comments/$id/delete');

  Future<String> report(String type, int id, String reason) async => '${(await post('report', {'type': type, 'id': id, 'reason': reason}))['message'] ?? ''}';

  Future<bool> block(int userId, bool blocked) async => (await post('block', {'user_id': userId, 'blocked': blocked}))['blocked'] == true;

  Future<List<AppUser>> blocked() async => _list((await get('me/blocked'))['items'], AppUser.fromJson);

  Future<Paged<Engageable>> saved({int page = 1}) async {
    final d = await get('me/saved', {'page': page});
    final items = ((d['items'] as List?) ?? const []).map<Engageable>((e) {
      final m = Map<String, dynamic>.from(e as Map);
      return m['type'] == 'article' ? Article.fromJson(m) : Video.fromJson(m);
    }).toList();
    return Paged(items, d['has_more'] == true);
  }

  // ---------- push ----------
  Future<void> registerDevice(String token, String platform, String lang) => post('devices', {'token': token, 'platform': platform, 'lang': lang});
  Future<void> removeDevice(String token) => post('devices/remove', {'token': token});

  // ---------- account ----------
  Future<(String, AppUser)> login(String login, String password) async {
    final d = await post('auth/login', {'login': login, 'password': password, 'device': 'mobile'});
    return ('${d['token']}', AppUser.fromJson(Map<String, dynamic>.from(d['user'])));
  }

  Future<(String, AppUser)> register({required String name, required String username, required String email, required String password, required bool acceptTerms}) async {
    final d = await post('auth/register', {'name': name, 'username': username, 'email': email, 'password': password, 'accept_terms': acceptTerms, 'device': 'mobile'});
    return ('${d['token']}', AppUser.fromJson(Map<String, dynamic>.from(d['user'])));
  }

  Future<void> forgot(String email) => post('auth/forgot', {'email': email});
  Future<void> logout() => post('auth/logout');
  Future<AppUser> me() async => AppUser.fromJson(Map<String, dynamic>.from((await get('me'))['user']));

  Future<AppUser> updateProfile({String? name, String? bio, String? governorate, String? avatarPath}) async {
    final form = FormData.fromMap({
      if (name != null) 'name': name,
      if (bio != null) 'bio': bio,
      if (governorate != null) 'governorate': governorate,
      if (avatarPath != null) 'avatar': await MultipartFile.fromFile(avatarPath, filename: 'avatar.jpg'),
    });
    final d = await post('me', form);
    return AppUser.fromJson(Map<String, dynamic>.from(d['user']));
  }

  Future<void> changePassword(String current, String next) => post('me/password', {'current_password': current, 'new_password': next});
  Future<void> deleteAccount(String password) => post('me/delete', {'password': password});
}
