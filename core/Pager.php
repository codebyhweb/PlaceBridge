<?php
/**
 * Simple offset/limit pager that works with the raw query builder.
 *
 * Usage:
 *   $pager = paginate($baseSql, $params, 'SELECT COUNT(*) AS c FROM ...', $countParams, 15);
 *   'rows'  => $pager['rows'],
 *   'pager' => $pager,
 *
 * The $baseSql must NOT contain LIMIT/OFFSET; they are appended.
 */
if (!function_exists('paginate')) {
    /**
     * @param string       $sql        Query WITHOUT ORDER/LIMIT tail (order is appended after).
     * @param array        $params     Bindings for $sql.
     * @param string       $countSql   Count query matching the same WHERE clause.
     * @param array        $countParams Bindings for $countSql.
     * @param int          $perPage
     * @param string       $orderBy    e.g. 'c.id DESC'
     * @param string|null  $pageParam  Query-string key holding the page number.
     */
    function paginate(
        string $sql,
        array $params,
        string $countSql,
        array $countParams,
        int $perPage = 15,
        string $orderBy = 'id DESC',
        ?string $pageParam = null
    ): array {
        $perPage = max(1, $perPage);
        $pageParam = $pageParam ?: 'page';
        $page = max(1, (int) ($_GET[$pageParam] ?? 1));

        $total   = (int) (db()->fetchOne($countSql, $countParams)['c'] ?? 0);
        $pages   = max(1, (int) ceil($total / $perPage));
        $page    = min($page, $pages);
        $offset  = ($page - 1) * $perPage;

        $rows = db()->fetchAll($sql . ' ORDER BY ' . $orderBy . ' LIMIT ' . $perPage . ' OFFSET ' . $offset, $params);

        return [
            'rows'       => $rows,
            'total'      => $total,
            'page'       => $page,
            'pages'      => $pages,
            'per_page'   => $perPage,
            'from'       => $total ? $offset + 1 : 0,
            'to'         => min($offset + $perPage, $total),
            'page_param' => $pageParam,
            'has_prev'   => $page > 1,
            'has_next'   => $page < $pages,
        ];
    }
}

if (!function_exists('page_url')) {
    /** Build a URL keeping existing query params but replacing the page key. */
    function page_url(array $pager, int $page): string
    {
        $query = $_GET;
        $query[$pager['page_param']] = $page;
        $path = strtok($_SERVER['REQUEST_URI'] ?? '', '?');
        return $path . '?' . http_build_query($query);
    }
}
