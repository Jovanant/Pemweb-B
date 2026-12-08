<?php
/**
 * Helper pencarian (Pertemuan 11).
 * Semua input pengguna tetap dikirim sebagai parameter prepared statement,
 * jadi aman dari SQL Injection. Karakter khusus LIKE (% dan _) di-escape
 * agar dianggap teks biasa.
 */
function like_escape(string $value): string {
    return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
}

/**
 * Membuat potongan kondisi WHERE (OR antar kolom) dan parameternya.
 *
 * @param string   $q       kata kunci dari pengguna
 * @param string[] $columns kolom yang dicari (ditulis programmer, BUKAN dari input pengguna)
 * @return array{0:string,1:array} [kondisi SQL, daftar parameter]
 */
function build_search(string $q, array $columns): array {
    $q = trim($q);
    if ($q === '' || !$columns) {
        return ['', []];
    }
    $like = '%' . like_escape($q) . '%';
    $parts = [];
    $params = [];
    foreach ($columns as $col) {
        $parts[] = "$col LIKE ? ESCAPE '\\\\'";
        $params[] = $like;
    }
    return ['(' . implode(' OR ', $parts) . ')', $params];
}
