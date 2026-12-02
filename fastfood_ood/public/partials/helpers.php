<?php
/**
 * Chuyển ngoại lệ thành thông báo thân thiện cho người dùng.
 * - Lỗi nghiệp vụ/nhập liệu (Exception do hệ thống chủ động ném): hiển thị nguyên văn.
 * - Lỗi kỹ thuật (PDOException, Error...): ghi log, chỉ hiển thị thông báo chung,
 *   tránh lộ câu lệnh SQL hoặc đường dẫn nội bộ ra giao diện.
 */
function friendlyError(Throwable $e): string
{
    if ($e instanceof PDOException) {
        error_log('[fastfood_ood] ' . $e->getMessage());
        if ((string) $e->getCode() === '23000') {
            return 'Dữ liệu bị trùng hoặc đang liên kết với dữ liệu khác nên không thể thực hiện thao tác.';
        }
        return 'Không thể xử lý yêu cầu do lỗi cơ sở dữ liệu. Vui lòng thử lại sau.';
    }
    if ($e instanceof Exception) {
        return $e->getMessage();
    }
    error_log('[fastfood_ood] ' . $e->getMessage());
    return 'Đã xảy ra lỗi hệ thống. Vui lòng thử lại sau.';
}
