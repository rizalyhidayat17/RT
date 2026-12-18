<?php
/**
 * Helper Pagination SI-RT
 * Menampilkan baris navigasi pagination (20 data per halaman & navigasi Prev / Next)
 */
if (!function_exists('render_pagination')) {
    function render_pagination($current_page, $total_pages, $total_data, $limit = 20, $param_name = 'p') {
        if ($total_data <= 0) {
            return '';
        }

        $current_page = max(1, (int)$current_page);
        $total_pages  = max(1, (int)$total_pages);
        if ($current_page > $total_pages && $total_pages > 0) {
            $current_page = $total_pages;
        }

        $offset       = ($current_page - 1) * $limit;
        $from         = $offset + 1;
        $to           = min($offset + $limit, $total_data);

        $build_url = function($pageNum) use ($param_name) {
            $p = $_GET;
            $p[$param_name] = $pageNum;
            return 'index.php?' . http_build_query($p);
        };

        ob_start();
        ?>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 px-4 py-3 border-top bg-light bg-opacity-50 d-print-none">
            <div class="small text-muted">
                Menampilkan <span class="fw-semibold text-dark"><?= $from; ?></span> - <span class="fw-semibold text-dark"><?= $to; ?></span> dari <span class="fw-semibold text-dark"><?= $total_data; ?></span> data
            </div>
            
            <?php if ($total_pages > 1): ?>
            <nav aria-label="Navigasi Halaman">
                <ul class="pagination pagination-sm m-0 gap-1 align-items-center">
                    <!-- Tombol Prev -->
                    <li class="page-item <?= ($current_page <= 1) ? 'disabled' : ''; ?>">
                        <a class="page-link rounded-2 px-2.5 py-1 text-decoration-none border shadow-none <?= ($current_page <= 1) ? 'text-muted bg-light border-0' : 'text-dark bg-white'; ?>" 
                           href="<?= ($current_page <= 1) ? 'javascript:void(0)' : $build_url($current_page - 1); ?>" 
                           tabindex="<?= ($current_page <= 1) ? '-1' : '0'; ?>"
                           title="Halaman Sebelumnya">
                            <i class="fa-solid fa-chevron-left me-1" style="font-size: 0.7rem;"></i> Prev
                        </a>
                    </li>

                    <?php
                    // Hitung nomor halaman yang ditampilkan (maksimal 7 tombol halaman aktif)
                    $pages_to_show = [];
                    if ($total_pages <= 7) {
                        for ($i = 1; $i <= $total_pages; $i++) {
                            $pages_to_show[] = $i;
                        }
                    } else {
                        $pages_to_show[] = 1;
                        if ($current_page > 4) {
                            $pages_to_show[] = '...';
                        }
                        $start = max(2, $current_page - 1);
                        $end   = min($total_pages - 1, $current_page + 1);
                        if ($current_page <= 4) {
                            $start = 2;
                            $end   = 4;
                        } elseif ($current_page >= $total_pages - 3) {
                            $start = $total_pages - 3;
                            $end   = $total_pages - 1;
                        }
                        for ($i = $start; $i <= $end; $i++) {
                            $pages_to_show[] = $i;
                        }
                        if ($current_page < $total_pages - 3) {
                            $pages_to_show[] = '...';
                        }
                        $pages_to_show[] = $total_pages;
                    }

                    foreach ($pages_to_show as $p_item):
                        if ($p_item === '...'):
                    ?>
                        <li class="page-item disabled"><span class="page-link border-0 bg-transparent text-muted px-2 py-1">...</span></li>
                    <?php else: 
                        $is_active = ($p_item == $current_page);
                    ?>
                        <li class="page-item <?= $is_active ? 'active' : ''; ?>">
                            <a class="page-link rounded-2 px-3 py-1 text-decoration-none border shadow-none <?= $is_active ? 'bg-dark text-white border-dark fw-bold' : 'text-dark bg-white'; ?>" 
                               href="<?= $build_url($p_item); ?>">
                                <?= $p_item; ?>
                            </a>
                        </li>
                    <?php endif; endforeach; ?>

                    <!-- Tombol Next -->
                    <li class="page-item <?= ($current_page >= $total_pages) ? 'disabled' : ''; ?>">
                        <a class="page-link rounded-2 px-2.5 py-1 text-decoration-none border shadow-none <?= ($current_page >= $total_pages) ? 'text-muted bg-light border-0' : 'text-dark bg-white'; ?>" 
                           href="<?= ($current_page >= $total_pages) ? 'javascript:void(0)' : $build_url($current_page + 1); ?>" 
                           tabindex="<?= ($current_page >= $total_pages) ? '-1' : '0'; ?>"
                           title="Halaman Selanjutnya">
                            Next <i class="fa-solid fa-chevron-right ms-1" style="font-size: 0.7rem;"></i>
                        </a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
}
