<?php
/**
 * Melodia — API REST para MySQL
 * ─────────────────────────────────────────────────────────
 * Coloque esta pasta "api/" ao lado do melodia-player-mysql.html.
 * Compatível com PHP 7.4+ e MySQL 5.7+ / MariaDB 10.3+
 *
 * Schema esperado: melodia_db (execute o SQL fornecido no schema.sql)
 */

// ── CONFIGURAÇÃO ──────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_NAME', 'melodia_db');
define('DB_USER', 'root');       // <-- altere para seu usuário
define('DB_PASS', '123456');           // <-- altere para sua senha
define('DB_PORT', 3306);

// ── CORS ──────────────────────────────────────────────────
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-User-Id');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

// ── HELPERS ───────────────────────────────────────────────
function respond($data, int $code = 200): void {
    http_response_code($code);
    echo json_encode(['status' => 'ok', 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

function error(string $msg, int $code = 400): void {
    http_response_code($code);
    echo json_encode(['status' => 'error', 'message' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

function body(): array {
    $raw = file_get_contents('php://input');
    return json_decode($raw, true) ?? [];
}

// ── CONEXÃO PDO ───────────────────────────────────────────
try {
    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    error('Não foi possível conectar ao banco de dados: ' . $e->getMessage(), 500);
}

// ── ROTEAMENTO ────────────────────────────────────────────
$method = $_SERVER['REQUEST_METHOD'];
$path   = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
// Remove prefixo da pasta, ex: "melodia/api/tracks" → "tracks"
$path   = preg_replace('#^.*?/api/?#', '', $path);
$parts  = array_filter(explode('/', $path));
$parts  = array_values($parts);

$userId = (int)($_SERVER['HTTP_X_USER_ID'] ?? 1);

// ─── ROTAS ───────────────────────────────────────────────────────────────────

// GET /tracks?source=custom
// POST /tracks
if ($method === 'GET' && ($parts[0] ?? '') === 'tracks') {
    $source = $_GET['source'] ?? null;
    if ($source) {
        $stmt = $pdo->prepare("SELECT * FROM tracks WHERE source = ? ORDER BY added_at DESC");
        $stmt->execute([$source]);
    } else {
        $stmt = $pdo->query("SELECT * FROM tracks ORDER BY added_at DESC");
    }
    respond($stmt->fetchAll());
}

if ($method === 'POST' && ($parts[0] ?? '') === 'tracks') {
    $b = body();
    if (empty($b['id']) || empty($b['title'])) error('id e title são obrigatórios');

    $sql = "INSERT INTO tracks
              (id, title, artist, album, genre, cover_url, preview_url, download_url,
               duration, source, file_name, file_size, file_path, can_download)
            VALUES
              (:id,:title,:artist,:album,:genre,:cover_url,:preview_url,:download_url,
               :duration,:source,:file_name,:file_size,:file_path,:can_download)
            ON DUPLICATE KEY UPDATE
              title        = VALUES(title),
              artist       = VALUES(artist),
              album        = VALUES(album),
              genre        = VALUES(genre),
              cover_url    = VALUES(cover_url),
              preview_url  = VALUES(preview_url),
              download_url = VALUES(download_url),
              duration     = VALUES(duration),
              source       = VALUES(source),
              file_name    = VALUES(file_name),
              file_size    = VALUES(file_size),
              file_path    = VALUES(file_path),
              can_download = VALUES(can_download)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':id'           => $b['id'],
        ':title'        => $b['title'],
        ':artist'       => $b['artist']       ?? 'Desconhecido',
        ':album'        => $b['album']        ?? null,
        ':genre'        => $b['genre']        ?? null,
        ':cover_url'    => $b['cover_url']    ?? null,
        ':preview_url'  => $b['preview_url']  ?? null,
        ':download_url' => $b['download_url'] ?? null,
        ':duration'     => (int)($b['duration'] ?? 0),
        ':source'       => $b['source']       ?? 'custom',
        ':file_name'    => $b['file_name']    ?? null,
        ':file_size'    => $b['file_size']    ?? null,
        ':file_path'    => $b['file_path']    ?? null,
        ':can_download' => (int)($b['can_download'] ?? 0),
    ]);
    respond(['id' => $b['id']], 201);
}

// DELETE /tracks/:id
if ($method === 'DELETE' && ($parts[0] ?? '') === 'tracks' && isset($parts[1])) {
    $stmt = $pdo->prepare("DELETE FROM tracks WHERE id = ?");
    $stmt->execute([$parts[1]]);
    respond(['deleted' => $parts[1]]);
}

// ── LIKED ────────────────────────────────────────────────────────────────────

// GET /users/:uid/liked  — retorna músicas curtidas com dados completos
if ($method === 'GET' && ($parts[0] ?? '') === 'users' && ($parts[2] ?? '') === 'liked') {
    $uid = (int)$parts[1];
    $stmt = $pdo->prepare("
        SELECT t.*
        FROM liked_tracks lt
        JOIN tracks t ON t.id = lt.track_id
        WHERE lt.user_id = ?
        ORDER BY lt.liked_at DESC
    ");
    $stmt->execute([$uid]);
    respond($stmt->fetchAll());
}

// POST /users/:uid/liked  { track_id }
if ($method === 'POST' && ($parts[0] ?? '') === 'users' && ($parts[2] ?? '') === 'liked') {
    $uid = (int)$parts[1];
    $b   = body();
    if (empty($b['track_id'])) error('track_id obrigatório');
    $stmt = $pdo->prepare("INSERT IGNORE INTO liked_tracks (user_id, track_id) VALUES (?,?)");
    $stmt->execute([$uid, $b['track_id']]);
    respond(['liked' => $b['track_id']], 201);
}

// DELETE /users/:uid/liked/:track_id
if ($method === 'DELETE' && ($parts[0] ?? '') === 'users' && ($parts[2] ?? '') === 'liked' && isset($parts[3])) {
    $uid = (int)$parts[1];
    $stmt = $pdo->prepare("DELETE FROM liked_tracks WHERE user_id = ? AND track_id = ?");
    $stmt->execute([$uid, $parts[3]]);
    respond(['unliked' => $parts[3]]);
}

// ── DOWNLOADS ────────────────────────────────────────────────────────────────

// GET /users/:uid/downloads
if ($method === 'GET' && ($parts[0] ?? '') === 'users' && ($parts[2] ?? '') === 'downloads') {
    $uid = (int)$parts[1];
    $stmt = $pdo->prepare("
        SELECT t.*, ud.downloaded_at
        FROM user_downloads ud
        JOIN tracks t ON t.id = ud.track_id
        WHERE ud.user_id = ?
        ORDER BY ud.downloaded_at DESC
    ");
    $stmt->execute([$uid]);
    respond($stmt->fetchAll());
}

// POST /users/:uid/downloads  { track_id }
if ($method === 'POST' && ($parts[0] ?? '') === 'users' && ($parts[2] ?? '') === 'downloads') {
    $uid = (int)$parts[1];
    $b   = body();
    if (empty($b['track_id'])) error('track_id obrigatório');
    $stmt = $pdo->prepare("INSERT IGNORE INTO user_downloads (user_id, track_id) VALUES (?,?)");
    $stmt->execute([$uid, $b['track_id']]);
    respond(['downloaded' => $b['track_id']], 201);
}

// DELETE /users/:uid/downloads/:track_id
if ($method === 'DELETE' && ($parts[0] ?? '') === 'users' && ($parts[2] ?? '') === 'downloads' && isset($parts[3])) {
    $uid = (int)$parts[1];
    $stmt = $pdo->prepare("DELETE FROM user_downloads WHERE user_id = ? AND track_id = ?");
    $stmt->execute([$uid, $parts[3]]);
    respond(['removed' => $parts[3]]);
}

// ── CLEAR USER DATA ───────────────────────────────────────────────────────────

// DELETE /users/:uid/data  — apaga todos os dados do usuário
if ($method === 'DELETE' && ($parts[0] ?? '') === 'users' && ($parts[2] ?? '') === 'data') {
    $uid = (int)$parts[1];
    $pdo->prepare("DELETE FROM liked_tracks   WHERE user_id = ?")->execute([$uid]);
    $pdo->prepare("DELETE FROM user_downloads WHERE user_id = ?")->execute([$uid]);
    $pdo->prepare("DELETE FROM playlists      WHERE user_id = ?")->execute([$uid]);
    respond(['cleared' => true]);
}

// ── PLAYLISTS ─────────────────────────────────────────────────────────────────

// GET /users/:uid/playlists  — playlists com suas músicas
if ($method === 'GET' && ($parts[0] ?? '') === 'users' && ($parts[2] ?? '') === 'playlists') {
    $uid = (int)$parts[1];

    // Busca playlists
    $stmt = $pdo->prepare("SELECT * FROM playlists WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$uid]);
    $playlists = $stmt->fetchAll();

    // Para cada playlist, busca as músicas (tabela playlist_tracks JOIN tracks)
    foreach ($playlists as &$pl) {
        $stmt2 = $pdo->prepare("
            SELECT t.*
            FROM playlist_tracks pt
            JOIN tracks t ON t.id = pt.track_id
            WHERE pt.playlist_id = ?
            ORDER BY pt.added_at ASC
        ");
        $stmt2->execute([$pl['id']]);
        $tracks = $stmt2->fetchAll();
        // Normaliza para o formato que o JS espera
        $pl['tracks'] = array_map('normalizeTrackFromDB', $tracks);
        $pl['emoji']  = $pl['emoji'] ?? '🎵';
        $pl['desc']   = $pl['description'] ?? '';
    }
    respond($playlists);
}

// POST /playlists  { id, user_id, name, emoji, description }
if ($method === 'POST' && ($parts[0] ?? '') === 'playlists' && !isset($parts[1])) {
    $b = body();
    if (empty($b['id']) || empty($b['name'])) error('id e name são obrigatórios');
    $uid = (int)($b['user_id'] ?? $userId);

    $sql = "INSERT INTO playlists (id, user_id, name, emoji, description)
            VALUES (:id,:uid,:name,:emoji,:desc)
            ON DUPLICATE KEY UPDATE
              name        = VALUES(name),
              emoji       = VALUES(emoji),
              description = VALUES(description)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':id'    => $b['id'],
        ':uid'   => $uid,
        ':name'  => $b['name'],
        ':emoji' => $b['emoji']       ?? '🎵',
        ':desc'  => $b['description'] ?? ($b['desc'] ?? null),
    ]);
    respond(['id' => $b['id']], 201);
}

// DELETE /playlists/:id
if ($method === 'DELETE' && ($parts[0] ?? '') === 'playlists' && isset($parts[1]) && !isset($parts[2])) {
    $stmt = $pdo->prepare("DELETE FROM playlists WHERE id = ?");
    $stmt->execute([$parts[1]]);
    respond(['deleted' => $parts[1]]);
}

// POST /playlists/:id/tracks  { track_id }
if ($method === 'POST' && ($parts[0] ?? '') === 'playlists' && ($parts[2] ?? '') === 'tracks') {
    $b = body();
    if (empty($b['track_id'])) error('track_id obrigatório');
    $stmt = $pdo->prepare("INSERT IGNORE INTO playlist_tracks (playlist_id, track_id) VALUES (?,?)");
    $stmt->execute([$parts[1], $b['track_id']]);
    respond(['added' => $b['track_id']], 201);
}

// DELETE /playlists/:id/tracks/:track_id
if ($method === 'DELETE' && ($parts[0] ?? '') === 'playlists' && ($parts[2] ?? '') === 'tracks' && isset($parts[3])) {
    $stmt = $pdo->prepare("DELETE FROM playlist_tracks WHERE playlist_id = ? AND track_id = ?");
    $stmt->execute([$parts[1], $parts[3]]);
    respond(['removed' => $parts[3]]);
}

// ── 404 FALLBACK ──────────────────────────────────────────
error('Rota não encontrada: ' . $method . ' /' . implode('/', $parts), 404);

// ── HELPER: normaliza linha do banco para o formato JS ────
function normalizeTrackFromDB(array $row): array {
    return [
        'id'          => $row['id'],
        'title'       => $row['title']        ?? 'Sem título',
        'artist'      => $row['artist']       ?? 'Desconhecido',
        'album'       => $row['album']        ?? '',
        'genre'       => $row['genre']        ?? '',
        'cover'       => $row['cover_url']    ?? '',
        'preview'     => $row['preview_url']  ?? '',
        'downloadUrl' => $row['download_url'] ?? '',
        'duration'    => (int)($row['duration'] ?? 0),
        'source'      => $row['source']       ?? 'custom',
        'fileName'    => $row['file_name']    ?? null,
        'fileSize'    => $row['file_size']    ?? null,
        'filePath'    => $row['file_path']    ?? null,
        'canDownload' => (bool)($row['can_download'] ?? false),
        'addedAt'     => $row['added_at']     ?? null,
    ];
}
