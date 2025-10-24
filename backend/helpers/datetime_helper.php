<?php
/**
 * Datetime Helper - Hỗ trợ xử lý thời gian trong toàn bộ ứng dụng
 * Đảm bảo tính nhất quán của thời gian trong toàn bộ hệ thống
 */

/**
 * Lấy thời gian hiện tại theo định dạng Y-m-d H:i:s với múi giờ Việt Nam
 * 
 * @return string Thời gian hiện tại theo định dạng Y-m-d H:i:s
 */
function getCurrentDateTime() {
    // Đặt múi giờ Việt Nam
    date_default_timezone_set('Asia/Ho_Chi_Minh');
    
    // Trả về thời gian hiện tại theo định dạng Y-m-d H:i:s
    return date('Y-m-d H:i:s');
}

/**
 * Lấy thời gian hiện tại theo định dạng tùy chỉnh với múi giờ Việt Nam
 * 
 * @param string $format Định dạng thời gian (mặc định: Y-m-d H:i:s)
 * @return string Thời gian hiện tại theo định dạng tùy chỉnh
 */
function getCurrentDateTimeFormat($format = 'Y-m-d H:i:s') {
    // Đặt múi giờ Việt Nam
    date_default_timezone_set('Asia/Ho_Chi_Minh');
    
    // Trả về thời gian hiện tại theo định dạng tùy chỉnh
    return date($format);
}

/**
 * Định dạng lại thời gian từ chuỗi datetime
 * 
 * @param string $datetime Chuỗi datetime cần định dạng lại
 * @param string $format Định dạng mới (mặc định: d/m/Y H:i)
 * @return string Chuỗi datetime đã được định dạng lại
 */
function formatDateTime($datetime, $format = 'd/m/Y H:i') {
    // Đặt múi giờ Việt Nam
    date_default_timezone_set('Asia/Ho_Chi_Minh');
    
    // Chuyển đổi chuỗi datetime thành timestamp
    $timestamp = strtotime($datetime);
    
    // Trả về chuỗi datetime đã được định dạng lại
    return date($format, $timestamp);
}

/**
 * Tính khoảng thời gian tương đối (ví dụ: "3 phút trước", "2 giờ trước", ...)
 * 
 * @param string $datetime Chuỗi datetime cần tính
 * @return string Khoảng thời gian tương đối
 */
function getTimeAgo($datetime) {
    // Đặt múi giờ Việt Nam
    date_default_timezone_set('Asia/Ho_Chi_Minh');
    
    // Chuyển đổi chuỗi datetime thành timestamp
    $timestamp = strtotime($datetime);
    
    // Tính khoảng thời gian giữa timestamp và thời gian hiện tại
    $difference = time() - $timestamp;
    
    // Xác định khoảng thời gian tương đối
    if ($difference < 60) {
        return 'vừa xong';
    } elseif ($difference < 3600) {
        $minutes = round($difference / 60);
        return $minutes . ' phút trước';
    } elseif ($difference < 86400) {
        $hours = round($difference / 3600);
        return $hours . ' giờ trước';
    } elseif ($difference < 604800) {
        $days = round($difference / 86400);
        return $days . ' ngày trước';
    } elseif ($difference < 2592000) {
        $weeks = round($difference / 604800);
        return $weeks . ' tuần trước';
    } elseif ($difference < 31536000) {
        $months = round($difference / 2592000);
        return $months . ' tháng trước';
    } else {
        $years = round($difference / 31536000);
        return $years . ' năm trước';
    }
} 